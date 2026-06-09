<?php

namespace App\Services\Notifications;

final readonly class DeliveryResult
{
    private function __construct(
        public string $state,
        public ?string $error = null,
    ) {
    }

    public static function delivered(): self
    {
        return new self('delivered');
    }

    public static function discarded(?string $error = null): self
    {
        return new self('discarded', $error);
    }

    public static function retry(?string $error = null): self
    {
        return new self('retry', $error);
    }

    public static function skipped(): self
    {
        return new self('skipped');
    }
}
