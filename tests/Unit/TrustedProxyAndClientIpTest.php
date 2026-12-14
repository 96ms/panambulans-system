<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Shared\Http\ClientIpResolver;
use App\Shared\Http\HttpsEnforcer;
use App\Shared\Http\Request;
use App\Shared\Http\TrustedProxyMatcher;
use PHPUnit\Framework\TestCase;
use Tests\TestConfigFactory;

final class TrustedProxyAndClientIpTest extends TestCase
{
    public function testIgnoresForwardedHeadersFromUntrustedRemoteAddr(): void
    {
        $config = TestConfigFactory::create([
            'app' => [
                'trust_proxy_headers' => true,
                'trusted_proxies' => ['10.0.0.0/8', '172.16.0.0/12'],
            ],
        ]);
        $resolver = new ClientIpResolver($config, new TrustedProxyMatcher($config->trustedProxies));
        $request = new Request('GET', '/', [], [], [
            'REMOTE_ADDR' => '198.51.100.20',
            'HTTP_X_FORWARDED_FOR' => '203.0.113.9',
            'HTTP_CF_CONNECTING_IP' => '203.0.113.10',
        ], []);

        self::assertSame('198.51.100.20', $resolver->resolve($request));
    }

    public function testResolvesRightmostUntrustedIpBehindTrustedProxies(): void
    {
        $config = TestConfigFactory::create([
            'app' => [
                'trust_proxy_headers' => true,
                'trusted_proxies' => ['10.0.0.0/8', '2001:db8:1::/48'],
            ],
        ]);
        $matcher = new TrustedProxyMatcher($config->trustedProxies);
        $resolver = new ClientIpResolver($config, $matcher);

        $request = new Request('GET', '/', [], [], [
            'REMOTE_ADDR' => '10.10.1.5',
            'HTTP_X_FORWARDED_FOR' => '198.51.100.77, 203.0.113.45, 10.20.0.2',
        ], []);

        self::assertSame('203.0.113.45', $resolver->resolve($request));
        self::assertTrue($matcher->isTrusted('2001:db8:1:abcd::1'));
        self::assertFalse($matcher->isTrusted('2001:db8:2::1'));
    }

    public function testHttpsEnforcerRejectsSpoofedForwardedProtoFromUntrustedIp(): void
    {
        $config = TestConfigFactory::create([
            'app' => [
                'require_https' => true,
                'trust_proxy_headers' => true,
                'trusted_proxies' => ['10.0.0.1/32'],
            ],
        ]);
        $enforcer = new HttpsEnforcer($config, new TrustedProxyMatcher($config->trustedProxies));

        $untrusted = new Request('GET', '/login', [], [], [
            'REMOTE_ADDR' => '198.51.100.5',
            'HTTP_X_FORWARDED_PROTO' => 'https',
        ], []);
        self::assertFalse($enforcer->isSecureRequest($untrusted));

        $trusted = new Request('GET', '/login', [], [], [
            'REMOTE_ADDR' => '10.0.0.1',
            'HTTP_X_FORWARDED_PROTO' => 'https',
        ], []);
        self::assertTrue($enforcer->isSecureRequest($trusted));
    }
}
