<div id="pushPermissionBanner" class="hidden bg-white border border-primary/20 rounded-2xl shadow-sm p-4 mb-5 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
    <div class="flex items-start gap-3">
        <div class="w-9 h-9 rounded-xl bg-primary-light text-primary flex items-center justify-center shrink-0">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                    d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
            </svg>
        </div>
        <div>
            <p class="text-sm font-bold text-gray-800">Aktifkan Notifikasi Materi & Tugas Baru</p>
            <p class="text-xs text-gray-500 mt-0.5">Dapatkan pemberitahuan otomatis di perangkat ini saat guru mengunggah materi atau tugas baru, meski browser sedang ditutup.</p>
        </div>
    </div>
    <div class="flex items-center gap-2 shrink-0">
        <button type="button" id="pushDismissBtn" class="px-3 py-2 text-xs font-medium text-gray-500 hover:text-gray-700 rounded-xl hover:bg-gray-100 transition-colors">
            Nanti Saja
        </button>
        <button type="button" id="pushEnableBannerBtn" class="px-4 py-2 text-xs font-semibold bg-primary hover:bg-primary-dark text-white rounded-xl transition-colors">
            Aktifkan Sekarang
        </button>
    </div>
</div>
