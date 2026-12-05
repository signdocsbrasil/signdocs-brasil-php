<?php

declare(strict_types=1);

namespace SignDocsBrasil\Api\TokenCache;

/**
 * Immutable value object representing a cached OAuth2 access token
 * along with its absolute expiry timestamp.
 */
final class CachedToken
{
    public function __construct(
        public readonly string $accessToken,
        public readonly float $expiresAt,
        /** Space-separated scopes granted by the server, when known. Since 2.4.1. */
        public readonly ?string $scope = null,
    ) {
    }

    public function isExpired(float $now, int $skewSeconds = 30): bool
    {
        return $now >= ($this->expiresAt - $skewSeconds);
    }
}
