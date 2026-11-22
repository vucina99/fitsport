<?php

namespace App\Services\Privacy;

/**
 * Keyed one-way hash of a client IP (HMAC-SHA256 with the app key). Lets
 * admins spot repeated abuse without storing the raw IP address.
 */
class IpHasher
{
    public function __construct(private readonly string $key) {}

    public function hash(?string $ip): ?string
    {
        if ($ip === null || trim($ip) === '') {
            return null;
        }

        return hash_hmac('sha256', trim($ip), $this->key);
    }
}
