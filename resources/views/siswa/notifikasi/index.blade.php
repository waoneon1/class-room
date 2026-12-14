@extends('siswa.layout_topbar')

@section('title', 'Semua Notifikasi')

@section('content')
<div class="max-w-3xl mx-auto">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-6">
        <div>
            <a href="{{ route('siswa.dashboard') }}" class="inline-flex items-center text-sm text-gray-500 hover:text-primary mb-2 transition-colors">
                <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"></path>
                </svg>
                Kembali ke Dashboard
            </a>
            <h1 class="text-xl font-bold text-gray-800">Notifikasi</h1>
            <p class="text-sm text-gray-500 mt-0.5">Pemberitahuan materi dan tugas baru untuk kelas kamu</p>
        </div>

        @if(auth()->user()->unreadNotifications()->exists())
            <form method="POST" action="{{ route('siswa.notifikasi.baca-semua') }}">
                @csrf
                <button type="submit" class="px-4 py-2 text-xs font-semibold bg-primary hover:bg-primary-dark text-white rounded-xl transition-colors">
                    Tandai Semua Sudah Dibaca
                </button>
            </form>
        @endif
    </div>

    <div class="bg-white rounded-2xl shadow-sm divide-y divide-gray-100 overflow-hidden">
        @forelse($notifikasiList as $notif)
            @php
                $data = $notif->data;
                $isUnread = is_null($notif->read_at);
                $jenis = $data['jenis'] ?? 'materi';
            @endphp
            <a href="{{ route('siswa.notifikasi.baca', $notif->id) }}"
               class="block p-5 hover:bg-gray-50 transition-colors {{ $isUnread ? 'bg-primary-light/30' : '' }}">
                <div class="flex items-start justify-between gap-3">
                    <div class="space-y-1">
                        <div class="flex items-center gap-2 flex-wrap">
                            @if($jenis === 'tugas')
                                <span class="bg-blue-100 text-blue-700 text-xs font-semibold px-2.5 py-0.5 rounded-full">Tugas Baru</span>
                            @else
                                <span class="bg-green-100 text-green-700 text-xs font-semibold px-2.5 py-0.5 rounded-full">Materi Baru</span>
                            @endif
                            <span class="bg-primary-light text-primary text-xs font-medium px-2.5 py-0.5 rounded-full">{{ $data['mata_pelajaran'] ?? '-' }}</span>
                            <span class="text-xs text-gray-400">{{ $notif->created_at->diffForHumans() }}</span>
                        </div>
                        <h2 class="text-base font-bold text-gray-800">{{ $data['judul'] ?? 'Pembaruan' }}</h2>
                        <p class="text-sm text-gray-600">{{ $data['pesan'] ?? '' }}</p>
                    </div>
                    @if($isUnread)
                        <span class="shrink-0 text-[11px] font-semibold bg-primary text-white px-2.5 py-1 rounded-full">Baru</span>
                    @endif
                </div>
            </a>
        @empty
            <div class="p-10 text-center text-sm text-gray-400">
                Belum ada notifikasi materi atau tugas baru.
            </div>
        @endforelse
    </div>

    @if($notifikasiList->hasPages())
        <div class="mt-5">
            {{ $notifikasiList->links() }}
        </div>
    @endif
</div>
@endsection
