<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

/**
 * Notifikasi in-app sederhana yang disimpan ke database dan disiarkan
 * via WebSocket (Reverb) ke kanal privat pengguna.
 *
 * Tipe dibedakan lewat [kind] agar aplikasi Flutter dapat memilih ikon
 * dan aksi tanpa harus mem-parsing teks.
 */
class AppNotification extends Notification
{
    use Queueable;

    public function __construct(
        public readonly string $title,
        public readonly string $message,
        public readonly string $kind = 'info',
        public readonly array $payload = [],
    ) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        $settings = $notifiable->notification_preferences[$this->kind] ?? [];
        $channels = [];

        if (($settings['in_app'] ?? true) === true) {
            $channels[] = 'database';
        }
        if (($settings['realtime'] ?? true) === true) {
            $channels[] = 'broadcast';
        }

        return $channels;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'title' => $this->title,
            'message' => $this->message,
            'kind' => $this->kind,
            'payload' => $this->payload,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function toBroadcast(object $notifiable): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'message' => $this->message,
            'kind' => $this->kind,
            'payload' => $this->payload,
            'created_at' => now()->toIso8601String(),
        ];
    }
}
