#!/usr/bin/env python3
"""Private local log archival and an independent, disposable MySQL 8.4 drill."""
import contextlib
import fcntl
import gzip
import hashlib
import json
import os
from pathlib import Path
import re
import secrets
import shutil
import subprocess
import sys
import tempfile
import time

ROOT = Path(__file__).resolve().parents[1]
BACKUPS = ROOT / '.runtime/backups'
IMAGE = 'docker.io/library/mysql:8.4'


def command(arguments, *, password=None, data=None, timeout=90):
    environment = os.environ.copy()
    if password is not None:
        environment['MYSQL_PWD'] = password
    result = subprocess.run(arguments, input=data, capture_output=True, env=environment, timeout=timeout)
    if result.returncode:
        raise RuntimeError(f'{arguments[0]} operation failed (exit {result.returncode}); no credentials or query output logged')
    return result.stdout


def mysql(container, password, query=None, data=None):
    arguments = ['podman', 'exec', '-i', '--env', 'MYSQL_PWD', container, 'mysql', '-uroot', '-N', '-B']
    if query is not None:
        arguments += ['-e', query]
    return command(arguments, password=password, data=data)


def atomic_json(path, value):
    temporary = path.with_suffix('.tmp')
    with temporary.open('w') as stream:
        json.dump(value, stream, indent=2)
        stream.flush()
        os.fsync(stream.fileno())
    temporary.replace(path)


def file_digest(path):
    digest = hashlib.sha256()
    with path.open('rb') as stream:
        while block := stream.read(1024 * 1024):
            digest.update(block)
    return digest.hexdigest()


def archive_digest(path):
    digest = hashlib.sha256()
    size = 0
    with gzip.open(path, 'rb') as stream:
        while block := stream.read(1024 * 1024):
            size += len(block)
            digest.update(block)
    return size, digest.hexdigest()


def ship():
    directory = BACKUPS / 'binlog-archive'
    directory.mkdir(parents=True, exist_ok=True, mode=0o700)
    directory.chmod(0o700)
    with (directory / '.shipping.lock').open('w') as lock:
        fcntl.flock(lock, fcntl.LOCK_EX | fcntl.LOCK_NB)
        values = dict(line.split('=', 1) for line in (ROOT / '.runtime/mysql.env').read_text().splitlines() if '=' in line and not line.startswith('#'))
        password = values['MYSQL_ROOT_PASSWORD'].strip('\'"')
        container = 'trainingweb-mysql'
        source_uuid = mysql(container, password, 'SELECT @@server_uuid;').decode().strip()
        if not re.fullmatch(r'[0-9a-f-]{36}', source_uuid):
            raise RuntimeError('Unexpected MySQL source identity')
        active = mysql(container, password, 'SHOW BINARY LOG STATUS;').decode().split()[0]
        inventory = [line.split('\t') for line in mysql(container, password, 'SHOW BINARY LOGS;').decode().splitlines()]
        target = directory / source_uuid
        target.mkdir(mode=0o700, exist_ok=True)
        manifest_path = target / 'manifest.json'
        previous = json.loads(manifest_path.read_text()) if manifest_path.exists() else {'segments': {}}
        segments = previous['segments']
        previous_number = None
        for fields in inventory:
            name, expected_size = fields[0], int(fields[1])
            match = re.fullmatch(r'([A-Za-z0-9_-]+)\.(\d+)', name)
            if not match:
                raise RuntimeError('Unexpected binary log filename')
            number = int(match[2])
            if previous_number is not None and number != previous_number + 1:
                raise RuntimeError('Gap in source binary log inventory')
            previous_number = number
            if name == active:
                continue
            output = target / (name + '.gz')
            if output.exists():
                size, digest = archive_digest(output)
                prior = segments.get(name)
                if size != expected_size or not prior or prior['sha256'] != digest:
                    raise RuntimeError('Existing archive failed integrity verification; retained unchanged')
                continue
            if shutil.disk_usage(target).free < expected_size * 2 + 64 * 1024 * 1024:
                raise RuntimeError('Insufficient free disk space; no archive published')
            with tempfile.TemporaryDirectory(prefix='.shipping-', dir=target) as temporary:
                raw = Path(temporary) / name
                command(['podman', 'cp', f'{container}:/var/lib/mysql/{name}', str(raw)])
                if raw.stat().st_size != expected_size:
                    raise RuntimeError('Closed segment size changed; no archive published')
                digest = file_digest(raw)
                compressed = Path(temporary) / (name + '.gz')
                with raw.open('rb') as source, gzip.open(compressed, 'wb') as destination:
                    shutil.copyfileobj(source, destination)
                if archive_digest(compressed) != (expected_size, digest):
                    raise RuntimeError('Archive verification failed; no archive published')
                compressed.chmod(0o600)
                with compressed.open('rb') as stream:
                    os.fsync(stream.fileno())
                segments[name] = {'bytes': expected_size, 'sha256': digest}
                # If publication is interrupted between these two atomic renames, the next
                # run refuses an unmanifested file rather than silently accepting it.
                compressed.replace(output)
                atomic_json(manifest_path, {'server_uuid': source_uuid, 'segments': segments, 'active_segment_excluded': active,
                    'verified_at_utc': time.strftime('%Y-%m-%dT%H:%M:%SZ', time.gmtime()), 'offsite': False, 'encrypted': False})
        if not manifest_path.exists():
            atomic_json(manifest_path, {'server_uuid': source_uuid, 'segments': segments, 'active_segment_excluded': active,
                'offsite': False, 'encrypted': False})
        print(json.dumps({'closed_segments_verified': len(segments), 'active_segment_excluded': True,
            'local_only': True, 'offsite': False, 'encrypted': False}))


