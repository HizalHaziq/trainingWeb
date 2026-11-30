<?php

namespace Tests\Feature;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class TrustedProxySecurityTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['security.trusted_proxies' => []]);
        Route::get('/__test/proxy', fn (Request $request): array => [
            'ip' => $request->ip(), 'secure' => $request->isSecure(), 'url' => $request->url(),
        ]);
    }

    public function test_direct_clients_cannot_spoof_scheme_host_or_client_ip(): void
    {
        $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.12'])->withHeaders([
            'X-Forwarded-For' => '192.0.2.99', 'X-Forwarded-Proto' => 'https',
            'X-Forwarded-Host' => 'attacker.example', 'X-Forwarded-Port' => '443',
        ])->get('http://localhost/__test/proxy')->assertOk()->assertExactJson([
            'ip' => '198.51.100.12', 'secure' => false, 'url' => 'http://localhost/__test/proxy',
        ]);
    }

    public function test_approved_proxy_preserves_https_and_client_ip_but_cannot_supply_forwarded_host(): void
    {
        config(['security.trusted_proxies' => ['10.20.0.0/24']]);
        $this->withServerVariables(['REMOTE_ADDR' => '10.20.0.15'])->withHeaders([
            'X-Forwarded-For' => '192.0.2.99', 'X-Forwarded-Proto' => 'https',
            'X-Forwarded-Host' => 'attacker.example', 'X-Forwarded-Port' => '1',
        ])->get('http://localhost:8443/__test/proxy')->assertOk()->assertExactJson([
            'ip' => '192.0.2.99', 'secure' => true, 'url' => 'https://localhost:8443/__test/proxy',
        ]);
    }

    public function test_unapproved_peer_cannot_gain_trust_using_a_provider_style_hostname(): void
    {
        $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.12'])->withHeaders([
            'X-Forwarded-For' => '192.0.2.99', 'X-Forwarded-Proto' => 'https',
        ])->get('http://spoof.on-forge.com/__test/proxy')->assertOk()
            ->assertJsonPath('secure', false)->assertJsonPath('ip', '198.51.100.12');
    }

    public function test_spoofed_addresses_cannot_reset_a_direct_clients_rate_limit(): void
    {
        Route::get('/__test/limited', fn (): string => 'ok')->middleware('throttle:2,1');
        $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.43']);
        foreach (['192.0.2.1', '192.0.2.2'] as $ip) {
            $this->withHeader('X-Forwarded-For', $ip)->get('/__test/limited')->assertOk();
        }
        $this->withHeader('X-Forwarded-For', '192.0.2.3')->get('/__test/limited')->assertTooManyRequests();
    }

    #[TestWith(['*'])]
    #[TestWith(['0.0.0.0/0'])]
    #[TestWith(['::/0'])]
    #[TestWith(['10.0.0.0/33'])]
    #[TestWith(['REMOTE_ADDR'])]
    public function test_unsafe_proxy_configuration_fails_closed(string $proxy): void
    {
        config(['security.trusted_proxies' => [$proxy], 'app.debug' => false]);
        $this->get('/__test/proxy')->assertStatus(500);
    }

    public function test_approved_https_proxy_marks_session_cookie_secure_by_default(): void
    {
        config([
            'security.trusted_proxies' => ['127.0.0.1'],
            'session.secure' => null,
        ]);

        $response = $this->withServerVariables(['REMOTE_ADDR' => '127.0.0.1'])
            ->withHeaders(['X-Forwarded-Proto' => 'https'])
            ->get('http://127.0.0.1:8443/');

        $response->assertOk();

        $sessionCookie = collect($response->headers->getCookies())
            ->first(fn ($cookie): bool => $cookie->getName() === config('session.cookie'));

        $this->assertNotNull($sessionCookie);
        $this->assertTrue($sessionCookie->isSecure());
    }
}
