<?php

namespace App\Services\Notifications\Providers;

final readonly class GatewayResult
{
    public function __construct(
        public string $provider,
        public string $providerMessageId,
    ) {
    }
}