def create_container(name, env_file):
    command(['podman', 'run', '-d', '--pull=never', '--name', name, '--network=none', '--memory=768m', '--cpus=1',
        '--pids-limit=256', '--tmpfs', '/var/lib/mysql:rw,size=256m', '--env-file', str(env_file), IMAGE,
        '--server-id=1313', '--log-bin=mysql-bin', '--binlog-format=ROW'])


def wait_ready(name, password):
    for attempt in range(90):
        try:
            mysql(name, password, 'SELECT 1;')
            return
        except RuntimeError:
            time.sleep(1)
    raise RuntimeError('Disposable MySQL readiness timed out')


def drill():
    # Never accepts an existing database/container/volume name or connects to the primary.
    binary = os.environ.get('MYSQLBINLOG_BINARY', 'mysqlbinlog')
    version = command([binary, '--version']).decode()
    if '8.4.' not in version or 'MariaDB' in version:
        raise RuntimeError('Independent replay requires an Oracle MySQL 8.4 mysqlbinlog binary; set MYSQLBINLOG_BINARY to an approved installed tool')
    directory = BACKUPS / ('pitr-isolated-' + time.strftime('%Y%m%d-%H%M%S') + '-' + secrets.token_hex(3))
    directory.mkdir(parents=True, mode=0o700)
    password = secrets.token_hex(32)
    env_file = directory / 'container.env'
    env_file.write_text('MYSQL_ROOT_PASSWORD=' + password + '\n')
    source = 'trainingweb-p13-source-' + secrets.token_hex(5)
    restore = 'trainingweb-p13-restore-' + secrets.token_hex(5)
    created = []
    try:
        create_container(source, env_file)
        created.append(source)
        wait_ready(source, password)
        mysql(source, password, "CREATE DATABASE phase13_drill; CREATE TABLE phase13_drill.ledger (id INT PRIMARY KEY, description VARCHAR(100)); INSERT INTO phase13_drill.ledger VALUES (1,'BASELINE');")
        baseline = command(['podman', 'exec', '--env', 'MYSQL_PWD', source, 'mysqldump', '-uroot', '--single-transaction',
            '--source-data=2', '--set-gtid-purged=OFF', '--databases', 'phase13_drill'], password=password)
        (directory / 'baseline.sql').write_bytes(baseline)
        match = re.search(rb"SOURCE_LOG_FILE='([^']+)', SOURCE_LOG_POS=(\d+)", baseline)
        if not match:
            raise RuntimeError('Baseline recovery coordinates missing')
        segment, start = match[1].decode(), int(match[2])
        mysql(source, password, "INSERT INTO phase13_drill.ledger VALUES (2,'VALID_T1');")
        status = mysql(source, password, 'SHOW BINARY LOG STATUS;').decode().split()
        if status[0] != segment:
            raise RuntimeError('Unexpected segment rotation in disposable drill')
        stop = int(status[1])
        mysql(source, password, "INSERT INTO phase13_drill.ledger VALUES (3,'UNWANTED_T2'); FLUSH BINARY LOGS;")
        closed_log = directory / segment
        command(['podman', 'cp', f'{source}:/var/lib/mysql/{segment}', str(closed_log)])
        # Remove the source before creating the restore, proving no dependency on it.
        command(['podman', 'rm', '-f', source])
        created.remove(source)
        create_container(restore, env_file)
        created.append(restore)
        wait_ready(restore, password)
        started = time.monotonic()
        mysql(restore, password, data=baseline)
        replay = command([binary, '--skip-gtids', '--database=phase13_drill',
            f'--start-position={start}', f'--stop-position={stop}', str(closed_log)])
        mysql(restore, password, data=replay)
        rows = mysql(restore, password, 'SELECT id,description FROM phase13_drill.ledger ORDER BY id;').decode().strip().splitlines()
        if rows != ['1\tBASELINE', '2\tVALID_T1']:
            raise RuntimeError('Independent restore assertion failed')
        result = {'status': 'PASS', 'baseline_restored': True, 'valid_transaction_restored': True, 'unwanted_transaction_excluded': True,
            'source_removed_before_restore': True, 'existing_databases_contacted': False, 'start_position': start, 'stop_position': stop,
            'restore_seconds': round(time.monotonic() - started, 3), 'operational_rto_verified': False,
            'checksums': {p.name: file_digest(p) for p in [directory / 'baseline.sql', closed_log]}}
        atomic_json(directory / 'result.json', result)
        print(json.dumps(result))
    finally:
        for name in created:
            with contextlib.suppress(Exception):
                command(['podman', 'rm', '-f', name])
        env_file.unlink(missing_ok=True)


if __name__ == '__main__':
    os.umask(0o077)
    try:
        if len(sys.argv) != 2 or sys.argv[1] not in ['ship', 'drill']:
            raise RuntimeError('Usage: mysql-recovery.py [ship|drill]')
        {'ship': ship, 'drill': drill}[sys.argv[1]]()
    except Exception as error:
        print(f'Recovery operation failed safely: {type(error).__name__}: {error}', file=sys.stderr)
        sys.exit(1)
