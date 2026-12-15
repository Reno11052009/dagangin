<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;

class NotificationApiController extends Controller
{
    public function preferences(Request $request)
    {
        return response()->json([
            'success' => true,
            'data' => ['preferences' => $request->user()->notification_preferences ?? []],
        ]);
    }

    public function updatePreferences(Request $request)
    {
        $validated = $request->validate([
            'preferences' => ['required', 'array:payment,order,shipping,return,info'],
            'preferences.*' => ['required', 'array:in_app,realtime'],
            'preferences.*.in_app' => ['sometimes', 'boolean'],
            'preferences.*.realtime' => ['sometimes', 'boolean'],
        ]);

        $user = $request->user();
        $preferences = $user->notification_preferences ?? [];
        foreach ($validated['preferences'] as $kind => $settings) {
            $preferences[$kind] = array_merge($preferences[$kind] ?? [], $settings);
        }
        $user->forceFill(['notification_preferences' => $preferences])->save();

        return response()->json([
            'success' => true,
            'message' => 'Preferensi notifikasi diperbarui.',
            'data' => ['preferences' => $preferences],
        ]);
    }

    /**
     * Daftar notifikasi pengguna (terbaru lebih dulu).
     */
    public function index(Request $request)
    {
        $notifications = $request->user()->notifications()
            ->latest()
            ->limit(50)
            ->get()
            ->map(fn (DatabaseNotification $notification) => [
                'id' => $notification->id,
                'title' => $notification->data['title'] ?? 'Notifikasi',
                'message' => $notification->data['message'] ?? '',
                'kind' => $notification->data['kind'] ?? 'info',
                'payload' => $notification->data['payload'] ?? [],
                'read' => $notification->read_at !== null,
                'created_at' => $notification->created_at?->toIso8601String(),
            ]);

        return response()->json([
            'success' => true,
            'message' => 'Daftar notifikasi',
            'data' => [
                'items' => $notifications,
                'unread' => $request->user()->unreadNotifications()->count(),
            ],
        ]);
    }

    /**
     * Jumlah notifikasi yang belum dibaca (untuk badge).
     */
    public function unreadCount(Request $request)
    {
        return response()->json([
            'success' => true,
            'data' => [
                'unread' => $request->user()->unreadNotifications()->count(),
            ],
        ]);
    }

    /**
     * Tandai satu notifikasi sebagai dibaca.
     */
    public function markAsRead(Request $request, string $id)
    {
        $notification = $request->user()->notifications()->findOrFail($id);
        $notification->markAsRead();

        return response()->json([
            'success' => true,
            'message' => 'Notifikasi ditandai dibaca.',
        ]);
    }

    /**
     * Tandai semua notifikasi sebagai dibaca.
     */
    public function markAllAsRead(Request $request)
    {
        $now = now();
        $request->user()->unreadNotifications()->update(['read_at' => $now, 'updated_at' => $now]);

        return response()->json([
            'success' => true,
            'message' => 'Semua notifikasi ditandai dibaca.',
        ]);
    }
}
