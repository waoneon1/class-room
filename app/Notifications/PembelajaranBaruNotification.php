<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;
use NotificationChannels\WebPush\WebPushMessage;

class PembelajaranBaruNotification extends Notification implements ShouldQueue
{
    use Queueable;

    /**
     * Create a new notification instance.
     *
     * @param  array<int, string>  $channels
     */
    public function __construct(
        public string $jenis,
        public int $itemId,
        public string $judul,
        public string $mataPelajaran,
        public string $namaGuru,
        public string $url,
        public ?string $deadlineLabel = null,
        public array $channels = ['database'],
    ) {}

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return $this->channels;
    }

    /**
     * Get the array representation of the notification for database storage.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'jenis' => $this->jenis,
            'item_id' => $this->itemId,
            'judul' => $this->judul,
            'mata_pelajaran' => $this->mataPelajaran,
            'nama_guru' => $this->namaGuru,
            'deadline' => $this->deadlineLabel,
            'url' => $this->url,
            'pesan' => $this->buildBody(),
        ];
    }

    /**
     * Get the web push representation of the notification.
     */
    public function toWebPush(object $notifiable, object $notification): WebPushMessage
    {
        $prefix = $this->jenis === 'tugas' ? 'Tugas Baru' : 'Materi Baru';

        return (new WebPushMessage)
            ->title("{$prefix} — {$this->mataPelajaran}")
            ->body($this->buildBody())
            ->icon('/favicon.ico')
            ->badge('/favicon.ico')
            ->tag("{$this->jenis}-{$this->itemId}")
            ->renotify(false)
            ->data([
                'url' => $this->url,
                'jenis' => $this->jenis,
                'item_id' => $this->itemId,
            ])
            ->action('Buka', 'open_url');
    }

    private function buildBody(): string
    {
        $body = "{$this->judul} (oleh {$this->namaGuru})";

        if ($this->jenis === 'tugas' && $this->deadlineLabel) {
            $body .= " · Deadline: {$this->deadlineLabel}";
        }

        return $body;
    }
}
