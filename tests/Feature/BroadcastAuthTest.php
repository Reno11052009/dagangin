<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Str;
use Tests\TestCase;

class BroadcastAuthTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Channel authorization hanya ditegakkan oleh broadcaster nyata (reverb/
        // pusher). Driver null di test global tidak memvalidasi channel, jadi
        // pakai reverb di sini agar otorisasi channel privat benar-benar diuji.
        Config::set('broadcasting.default', 'reverb');
        Config::set('broadcasting.connections.reverb', [
            'driver' => 'reverb',
            'key' => 'testing-key',
            'secret' => 'testing-secret',
            'app_id' => 'testing',
            'options' => [
                'host' => '127.0.0.1',
                'port' => 8080,
                'scheme' => 'http',
                'useTLS' => false,
            ],
        ]);

        // Bangun ulang broadcaster dengan koneksi reverb, lalu daftarkan ulang
        // channel authorization agar definisi di routes/channels.php tetap ada.
        app()->forgetInstance(\Illuminate\Contracts\Broadcasting\Factory::class);
        app()->forgetInstance(\Illuminate\Broadcasting\BroadcastManager::class);
        require base_path('routes/channels.php');
    }

    public function test_broadcasting_auth_requires_valid_token(): void
    {
        $this->postJson('/broadcasting/auth', [
            'channel_name' => 'private-chat.1',
            'socket_id' => '123.456',
        ])->assertUnauthorized();
    }

    public function test_user_can_authorize_own_private_channel(): void
    {
        $token = Str::random(60);
        $user = User::factory()->create(['api_token' => hash('sha256', $token)]);

        $response = $this->withToken($token)->postJson('/broadcasting/auth', [
            'channel_name' => 'private-chat.'.$user->id,
            'socket_id' => '123.456',
        ]);

        $response->assertOk();
        $this->assertArrayHasKey('auth', $response->json());
    }

    public function test_user_cannot_authorize_another_users_channel(): void
    {
        $token = Str::random(60);
        User::factory()->create(['api_token' => hash('sha256', $token)]);
        $other = User::factory()->create();

        $this->withToken($token)->postJson('/broadcasting/auth', [
            'channel_name' => 'private-chat.'.$other->id,
            'socket_id' => '123.456',
        ])->assertForbidden();
    }
}
