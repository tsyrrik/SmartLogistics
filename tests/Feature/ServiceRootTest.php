<?php

declare(strict_types=1);

namespace Tests\Feature;

use Tests\TestCase;

final class ServiceRootTest extends TestCase
{
    public function test_it_returns_service_metadata(): void
    {
        $this->getJson('/')
            ->assertOk()
            ->assertJsonPath('service', 'notification-service')
            ->assertJsonPath('status', 'ok')
            ->assertJsonStructure([
                'docs',
                'api' => [
                    'create_batch',
                    'subscriber_history',
                ],
            ]);
    }
}
