"""Offline tests: fake CLI only; no Stripe account or database is contacted."""
import hashlib
import fcntl
import json
import os
from pathlib import Path
import shutil
import subprocess
import tempfile
import unittest


class StripeListenerGuardTest(unittest.TestCase):
    def setUp(self):
        self.temporary = tempfile.TemporaryDirectory()
        self.addCleanup(self.temporary.cleanup)
        self.root = Path(self.temporary.name)
        (self.root / 'bin').mkdir()
        (self.root / '.runtime/phase-13').mkdir(parents=True)
        self.script = self.root / 'bin/stripe-test-listen'
        shutil.copyfile(Path(__file__).parents[1] / 'bin/stripe-test-listen', self.script)
        self.api = 'sk_test_' + 'a' * 32
        self.secret = 'whsec_' + 'b' * 32
        self.values = {'APP_ENV': 'staging', 'DB_DATABASE': 'company_training_staging', 'STRIPE_MODE': 'test',
                       'PAYMENT_LIVE_ENABLED': 'false', 'STRIPE_SECRET': self.api, 'STRIPE_WEBHOOK_SECRET': self.secret}
        self.deny = self.root / '.runtime/phase-13/compromised-stripe-fingerprints.json'
        self.deny.write_text(json.dumps({'api': [], 'signing': []}))

    def run_guard(self):
        (self.root / '.env.staging').write_text('\n'.join(key + '=' + value for key, value in self.values.items()))
        environment = os.environ.copy()
        environment['PATH'] = str(self.root / 'bin') + ':' + environment['PATH']
        environment['FIXTURE_CLI_SECRET'] = self.secret
        environment['FIXTURE_EXPECTED_API_KEY'] = self.api
        environment['STRIPE_API_KEY'] = 'sk_test_wrong_inherited_account'
        return subprocess.run(['python3', str(self.script)], capture_output=True, text=True, env=environment, timeout=10)

    def test_missing_credentials_remain_blocked(self):
        self.values['STRIPE_SECRET'] = ''
        result = self.run_guard()
        self.assertNotEqual(0, result.returncode)
        self.assertIn('listener remains stopped', result.stderr)

    def test_development_database_cannot_receive_forwarding(self):
        self.values['DB_DATABASE'] = 'company_training'
        self.assertNotEqual(0, self.run_guard().returncode)

    def test_live_mode_is_rejected(self):
        self.values['PAYMENT_LIVE_ENABLED'] = 'true'
        self.assertNotEqual(0, self.run_guard().returncode)

    def test_compromised_fingerprint_is_rejected_without_printing_key(self):
        self.deny.write_text(json.dumps({'api': [], 'signing': [hashlib.sha256(self.secret.encode()).hexdigest()]}))
        result = self.run_guard()
        self.assertNotEqual(0, result.returncode)
        self.assertNotIn(self.secret, result.stdout + result.stderr)
        self.assertIn('Compromised', result.stderr)

    def install_fake_cli(self, authenticated=True):
        fake = self.root / 'bin/stripe'
        fake.write_text('''#!/usr/bin/env python3
import os, sys
if sys.argv[1] == 'whoami':
    print('Authenticated: ''' + str(authenticated).lower() + '''')
    sys.exit(0)
assert os.environ['STRIPE_API_KEY'].startswith('sk_test_')
assert os.environ['STRIPE_API_KEY'] == os.environ['FIXTURE_EXPECTED_API_KEY']
if '--print-secret' in sys.argv:
    print(os.environ['FIXTURE_CLI_SECRET'])
else:
    assert 'http://127.0.0.1:8080/payments/stripe/webhook' in sys.argv
    assert '--live' not in sys.argv
    print('Ready: ' + os.environ['FIXTURE_CLI_SECRET'])
''')
        fake.chmod(0o700)

    def test_unauthenticated_cli_success_exit_cannot_start_forwarding(self):
        self.install_fake_cli(authenticated=False)
        result = self.run_guard()
        self.assertNotEqual(0, result.returncode)
        self.assertIn('not authenticated', result.stderr)
        self.assertNotIn(self.secret, result.stdout + result.stderr)

    def test_duplicate_listener_cannot_forward_twice(self):
        self.install_fake_cli()
        with (self.root / '.runtime/stripe-test-listener.lock').open('a') as lock:
            fcntl.flock(lock, fcntl.LOCK_EX | fcntl.LOCK_NB)
            result = self.run_guard()
        self.assertNotEqual(0, result.returncode)
        self.assertIn('duplicate forwarding was refused', result.stderr)

    def test_verified_fake_listener_redacts_output_and_forwards_only_to_staging(self):
        self.install_fake_cli()
        result = self.run_guard()
        self.assertEqual(0, result.returncode)
        self.assertNotIn(self.secret, result.stdout + result.stderr)
        self.assertIn('[REDACTED]', result.stdout)
        saved = self.root / '.runtime/phase-13/verified-staging-listener.secret'
        self.assertEqual(0o600, saved.stat().st_mode & 0o777)


if __name__ == '__main__':
    unittest.main()
