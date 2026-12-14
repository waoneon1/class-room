<div class="relative" id="notifWrapper">
    <button
        type="button"
        id="notifBellBtn"
        aria-label="Notifikasi"
        aria-expanded="false"
        class="relative p-2 rounded-full text-white hover:bg-white/15 transition-colors focus:outline-none focus:ring-2 focus:ring-white/40"
    >
        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
        </svg>
        @if($unreadNotifikasiCount > 0)
            <span class="absolute -top-0.5 -right-0.5 min-w-[18px] h-[18px] px-1 bg-red-500 text-white text-[10px] font-bold rounded-full flex items-center justify-center leading-none shadow-sm">
                {{ $unreadNotifikasiCount > 9 ? '9+' : $unreadNotifikasiCount }}
            </span>
        @endif
    </button>

    <div
        id="notifDropdown"
        class="hidden absolute right-0 top-full mt-2 w-80 sm:w-96 bg-white rounded-2xl shadow-xl border border-gray-100 z-50 overflow-hidden"
    >
        <div class="px-4 py-3 border-b border-gray-100 flex items-center justify-between gap-2">
            <div>
                <h3 class="text-sm font-bold text-gray-800">Notifikasi</h3>
                @if($unreadNotifikasiCount > 0)
                    <p class="text-[11px] text-gray-500">{{ $unreadNotifikasiCount }} belum dibaca</p>
                @endif
            </div>
            @if($unreadNotifikasiCount > 0)
                <form method="POST" action="{{ route('siswa.notifikasi.baca-semua') }}">
                    @csrf
                    <button type="submit" class="text-xs font-semibold text-primary hover:text-primary-dark transition-colors">
                        Tandai dibaca semua
                    </button>
                </form>
            @endif
        </div>

        {{-- Web Push toggle bar --}}
        <div class="px-4 py-2.5 bg-gray-50 border-b border-gray-100 flex items-center justify-between gap-2">
            <div class="min-w-0">
                <p class="text-xs font-semibold text-gray-700">Notifikasi Perangkat</p>
                <p id="pushStatusText" class="text-[11px] text-gray-500 truncate">Memeriksa dukungan browser...</p>
            </div>
            <button
                type="button"
                id="pushToggleBtn"
                class="hidden shrink-0 text-xs font-semibold px-3 py-1.5 rounded-lg transition-colors"
            ></button>
        </div>

        {{-- Daftar Notifikasi --}}
        <div class="max-h-80 overflow-y-auto divide-y divide-gray-100">
            @forelse($recentNotifikasi as $notif)
                @php
                    $data = $notif->data;
                    $isUnread = is_null($notif->read_at);
                    $jenis = $data['jenis'] ?? 'materi';
                @endphp
                <a href="{{ route('siswa.notifikasi.baca', $notif->id) }}"
                   class="block px-4 py-3 hover:bg-gray-50 transition-colors {{ $isUnread ? 'bg-primary-light/35' : '' }}">
                    <div class="flex items-start justify-between gap-2">
                        <div class="flex items-center gap-1.5 flex-wrap">
                            @if($jenis === 'tugas')
                                <span class="bg-blue-100 text-blue-700 text-[10px] font-semibold px-2 py-0.5 rounded-full">Tugas</span>
                            @else
                                <span class="bg-green-100 text-green-700 text-[10px] font-semibold px-2 py-0.5 rounded-full">Materi</span>
                            @endif
                            <span class="text-[11px] font-medium text-primary">{{ $data['mata_pelajaran'] ?? '' }}</span>
                        </div>
                        @if($isUnread)
                            <span class="w-2 h-2 rounded-full bg-primary shrink-0 mt-1.5"></span>
                        @endif
                    </div>
                    <p class="text-sm font-semibold text-gray-800 mt-1 leading-snug">{{ $data['judul'] ?? 'Pembaruan Kelas' }}</p>
                    <p class="text-xs text-gray-500 mt-0.5">{{ $data['pesan'] ?? '' }}</p>
                    <p class="text-[11px] text-gray-400 mt-1">{{ $notif->created_at->diffForHumans() }}</p>
                </a>
            @empty
                <div class="px-4 py-8 text-center text-xs text-gray-400">
                    Belum ada notifikasi materi atau tugas baru.
                </div>
            @endforelse
        </div>

        <a href="{{ route('siswa.notifikasi.index') }}"
           class="block text-center py-2.5 text-xs font-semibold text-primary hover:bg-primary-light/40 border-t border-gray-100 transition-colors">
            Lihat semua notifikasi →
        </a>
    </div>
</div>
