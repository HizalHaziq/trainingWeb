"""Offline regression checks for local recovery guardrails; no database is contacted."""
import gzip
import importlib.util
import json
from pathlib import Path
import tempfile
import unittest
from unittest.mock import patch

spec = importlib.util.spec_from_file_location('recovery', Path(__file__).parents[1] / 'bin/mysql-recovery.py')
recovery = importlib.util.module_from_spec(spec)
spec.loader.exec_module(recovery)


class RecoveryToolsTest(unittest.TestCase):
    def setUp(self):
        self.temporary = tempfile.TemporaryDirectory()
        self.addCleanup(self.temporary.cleanup)
        root = Path(self.temporary.name)
        (root / '.runtime').mkdir()
        (root / '.runtime/mysql.env').write_text('MYSQL_ROOT_PASSWORD=synthetic_fixture_only\n')
        self.payload = b'closed binary log fixture'
        self.uuid = '00000000-0000-0000-0000-000000000013'
        self.root = root
        self.patch_root = patch.object(recovery, 'ROOT', root)
        self.patch_backups = patch.object(recovery, 'BACKUPS', root / '.runtime/backups')
        self.patch_root.start()
        self.patch_backups.start()
        self.addCleanup(self.patch_root.stop)
        self.addCleanup(self.patch_backups.stop)
        self.inventory = f'mysql-bin.000001\t{len(self.payload)}\tNo\nmysql-bin.000002\t999\tNo\n'.encode()

    def fake_mysql(self, container, password, query):
        return {
            'SELECT @@server_uuid;': self.uuid.encode(),
            'SHOW BINARY LOG STATUS;': b'mysql-bin.000002\t999',
            'SHOW BINARY LOGS;': self.inventory,
        }[query]

    def copy_log(self, arguments, **kwargs):
        self.assertEqual('cp', arguments[1])
        self.assertNotIn('000002', arguments[2])
        Path(arguments[3]).write_bytes(self.payload)
        return b''

    def ship(self):
        with patch.object(recovery, 'mysql', self.fake_mysql), patch.object(recovery, 'command', self.copy_log):
            recovery.ship()

    def test_only_closed_segments_are_archived_and_repeat_runs_verify_them(self):
        self.ship()
        self.ship()
        path = self.root / '.runtime/backups/binlog-archive' / self.uuid
        manifest = json.loads((path / 'manifest.json').read_text())
        self.assertEqual(['mysql-bin.000001'], list(manifest['segments']))
        self.assertFalse((path / 'mysql-bin.000002.gz').exists())
        self.assertEqual(len(self.payload), recovery.archive_digest(path / 'mysql-bin.000001.gz')[0])

    def test_tampered_archive_is_rejected_without_overwrite(self):
        self.ship()
        path = self.root / '.runtime/backups/binlog-archive' / self.uuid / 'mysql-bin.000001.gz'
        with gzip.open(path, 'wb') as stream:
            stream.write(b'changed archive')
        before = path.read_bytes()
        with self.assertRaisesRegex(RuntimeError, 'integrity'):
            self.ship()
        self.assertEqual(before, path.read_bytes())

    def test_source_gap_is_rejected(self):
        self.inventory += b'mysql-bin.000004\t10\tNo\n'
        with self.assertRaisesRegex(RuntimeError, 'Gap'):
            self.ship()

    def test_copy_failure_publishes_no_partial_archive(self):
        with patch.object(recovery, 'mysql', self.fake_mysql), patch.object(recovery, 'command', side_effect=RuntimeError('simulated disk failure')):
            with self.assertRaisesRegex(RuntimeError, 'disk failure'):
                recovery.ship()
        self.assertEqual([], list(self.root.rglob('*.gz')))

    def test_mariadb_reader_blocks_drill_before_container_creation(self):
        with patch.object(recovery, 'command', return_value=b'mysqlbinlog from 13.0.2-MariaDB') as command:
            with self.assertRaisesRegex(RuntimeError, 'Oracle MySQL 8.4'):
                recovery.drill()
        self.assertEqual(1, command.call_count)


if __name__ == '__main__':
    unittest.main()
