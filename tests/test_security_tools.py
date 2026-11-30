"""Security-tool regressions; all fixture values are synthetic and never printed."""
import contextlib
import io
import json
import os
from pathlib import Path
import runpy
import subprocess
import tempfile
import unittest
from unittest.mock import patch

ROOT = Path(__file__).resolve().parents[1]


class SecretScannerTest(unittest.TestCase):
    def scan(self, source, filename='probe.py'):
        with tempfile.TemporaryDirectory() as folder:
            root = Path(folder)
            path = root / filename if '/' in filename or filename.startswith('.') else root / 'tests' / filename
            path.parent.mkdir(parents=True, exist_ok=True)
            path.write_text(source)
            return subprocess.run([str(ROOT / 'bin/audit-report-secrets'), '--root', str(root)], capture_output=True, text=True)

    def test_original_environment_default_pattern_is_detected_without_echoing_the_value(self):
        value = 'fixture_only_' + 'A' * 24
        result = self.scan('import os\npassword = os.environ.get("ADMIN_PASSWORD", ' + repr(value) + ')\n')
        self.assertEqual(1, result.returncode)
        self.assertIn('tests/probe.py:2', result.stdout)
        self.assertNotIn(value, result.stdout + result.stderr)

    def test_multiline_defaults_cannot_hide_behind_a_synthetic_marker(self):
        result = self.scan('import os\npassword = os.environ.get(\n "ADMIN_PASSWORD",\n "fixture_only_example"\n) # synthetic_fixture\n')
        self.assertEqual(1, result.returncode)

    def test_no_default_and_empty_default_are_safe(self):
        result = self.scan('import os\npassword = os.environ.get("ADMIN_PASSWORD")\nsecret = os.environ.get("API_SECRET", "")\n')
        self.assertEqual(0, result.returncode)

    def test_getenv_password_defaults_are_detected(self):
        result = self.scan('import os\npassword = os.getenv("ADMIN_PASSWORD", "fixture_only_example")\n')
        self.assertEqual(1, result.returncode)

    def test_php_environment_password_defaults_are_detected(self):
        result = self.scan("<?php $credential = env('ADMIN_PASSWORD', 'fixture_only_example');\n", 'probe.php')
        self.assertEqual(1, result.returncode)

    def test_password_broker_and_token_table_names_are_not_credentials(self):
        result = self.scan("<?php $broker = env('AUTH_PASSWORD_BROKER', 'users'); $table = env('AUTH_PASSWORD_RESET_TOKEN_TABLE', 'password_reset_tokens');\n", 'probe.php')
        self.assertEqual(0, result.returncode)

    def test_deployment_files_are_scanned_without_echoing_values(self):
        value = 'whsec_' + 'X' * 30
        result = self.scan('STRIPE_WEBHOOK_SECRET=' + value, 'deploy/scripts/probe.sh')
        self.assertEqual(1, result.returncode)
        self.assertIn('deploy/scripts/probe.sh:1', result.stdout)
        self.assertNotIn(value, result.stdout + result.stderr)

    def test_plaintext_template_password_is_detected_but_placeholders_are_allowed(self):
        value = 'ExampleValue' + 'X' * 12
        result = self.scan(
            'APP_KEY=REPLACE_WITH_GENERATED_APP_KEY\nDB_PASSWORD=' + value + '\nMAIL_PASSWORD=null\n',
            '.env.production.example',
        )
        self.assertEqual(1, result.returncode)
        self.assertEqual(['.env.production.example:2'], result.stdout.splitlines()[1:])
        self.assertNotIn(value, result.stdout + result.stderr)


class BrowserCredentialsTest(unittest.TestCase):
    @classmethod
    def setUpClass(cls):
        cls.load = staticmethod(runpy.run_path(str(ROOT / 'tests/browser_accessibility.py'))['load_staff_credentials'])

    def test_missing_authentication_configuration_fails_closed(self):
        with patch.dict(os.environ, {}, clear=True):
            with self.assertRaisesRegex(RuntimeError, 'Explicit browser credentials'):
                self.load('super_administrator')

    def test_both_email_and_password_must_be_explicit(self):
        with patch.dict(os.environ, {'ADMIN_PASSWORD': 'fixture_only_example'}, clear=True):
            with self.assertRaises(RuntimeError):
                self.load('super_administrator')

    def test_private_role_credentials_work_and_publicly_readable_files_are_rejected(self):
        with tempfile.TemporaryDirectory() as folder, patch.dict(os.environ, {}, clear=True):
            path = Path(folder) / 'credentials.json'
            path.write_text(json.dumps({'roles': {'super_administrator': {'email': 'fictional@example.test', 'password': 'fixture_only_example'}}}))
            path.chmod(0o600)
            os.environ['BROWSER_CREDENTIALS_FILE'] = str(path)
            self.assertEqual('fictional@example.test', self.load('super_administrator')['email'])
            path.chmod(0o644)
            with self.assertRaisesRegex(RuntimeError, 'private'):
                self.load('super_administrator')


if __name__ == '__main__':
    unittest.main(verbosity=2)
