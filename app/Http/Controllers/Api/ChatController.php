<?php

namespace App\Http\Controllers\Api;

use App\Events\MessageSent;
use App\Http\Controllers\Controller;
use App\Models\Message;
use App\Models\User;
use Illuminate\Http\Request;

class ChatController extends Controller
{
    public function contacts(Request $request)
    {
        $userId = $request->user()->id;

        // Ambil id lawan bicara dari kedua arah lalu ringkas menjadi satu daftar id.
        $contactIds = Message::query()
            ->where('sender_id', $userId)
            ->orWhere('receiver_id', $userId)
            ->get(['sender_id', 'receiver_id'])
            ->flatMap(fn (Message $message) => [$message->sender_id, $message->receiver_id])
            ->map(fn ($id) => (string) $id)
            ->reject(fn (string $id) => $id === $userId)
            ->unique()
            ->values();

        // Hanya kirim field yang dibutuhkan klien, bukan seluruh model User.
        $contacts = User::query()
            ->whereIn('id', $contactIds)
            ->with(['seller:id,user_id,nama_toko'])
            ->get(['id', 'name', 'avatar', 'created_at'])
            ->map(fn (User $user) => [
                'id' => $user->id,
                'name' => $user->name,
                'avatar_url' => $user->avatar_url,
                'seller' => $user->seller ? [
                    'nama_toko' => $user->seller->nama_toko,
                ] : null,
            ]);

        return response()->json([
            'success' => true,
            'data' => $contacts,
        ]);
    }

    public function history(Request $request, $contactId)
    {
        $userId = $request->user()->id;
        $contactId = $this->resolveContact($contactId);

        $messages = Message::with('product')
            ->where(function ($q) use ($userId, $contactId) {
                $q->where('sender_id', $userId)
                    ->where('receiver_id', $contactId);
            })
            ->orWhere(function ($q) use ($userId, $contactId) {
                $q->where('sender_id', $contactId)
                    ->where('receiver_id', $userId);
            })
            ->orderBy('created_at', 'asc')
            ->get();

        // Tandai hanya pesan masuk dari kontak ini sebagai sudah dibaca.
        Message::where('sender_id', $contactId)
            ->where('receiver_id', $userId)
            ->where('is_read', false)
            ->update(['is_read' => true]);

        return response()->json([
            'success' => true,
            'data' => $messages,
        ]);
    }

    public function send(Request $request, $contactId)
    {
        $userId = $request->user()->id;
        $contactId = $this->resolveContact($contactId);

        if ($contactId === $userId) {
            return response()->json(['error' => 'Tidak dapat mengirim pesan ke diri sendiri.'], 422);
        }

        $validated = $request->validate([
            'text' => 'nullable|string|max:5000',
            'product_id' => 'nullable|uuid|exists:products,id',
        ]);

        $text = trim((string) ($validated['text'] ?? ''));
        $productId = $validated['product_id'] ?? null;

        if ($text === '' && ! $productId) {
            return response()->json(['error' => 'Pesan tidak boleh kosong'], 400);
        }

        $message = Message::create([
            'sender_id' => $userId,
            'receiver_id' => $contactId,
            'text' => $text === '' ? null : $text,
            'product_id' => $productId,
        ]);

        broadcast(new MessageSent($message))->toOthers();

        return response()->json([
            'success' => true,
            'data' => $message->load('product'),
        ], 201);
    }

    /**
     * Pastikan lawan bicara benar-benar ada sebelum dipakai, agar tidak bisa
     * mengirim ke id sembarang atau memicu galat foreign key.
     */
    private function resolveContact($contactId): string
    {
        if (! is_string($contactId) || ! \Illuminate\Support\Str::isUuid($contactId) || ! User::whereKey($contactId)->exists()) {
            abort(404, 'Kontak tidak ditemukan.');
        }

        return $contactId;
    }
}
