"""Offline checks for status reporting with the current Stripe CLI."""
import os
from pathlib import Path
import shutil
import subprocess
import tempfile
import unittest


class StripeStatusTest(unittest.TestCase):
    def setUp(self):
        self.temporary = tempfile.TemporaryDirectory()
        self.addCleanup(self.temporary.cleanup)
        self.root = Path(self.temporary.name)
        (self.root / 'bin').mkdir()
        self.script = self.root / 'bin/stripe-test-status'
        shutil.copyfile(Path(__file__).parents[1] / 'bin/stripe-test-status', self.script)
        (self.root / '.env').write_text('PAYMENT_GATEWAY=stripe\nSTRIPE_MODE=test\nPAYMENT_LIVE_ENABLED=false\n')
        fake = self.root / 'bin/stripe'
        fake.write_text('''#!/usr/bin/env python3
import os, sys
if sys.argv[1] == 'whoami':
    print('Profile: default')
    print('Authenticated: ' + os.environ['FIXTURE_AUTHENTICATED'])
else:
    print('stripe version synthetic')
''')
        fake.chmod(0o700)
        for name in ['curl', 'pgrep']:
            fake = self.root / 'bin' / name
            fake.write_text('#!/bin/sh\nexit 1\n')
            fake.chmod(0o700)

    def status(self, authenticated):
        environment = os.environ.copy()
        environment['PATH'] = str(self.root / 'bin') + ':' + environment['PATH']
        environment['FIXTURE_AUTHENTICATED'] = authenticated
        return subprocess.run(['bash', str(self.script)], env=environment, capture_output=True, text=True, check=True, timeout=10).stdout

    def test_successful_cli_exit_without_authentication_is_reported_as_disconnected(self):
        output = self.status('false')
        self.assertIn('Authentication: Not authenticated', output)
        self.assertNotIn('Authentication: Connected', output)
        self.assertIn('Payment Provider: stripe', output)

    def test_authenticated_cli_profile_is_reported_as_connected(self):
        output = self.status('true')
        self.assertIn('Authentication: Connected', output)


if __name__ == '__main__':
    unittest.main()
