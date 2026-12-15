<?php

namespace Tests\Feature;

use App\Models\Message;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class ChatApiTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(): array
    {
        $token = Str::random(60);
        $user = User::factory()->create(['api_token' => hash('sha256', $token)]);

        return [$user, $token];
    }

    public function test_contacts_never_leak_api_token(): void
    {
        [$sender, $senderToken] = $this->makeUser();
        $receiver = User::factory()->create(['api_token' => hash('sha256', 'rahasia')]);

        Message::create([
            'sender_id' => $sender->id,
            'receiver_id' => $receiver->id,
            'text' => 'Halo',
        ]);

        $response = $this->withToken($senderToken)->getJson('/api/chat/contacts');

        $response->assertOk();
        $response->assertJsonMissing(['api_token' => hash('sha256', 'rahasia')]);
        $this->assertStringNotContainsString('api_token', $response->getContent());
    }

    public function test_cannot_send_message_to_unknown_contact(): void
    {
        [, $token] = $this->makeUser();

        $this->withToken($token)
            ->postJson('/api/chat/999999', ['text' => 'Halo'])
            ->assertNotFound();
    }

    public function test_cannot_send_message_to_self(): void
    {
        [$user, $token] = $this->makeUser();

        $this->withToken($token)
            ->postJson("/api/chat/{$user->id}", ['text' => 'Halo'])
            ->assertStatus(422);
    }

    public function test_whitespace_only_message_is_rejected(): void
    {
        [$sender, $senderToken] = $this->makeUser();
        $receiver = User::factory()->create();

        $this->withToken($senderToken)
            ->postJson("/api/chat/{$receiver->id}", ['text' => '   '])
            ->assertStatus(400);

        $this->assertDatabaseCount('messages', 0);
    }

    public function test_user_can_send_and_read_message_thread(): void
    {
        [$sender, $senderToken] = $this->makeUser();
        $receiver = User::factory()->create();

        $this->withToken($senderToken)
            ->postJson("/api/chat/{$receiver->id}", ['text' => 'Halo penjual'])
            ->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.text', 'Halo penjual');

        $this->assertDatabaseHas('messages', [
            'sender_id' => $sender->id,
            'receiver_id' => $receiver->id,
            'text' => 'Halo penjual',
        ]);

        $this->withToken($senderToken)
            ->getJson("/api/chat/{$receiver->id}")
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonCount(1, 'data');
    }
}
