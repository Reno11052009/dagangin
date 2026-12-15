@extends('app')

@section('title', 'Chat '.($contactUser->seller?->nama_toko ?? $contactUser->name))

@section('main-content')
<div class="mx-auto flex min-h-[calc(100svh-10rem)] max-w-3xl flex-col overflow-hidden rounded-[14px] border border-[#e4e4db] bg-[#FFFCF5] sm:min-h-[min(78svh,820px)]">
    <header class="flex min-h-[76px] items-center gap-3 border-b border-[#e4e4db] px-3 sm:px-5">
        <a href="{{ route('chat.index') }}" class="grid min-h-11 min-w-11 place-items-center rounded-lg text-[#245B45] hover:bg-[#eef5f0]" aria-label="Kembali ke daftar pesan">
            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m15 18-6-6 6-6M9 12h11" /></svg>
        </a>
        <div class="min-w-0 flex-1">
            <p class="text-xs font-semibold text-[#526359]">Percakapan dengan</p>
            <h1 class="truncate font-bold text-[#243128]">{{ $contactUser->seller?->nama_toko ?? $contactUser->name }}</h1>
            @if($contactUser->seller)<p class="truncate text-sm text-[#526359]">{{ $contactUser->name }}</p>@endif
        </div>
    </header>

    @if($product)
        <a href="{{ route('products.show', $product->id) }}" class="flex min-h-[68px] items-center gap-3 border-b border-[#e4e4db] bg-[#f7f6f1] px-4 py-2.5 hover:bg-[#f2f0e9]">
            @if($product->gambar)<img src="{{ Storage::disk('public')->url($product->gambar) }}" alt="" width="48" height="48" class="h-12 w-12 shrink-0 rounded-lg object-cover">@endif
            <span class="min-w-0 flex-1"><span class="block text-xs font-semibold text-[#526359]">Produk yang dibahas</span><span class="block truncate text-sm font-semibold text-[#243128]">{{ $product->nama_produk }}</span><span class="text-sm text-[#526359]">Rp {{ number_format($product->harga, 0, ',', '.') }}</span></span>
            <span class="text-sm font-bold text-[#245B45]">Lihat produk</span>
        </a>
    @endif

    <div id="chatMessages" aria-live="polite" aria-label="Pesan percakapan" class="flex-1 space-y-4 overflow-y-auto bg-[#f7f6f1] px-3 py-5 sm:px-6">
        @forelse($messages as $message)
            <div class="flex {{ $message->sender_id === auth()->id() ? 'justify-end' : 'justify-start' }}" data-message-id="{{ $message->id }}">
                <div class="max-w-[88%] rounded-[14px] px-4 py-3 sm:max-w-[78%] {{ $message->sender_id === auth()->id() ? 'rounded-br-sm bg-[#245B45] text-white' : 'rounded-bl-sm border border-[#e4e4db] bg-[#FFFCF5] text-[#243128]' }}">
                    @if($message->product)<a href="{{ route('products.show', $message->product->id) }}" class="mb-1 block text-xs underline">{{ $message->product->nama_produk }}</a>@endif
                    <p class="whitespace-pre-wrap break-words">{{ $message->text }}</p>
                    <time class="mt-1.5 block text-right text-xs {{ $message->sender_id === auth()->id() ? 'text-white/80' : 'text-[#526359]' }}">{{ $message->created_at->format('H:i, d/m') }}</time>
                </div>
            </div>
        @empty
            <div id="chatEmptyState" class="mx-auto mt-8 max-w-sm text-center">
                <p class="font-semibold text-[#243128]">Belum ada pesan</p>
                <p class="mt-1 text-sm text-[#526359]">{{ $product ? 'Tanyakan sesuatu tentang '.$product->nama_produk.'.' : 'Mulai percakapan dengan mengirim pesan.' }}</p>
            </div>
        @endforelse
    </div>

    <form action="{{ route('chat.send', $contactUser->id) }}" method="POST" class="border-t border-[#e4e4db] bg-[#FFFCF5] p-3 pb-[max(.75rem,env(safe-area-inset-bottom))] sm:p-4" id="chatForm">
        @csrf
        @if($product)<input type="hidden" name="product_id" value="{{ $product->id }}">@endif
        <label for="chatText" class="mb-2 block text-xs font-semibold text-[#526359]">Pesan Anda</label>
        <div class="flex items-end gap-2">
            <textarea id="chatText" name="text" required maxlength="5000" rows="1" placeholder="Tulis pesan untuk {{ $contactUser->seller?->nama_toko ?? $contactUser->name }}" class="max-h-32 min-h-12 flex-1 resize-y rounded-lg border border-[#d5d4ca] bg-white px-3 py-3 text-base text-[#243128] placeholder:text-[#667168] focus:border-[#245B45]">{{ old('text') }}</textarea>
            <button type="submit" id="chatSubmit" class="inline-flex min-h-12 shrink-0 items-center justify-center gap-2 rounded-lg bg-[#245B45] px-4 font-bold text-white hover:bg-[#1d4935] disabled:cursor-wait disabled:opacity-60 sm:px-5">
                <span class="hidden sm:inline">Kirim pesan</span>
                <span class="sm:hidden">Kirim</span>
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m5 12 14-7-4 14-3-6-7-1Zm7 1 7-8" /></svg>
            </button>
        </div>
        <p id="chatError" class="mt-2 hidden text-sm font-medium text-[#9a3412]" role="alert"></p>
    </form>
</div>
@push('scripts')
<script>
(() => {
    const messages = document.getElementById('chatMessages');
    const form = document.getElementById('chatForm');
    const input = document.getElementById('chatText');
    const submit = document.getElementById('chatSubmit');
    const error = document.getElementById('chatError');
    messages.scrollTop = messages.scrollHeight;

    form.addEventListener('submit', async event => {
        event.preventDefault();
        const text = input.value.trim();
        if (!text || submit.disabled) return;

        submit.disabled = true;
        submit.setAttribute('aria-busy', 'true');
        error.textContent = '';
        error.classList.add('hidden');
        const body = new FormData(form);
        body.set('text', text);

        try {
            const response = await fetch(form.action, {
                method: 'POST',
                headers: {'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest'},
                body,
            });
            if (!response.ok) {
                const result = await response.json().catch(() => ({}));
                throw new Error(result.message || Object.values(result.errors || {}).flat()[0] || 'Pesan belum terkirim. Coba lagi.');
            }

            input.value = '';
            document.getElementById('chatEmptyState')?.remove();
            const bubble = document.createElement('div');
            bubble.className = 'flex justify-end';
            const content = document.createElement('div');
            content.className = 'max-w-[88%] rounded-[14px] rounded-br-sm bg-[#245B45] px-4 py-3 text-white sm:max-w-[78%]';
            const paragraph = document.createElement('p');
            paragraph.className = 'whitespace-pre-wrap break-words';
            paragraph.textContent = text;
            const time = document.createElement('time');
            time.className = 'mt-1.5 block text-right text-xs text-white/80';
            time.textContent = new Intl.DateTimeFormat('id-ID', {hour: '2-digit', minute: '2-digit', day: '2-digit', month: '2-digit'}).format(new Date());
            content.append(paragraph, time);
            bubble.append(content);
            messages.append(bubble);
            messages.scrollTop = messages.scrollHeight;
            input.focus();
        } catch (exception) {
            error.textContent = exception.message;
            error.classList.remove('hidden');
        } finally {
            submit.disabled = false;
            submit.removeAttribute('aria-busy');
        }
    });
})();
</script>
@endpush
@endsection
