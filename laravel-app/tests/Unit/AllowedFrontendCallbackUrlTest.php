<?php

namespace Tests\Unit;

use App\Rules\AllowedFrontendCallbackUrl;
use Tests\TestCase;

class AllowedFrontendCallbackUrlTest extends TestCase
{
    public function test_it_accepts_only_the_expected_frontend_origin_and_path(): void
    {
        config(['app.frontend_url' => 'https://chat.example.test']);

        $this->assertTrue(AllowedFrontendCallbackUrl::isAllowed(
            'https://chat.example.test/google/oauth/callback',
            ['/google/oauth/callback'],
        ));
        $this->assertFalse(AllowedFrontendCallbackUrl::isAllowed(
            'https://attacker.example/google/oauth/callback',
            ['/google/oauth/callback'],
        ));
        $this->assertFalse(AllowedFrontendCallbackUrl::isAllowed(
            'https://chat.example.test/set-new-password',
            ['/google/oauth/callback'],
        ));
        $this->assertFalse(AllowedFrontendCallbackUrl::isAllowed(
            'https://chat.example.test/google/oauth/callback?next=https://attacker.example',
            ['/google/oauth/callback'],
        ));
    }
}
