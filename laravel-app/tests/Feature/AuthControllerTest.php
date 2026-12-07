<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class AuthControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_user_without_a_password_gets_a_validation_error_when_signing_in(): void
    {
        $user = User::factory()->create(['password' => null]);

        $this->postJson('/api/signin', [
            'email' => $user->email,
            'password' => 'password',
        ])->assertUnprocessable()->assertJsonValidationErrors('password');
    }

    public function test_a_throttled_password_reset_request_is_not_reported_as_successful(): void
    {
        $user = User::factory()->create();
        Password::shouldReceive('sendResetLink')
            ->once()
            ->andReturn(Password::RESET_THROTTLED);

        $this->postJson('/api/send/reset-password-email', [
            'email' => $user->email,
            'callback_url' => 'http://localhost:5173/set-new-password',
        ])->assertUnprocessable()->assertJsonValidationErrors('email');
    }
}
