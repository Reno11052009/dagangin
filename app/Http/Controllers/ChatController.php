<?php

namespace App\Http\Controllers;

use App\Models\Message;
use App\Models\produk;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ChatController extends Controller
{
    public function index(Request $request): View
    {
        $userId = $request->user()->id;
        $contactIds = Message::query()
            ->where('sender_id', $userId)
            ->orWhere('receiver_id', $userId)
            ->get(['sender_id', 'receiver_id'])
            ->flatMap(fn (Message $message) => [$message->sender_id, $message->receiver_id])
            ->unique()
            ->reject(fn ($id) => (string) $id === (string) $userId);

        $contacts = User::whereIn('id', $contactIds)->with('seller')->orderBy('name')->get();

        return view('chat.index', compact('contacts'));
    }

    public function show(Request $request, string $contact): View|RedirectResponse
    {
        $user = $request->user();
        $contactUser = User::with('seller')->findOrFail($contact);
        abort_if($contactUser->id === $user->id, 404);

        $product = null;
        if ($request->filled('product_id')) {
            $product = produk::findOrFail($request->string('product_id')->toString());
            abort_unless($product->seller?->user_id === $contactUser->id, 403);
        }

        $messages = Message::with('product')
            ->where(fn ($query) => $query->where('sender_id', $user->id)->where('receiver_id', $contactUser->id))
            ->orWhere(fn ($query) => $query->where('sender_id', $contactUser->id)->where('receiver_id', $user->id))
            ->orderBy('created_at')
            ->get();

        Message::where('sender_id', $contactUser->id)
            ->where('receiver_id', $user->id)
            ->where('is_read', false)
            ->update(['is_read' => true]);

        return view('chat.show', compact('contactUser', 'messages', 'product'));
    }

    public function send(Request $request, string $contact): RedirectResponse|JsonResponse
    {
        $contactUser = User::findOrFail($contact);
        abort_if($contactUser->id === $request->user()->id, 404);
        $validated = $request->validate([
            'text' => ['required', 'string', 'max:5000'],
            'product_id' => ['nullable', 'uuid', 'exists:products,id'],
        ]);

        if (! empty($validated['product_id'])) {
            $product = produk::with('seller')->findOrFail($validated['product_id']);
            abort_unless($product->seller?->user_id === $contactUser->id, 403);
        }

        $message = Message::create([
            'sender_id' => $request->user()->id,
            'receiver_id' => $contactUser->id,
            'text' => trim($validated['text']),
            'product_id' => $validated['product_id'] ?? null,
        ]);

        $productId = $validated['product_id'] ?? null;

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'data' => $message,
            ], 201);
        }

        return redirect()->route('chat.show', [
            'contact' => $contactUser->id,
            ...($productId ? ['product_id' => $productId] : []),
        ]);
    }
}
