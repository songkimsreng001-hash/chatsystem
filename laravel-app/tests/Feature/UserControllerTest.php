<?php

namespace Tests\Feature;

use App\Models\Chat;
use App\Models\ChatMember;
use App\Models\ChatMessage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_blocks_deleting_a_user_with_chat_history(): void
    {
        $admin = User::factory()->create(['level' => 'ADMIN', 'status' => 'ENABLED']);
        $user = User::factory()->create();
        $chat = Chat::create([
            'creator_id' => $user->id,
            'type' => 'personal',
        ]);
        ChatMember::create([
            'chat_id' => $chat->id,
            'user_id' => $user->id,
        ]);
        ChatMessage::create([
            'chat_id' => $chat->id,
            'creator_id' => $user->id,
            'content' => 'Hello',
        ]);

        $this->actingAs($admin, 'sanctum')
            ->deleteJson("/api/manage/users/delete/{$user->id}")
            ->assertConflict();

        $this->assertDatabaseHas('users', ['id' => $user->id]);
    }

    public function test_it_deletes_a_user_without_chat_history(): void
    {
        $admin = User::factory()->create(['level' => 'ADMIN', 'status' => 'ENABLED']);
        $user = User::factory()->create();

        $this->actingAs($admin, 'sanctum')
            ->deleteJson("/api/manage/users/delete/{$user->id}")
            ->assertOk();

        $this->assertDatabaseMissing('users', ['id' => $user->id]);
    }
}
