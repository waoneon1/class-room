<?php

namespace App\Services;

use App\Models\Materi;
use App\Models\Tugas;
use App\Models\User;
use App\Notifications\PembelajaranBaruNotification;
use Illuminate\Support\Facades\Notification;
use NotificationChannels\WebPush\WebPushChannel;

class NotifikasiPembelajaranService
{
    /**
     * Kirim notifikasi materi baru ke seluruh siswa di kelas target.
     *
     * @param  array<int, int|string>  $kelasIds
     */
    public function kirimUntukMateri(Materi $materi, array $kelasIds): void
    {
        $materi->loadMissing(['mataPelajaran', 'guru']);

        $this->kirim(
            jenis: 'materi',
            itemId: $materi->id,
            judul: $materi->judul,
            mataPelajaran: $materi->mataPelajaran?->nama_pelajaran ?? 'Mata Pelajaran',
            namaGuru: $materi->guru?->nama_lengkap ?? 'Guru',
            periodeId: $materi->periode_id,
            kelasIds: $kelasIds,
            url: route('siswa.materi.show', $materi->id),
        );
    }

    /**
     * Kirim notifikasi tugas baru ke seluruh siswa di kelas target.
     *
     * @param  array<int, int|string>  $kelasIds
     */
    public function kirimUntukTugas(Tugas $tugas, array $kelasIds): void
    {
        $tugas->loadMissing(['mataPelajaran', 'guru']);

        $this->kirim(
            jenis: 'tugas',
            itemId: $tugas->id,
            judul: $tugas->judul,
            mataPelajaran: $tugas->mataPelajaran?->nama_pelajaran ?? 'Mata Pelajaran',
            namaGuru: $tugas->guru?->nama_lengkap ?? 'Guru',
            periodeId: $tugas->periode_id,
            kelasIds: $kelasIds,
            url: route('siswa.tugas.show', $tugas->id),
            deadlineLabel: $tugas->deadline?->format('d M Y, H:i'),
        );
    }

    /**
     * @param  array<int, int|string>  $kelasIds
     */
    private function kirim(
        string $jenis,
        int $itemId,
        string $judul,
        string $mataPelajaran,
        string $namaGuru,
        ?int $periodeId,
        array $kelasIds,
        string $url,
        ?string $deadlineLabel = null,
    ): void {
        if (empty($kelasIds)) {
            return;
        }

        $siswaList = User::role('siswa')
            ->whereHas('rombel', function ($q) use ($kelasIds, $periodeId) {
                $q->whereIn('kelas_id', $kelasIds);
                if ($periodeId) {
                    $q->where('periode_id', $periodeId);
                }
            })
            ->with('pushSubscriptions')
            ->get();

        if ($siswaList->isEmpty()) {
            return;
        }

        // Simpan notifikasi in-app secara langsung agar lonceng notifikasi langsung terbarui.
        Notification::sendNow($siswaList, new PembelajaranBaruNotification(
            jenis: $jenis,
            itemId: $itemId,
            judul: $judul,
            mataPelajaran: $mataPelajaran,
            namaGuru: $namaGuru,
            url: $url,
            deadlineLabel: $deadlineLabel,
            channels: ['database'],
        ));

        if (! filled(config('webpush.vapid.public_key')) || ! filled(config('webpush.vapid.private_key'))) {
            return;
        }

        $siswaDenganPush = $siswaList->filter(fn (User $siswa) => $siswa->pushSubscriptions->isNotEmpty());

        if ($siswaDenganPush->isNotEmpty()) {
            Notification::send($siswaDenganPush, new PembelajaranBaruNotification(
                jenis: $jenis,
                itemId: $itemId,
                judul: $judul,
                mataPelajaran: $mataPelajaran,
                namaGuru: $namaGuru,
                url: $url,
                deadlineLabel: $deadlineLabel,
                channels: [WebPushChannel::class],
            ));
        }
    }

    /**
     * Tandai notifikasi item tertentu sebagai sudah dibaca saat siswa membuka detailnya langsung.
     */
    public function tandaiSudahDibaca(User $siswa, string $jenis, int $itemId): void
    {
        $siswa->unreadNotifications()
            ->where('type', PembelajaranBaruNotification::class)
            ->get()
            ->filter(fn ($notif) => ($notif->data['jenis'] ?? null) === $jenis
                && (int) ($notif->data['item_id'] ?? 0) === $itemId)
            ->each
            ->markAsRead();
    }
}
