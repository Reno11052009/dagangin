@extends('app')

@section('title', 'Notifikasi')

@section('main-content')
<div class="mx-auto max-w-3xl">
    <div class="mb-6 flex flex-wrap items-end justify-between gap-3">
        <div><p class="text-sm font-semibold text-[#526359]">Akun</p><h1 class="mt-1 text-3xl font-extrabold">Notifikasi</h1><p class="mt-2 text-sm text-[#526359]">Pembaruan terkait pesanan dan aktivitas akun.</p></div>
        @if(auth()->user()->unreadNotifications()->exists())
            <form action="{{ route('notifications.read-all') }}" method="POST">@csrf @method('PUT')<button class="min-h-11 rounded-lg border border-[#d5d4ca] bg-[#FFFCF5] px-4 font-semibold text-[#243128] hover:bg-[#f2f0e9]">Tandai semua dibaca</button></form>
        @endif
    </div>
    @if(session('success'))<p class="mb-4 rounded-lg bg-green-50 p-3 text-sm font-semibold text-green-800">{{ session('success') }}</p>@endif
    <div class="divide-y divide-[#e4e4db] overflow-hidden rounded-[14px] border border-[#e4e4db] bg-[#FFFCF5]">
        @forelse($notifications as $notification)
            <article class="flex flex-wrap items-start gap-4 p-4 {{ $notification->read_at ? '' : 'bg-[#eef5f0]' }}">
                <div class="min-w-0 flex-1"><p class="font-bold text-[#243128]">{{ $notification->data['title'] ?? 'Notifikasi' }}</p><p class="mt-1 text-sm text-[#3d4940]">{{ $notification->data['message'] ?? '' }}</p><time class="mt-2 block text-xs text-[#526359]">{{ $notification->created_at->format('d M Y H:i') }}</time></div>
                @if(!$notification->read_at)<form action="{{ route('notifications.read', $notification->id) }}" method="POST">@csrf @method('PUT')<button class="min-h-11 rounded-lg px-2 text-sm font-semibold text-[#245B45] hover:bg-[#dcebe1]">Tandai dibaca</button></form>@endif
            </article>
        @empty
            <div class="px-6 py-10 text-center"><p class="font-semibold text-[#243128]">Belum ada notifikasi</p><p class="mt-1 text-sm text-[#526359]">Pembaruan akun dan pesanan akan tampil di sini.</p></div>
        @endforelse
    </div>
    <div class="mt-5">{{ $notifications->links() }}</div>
</div>
@endsection
