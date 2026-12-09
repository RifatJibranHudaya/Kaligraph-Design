<?php

namespace App\Http\Middleware;

use Illuminate\Http\Middleware\TrustProxies as Middleware;
use Illuminate\Http\Request;

class TrustProxies extends Middleware
{
    /**
     * The trusted proxies for this application.
     *
     * SECURITY: jangan pernah memakai '*' secara default. Wildcard membuat
     * header X-Forwarded-For bisa dipalsukan sehingga rate limiter berbasis IP
     * (login/register/OTP) dapat dilewati. Isi TRUSTED_PROXIES di .env hanya
     * dengan IP reverse proxy/load balancer yang benar-benar Anda kendalikan.
     *
     * @var array<int, string>|string|null
     */
    protected $proxies = ['127.0.0.1', '::1'];

    /**
     * The headers that should be used to detect proxies.
     *
     * @var int
     */
    protected $headers =
        Request::HEADER_X_FORWARDED_FOR |
        Request::HEADER_X_FORWARDED_HOST |
        Request::HEADER_X_FORWARDED_PORT |
        Request::HEADER_X_FORWARDED_PROTO |
        Request::HEADER_X_FORWARDED_AWS_ELB;

    public function __construct()
    {
        $configured = trim((string) config('app.trusted_proxies', ''));

        if ($configured === '') {
            return;
        }

        if ($configured === '*') {
            // Hanya digunakan bila seluruh trafik memang lewat proxy tepercaya
            // (mis. Laravel di belakang CDN yang tidak bisa diakses langsung).
            $this->proxies = '*';

            return;
        }

        $this->proxies = array_values(array_filter(array_map('trim', explode(',', $configured))));
    }
}
