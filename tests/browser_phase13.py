"""Local Phase 13 browser smoke checks; credentials must be supplied privately."""
import json
import os
from pathlib import Path
from playwright.sync_api import sync_playwright

OUT = Path(os.environ.get('PHASE13_ARTIFACTS', '.runtime/phase-13/browser'))
OUT.mkdir(parents=True, exist_ok=True, mode=0o700)
results = []


def check(name, condition):
    results.append({'check': name, 'status': 'PASS' if condition else 'FAIL'})


with sync_playwright() as playwright:
    browser = playwright.chromium.launch(executable_path=os.environ.get('CHROMIUM_EXECUTABLE', '/usr/bin/chromium'), headless=True)
    for port in [8000, 8080, 8443]:
        base = ('https' if port == 8443 else 'http') + f'://127.0.0.1:{port}'
        for width in [390, 1440]:
            context = browser.new_context(ignore_https_errors=port == 8443, viewport={'width': width, 'height': 900})
            # This smoke suite cannot contact payment, mail or other external services.
            context.route('**/*', lambda route: route.continue_() if route.request.url.startswith(base + '/') else route.abort())
            page = context.new_page()
            errors = []
            page.on('pageerror', lambda error: errors.append(str(error)))
            for path in ['/', '/trainings', '/admin/login', '/registration/status', '/my-certificates']:
                response = page.goto(base + path, wait_until='networkidle')
                prefix = f'{port}/{width}{path}'
                check(prefix + ' status', response.status == 200)
                check(prefix + ' reflow', page.evaluate('document.documentElement.scrollWidth <= innerWidth'))
                if port == 8443:
                    insecure = page.locator('[src^="http://127.0.0.1"], link[href^="http://127.0.0.1"]')
                    check(prefix + ' HTTPS assets', insecure.count() == 0)
            check(f'{port}/{width} JavaScript', not errors)
            if port != 8000:
                page.goto(base + '/admin/login', wait_until='networkidle')
                page.locator('input[type=email]').fill(os.environ['PHASE13_DEMO_EMAIL'])
                page.locator('input[type=password]').fill(os.environ['PHASE13_DEMO_PASSWORD'])
                page.get_by_role('button', name='Sign in', exact=True).click()
                page.wait_for_url(base + '/admin', timeout=20000)
                for path in ['/admin', '/admin/trainings', '/admin/trainings/create', '/admin/registrations',
                             '/admin/completions', '/admin/certificates', '/admin/payments', '/admin/reports', '/admin/website-settings',
                             '/trainings/phase13-supervisor-demonstration']:
                    response = page.goto(base + path, wait_until='networkidle')
                    check(f'{port}/{width}{path} staff access', response.status == 200 and '/login' not in page.url)
                    check(f'{port}/{width}{path} reflow', page.evaluate('document.documentElement.scrollWidth <= innerWidth'))
                if os.environ.get('PHASE13_DEMO_IDENTIFIERS'):
                    identifiers = json.loads(Path(os.environ['PHASE13_DEMO_IDENTIFIERS']).read_text())
                    certificate = '/certificates/' + identifiers['certificate_number'] + '/download'
                    pdf = context.request.get(base + certificate)
                    check(f'{port}/{width} authorized fictional PDF', pdf.status == 200 and pdf.body().startswith(b'%PDF-1.4'))
                    anonymous = browser.new_context(ignore_https_errors=port == 8443)
                    check(f'{port}/{width} anonymous PDF denied', anonymous.request.get(base + certificate).status == 404)
                    verification = anonymous.new_page()
                    response = verification.goto(base + '/verify-certificate/' + identifiers['verification_token'], wait_until='networkidle')
                    check(f'{port}/{width} public verification masks learner', response.status == 200 and 'Fictional Certificate Learner' not in verification.inner_text('body'))
                    anonymous.close()
                if port == 8443:
                    cookies = context.cookies()
                    session = [cookie for cookie in cookies if cookie['name'] == 'company_training_staging_session']
                    check(f'{port}/{width} secure session cookie', bool(session) and session[0]['secure'] and session[0]['httpOnly'] and session[0]['sameSite'] == 'Lax')
                page.screenshot(path=str(OUT / f'admin-{port}-{width}.png'), full_page=True)
                check(f'{port}/{width} authenticated JavaScript', not errors)
            context.close()
    browser.close()

(OUT / 'results.json').write_text(json.dumps(results, indent=2))
summary = {'checks': len(results), 'passed': sum(result['status'] == 'PASS' for result in results), 'failed': sum(result['status'] == 'FAIL' for result in results)}
print(json.dumps(summary))
if summary['failed']:
    raise SystemExit(1)
