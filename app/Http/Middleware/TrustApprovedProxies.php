<?php

namespace App\Http\Middleware;

use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Http\Request;
use InvalidArgumentException;

class TrustApprovedProxies extends TrustProxies
{
    protected function setTrustedProxyIpAddresses(Request $request): void
    {
        $proxies = config('security.trusted_proxies', []);

        foreach ($proxies as $proxy) {
            $parts = explode('/', $proxy);
            $address = $parts[0];
            $maximumPrefix = filter_var($address, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) ? 32 : 128;

            if (count($parts) > 2 || ! filter_var($address, FILTER_VALIDATE_IP)
                || (isset($parts[1]) && (! ctype_digit($parts[1]) || (int) $parts[1] < 1 || (int) $parts[1] > $maximumPrefix))) {
                throw new InvalidArgumentException('TRUSTED_PROXIES must contain explicit IP addresses or restricted CIDR networks.');
            }
        }

        $request::setTrustedProxies($proxies, Request::HEADER_X_FORWARDED_FOR | Request::HEADER_X_FORWARDED_PROTO);
    }
}
