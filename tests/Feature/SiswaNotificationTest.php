<?php

namespace Tests\Feature;

use App\Models\JadwalMengajar;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\Materi;
use App\Models\Periode;
use App\Models\Tugas;
use App\Models\User;
use App\Notifications\PembelajaranBaruNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\SendQueuedNotifications;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use NotificationChannels\WebPush\WebPushChannel;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class SiswaNotificationTest extends TestCase
{
    use RefreshDatabase;

    protected Periode $periode;
    protected Kelas $kelasA;
    protected Kelas $kelasB;
    protected MataPelajaran $mapel;
    protected User $guru;
    protected User $siswaA;
    protected User $siswaB;

    protected function setUp(): void
    {
        parent::setUp();

        Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'guru', 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'siswa', 'guard_name' => 'web']);

        $this->periode = Periode::create([
            'nama_periode' => 'Ganjil 2026/2027',
            'is_active' => true,
        ]);

        $this->kelasA = Kelas::create(['nama_kelas' => '1A']);
        $this->kelasB = Kelas::create(['nama_kelas' => '1B']);
        $this->mapel = MataPelajaran::create(['nama_pelajaran' => 'Matematika']);

        $this->guru = User::create([
            'nama_lengkap' => 'Bu Sari',
            'username' => 'gurusari',
            'email' => 'sari@sekolah.com',
            'password' => bcrypt('password'),
            'role' => 'guru',
            'tipe_guru' => 'mapel',
        ]);
        $this->guru->assignRole('guru');
        $this->guru->mengajarKelas()->sync([$this->kelasA->id, $this->kelasB->id]);

        JadwalMengajar::create([
            'user_id' => $this->guru->id,
            'kelas_id' => $this->kelasA->id,
            'mata_pelajaran_id' => $this->mapel->id,
            'periode_id' => $this->periode->id,
        ]);

        JadwalMengajar::create([
            'user_id' => $this->guru->id,
            'kelas_id' => $this->kelasB->id,
            'mata_pelajaran_id' => $this->mapel->id,
            'periode_id' => $this->periode->id,
        ]);

        $this->siswaA = User::create([
            'nama_lengkap' => 'Andi Pratama',
            'username' => 'andi',
            'email' => 'andi@sekolah.com',
            'password' => bcrypt('password'),
            'role' => 'siswa',
        ]);
        $this->siswaA->assignRole('siswa');
        $this->siswaA->rombel()->attach($this->kelasA->id, ['periode_id' => $this->periode->id]);

        $this->siswaB = User::create([
            'nama_lengkap' => 'Budi Santoso',
            'username' => 'budi',
            'email' => 'budi@sekolah.com',
            'password' => bcrypt('password'),
            'role' => 'siswa',
        ]);
        $this->siswaB->assignRole('siswa');
        $this->siswaB->rombel()->attach($this->kelasB->id, ['periode_id' => $this->periode->id]);
    }

    public function test_siswa_can_store_and_delete_push_subscription(): void
    {
        $endpoint = 'https://fcm.googleapis.com/fcm/send/example-endpoint-123';

        $response = $this->actingAs($this->siswaA)->postJson(route('siswa.push-subscriptions.store'), [
            'endpoint' => $endpoint,
            'keys' => [
                'p256dh' => 'BIPUL1234567890',
                'auth' => 'auth-token-123',
            ],
            'contentEncoding' => 'aes128gcm',
        ]);

        $response->assertOk()->assertJson(['status' => 'subscribed']);
        $this->assertDatabaseHas('push_subscriptions', [
            'subscribable_id' => $this->siswaA->id,
            'subscribable_type' => User::class,
            'endpoint' => $endpoint,
        ]);

        $deleteResponse = $this->actingAs($this->siswaA)->deleteJson(route('siswa.push-subscriptions.destroy'), [
            'endpoint' => $endpoint,
        ]);

        $deleteResponse->assertOk()->assertJson(['status' => 'unsubscribed']);
        $this->assertDatabaseMissing('push_subscriptions', [
            'endpoint' => $endpoint,
        ]);
    }

    public function test_non_siswa_cannot_manage_siswa_push_subscriptions(): void
    {
        $this->actingAs($this->guru)->postJson(route('siswa.push-subscriptions.store'), [
            'endpoint' => 'https://fcm.googleapis.com/fcm/send/guru-endpoint',
        ])->assertForbidden();
    }

    public function test_guru_creating_materi_notifies_only_students_in_target_classes(): void
    {
        config([
            'webpush.vapid.public_key' => 'test-public-key',
            'webpush.vapid.private_key' => 'test-private-key',
        ]);

        $this->siswaA->updatePushSubscription(
            'https://fcm.googleapis.com/fcm/send/siswa-a-endpoint',
            'key-a',
            'token-a',
            'aes128gcm'
        );

        Notification::fake();

        $response = $this->actingAs($this->guru)->post(route('guru.materi.store'), [
            'mata_pelajaran_id' => $this->mapel->id,
            'judul' => 'Pecahan Sederhana',
            'deskripsi' => 'Pelajari modul pecahan halaman 10',
            'kelas_id' => [$this->kelasA->id],
        ]);

        $response->assertRedirect(route('guru.materi.index'));

        Notification::assertSentTo(
            $this->siswaA,
            PembelajaranBaruNotification::class,
            function (PembelajaranBaruNotification $notification, array $channels) {
                $data = $notification->toArray($this->siswaA);
                return in_array('database', $channels, true)
                    && $data['jenis'] === 'materi'
                    && $data['judul'] === 'Pecahan Sederhana'
                    && $data['mata_pelajaran'] === 'Matematika';
            }
        );

        Notification::assertSentTo(
            $this->siswaA,
            PembelajaranBaruNotification::class,
            fn (PembelajaranBaruNotification $n, array $channels) => in_array(WebPushChannel::class, $channels, true)
        );

        Notification::assertNotSentTo($this->siswaB, PembelajaranBaruNotification::class);
    }

    public function test_guru_creating_tugas_persists_database_notification_immediately_and_queues_webpush(): void
    {
        config([
            'webpush.vapid.public_key' => 'test-public-key',
            'webpush.vapid.private_key' => 'test-private-key',
        ]);

        $this->siswaA->updatePushSubscription(
            'https://fcm.googleapis.com/fcm/send/siswa-a-tugas',
            'key-a',
            'token-a',
            'aes128gcm'
        );

        Queue::fake();

        $response = $this->actingAs($this->guru)->post(route('guru.tugas.store'), [
            'mata_pelajaran_id' => $this->mapel->id,
            'judul' => 'Latihan Perkalian',
            'deskripsi' => 'Kerjakan soal nomor 1-5',
            'deadline' => '2026-12-20 14:00:00',
            'kelas_id' => [$this->kelasA->id],
        ]);

        $response->assertRedirect(route('guru.tugas.index'));

        // Database notification is persisted synchronously for siswaA, not siswaB
        $this->assertEquals(1, $this->siswaA->unreadNotifications()->count());
        $this->assertEquals(0, $this->siswaB->unreadNotifications()->count());

        $notif = $this->siswaA->unreadNotifications()->first();
        $this->assertEquals('tugas', $notif->data['jenis']);
        $this->assertEquals('Latihan Perkalian', $notif->data['judul']);
        $this->assertStringContainsString('/siswa/tugas/', $notif->data['url']);

        // WebPush channel notification is queued for siswaA
        Queue::assertPushed(SendQueuedNotifications::class, function (SendQueuedNotifications $job) {
            return $job->notification instanceof PembelajaranBaruNotification
                && $job->channels === [WebPushChannel::class]
                && $job->notifiables->contains($this->siswaA);
        });
    }

    public function test_siswa_can_read_and_mark_all_notifications_as_read(): void
    {
        $materi = Materi::create([
            'guru_id' => $this->guru->id,
            'mata_pelajaran_id' => $this->mapel->id,
            'judul' => 'Bangun Datar',
            'periode_id' => $this->periode->id,
        ]);
        $materi->kelas()->attach($this->kelasA->id);

        $this->siswaA->notifyNow(new PembelajaranBaruNotification(
            jenis: 'materi',
            itemId: $materi->id,
            judul: $materi->judul,
            mataPelajaran: 'Matematika',
            namaGuru: 'Bu Sari',
            url: route('siswa.materi.show', $materi->id),
            channels: ['database'],
        ));

        $notif = $this->siswaA->unreadNotifications()->first();
        $this->assertNotNull($notif);

        // Siswa B cannot read Siswa A's notification
        $this->actingAs($this->siswaB)
            ->get(route('siswa.notifikasi.baca', $notif->id))
            ->assertNotFound();

        // Siswa A clicks notification -> marks read and redirects to materi detail
        $this->actingAs($this->siswaA)
            ->get(route('siswa.notifikasi.baca', $notif->id))
            ->assertRedirect(route('siswa.materi.show', $materi->id));

        $this->assertEquals(0, $this->siswaA->fresh()->unreadNotifications()->count());

        // Mark all as read endpoint
        $this->siswaA->notifyNow(new PembelajaranBaruNotification(
            jenis: 'materi',
            itemId: $materi->id,
            judul: 'Materi Kedua',
            mataPelajaran: 'Matematika',
            namaGuru: 'Bu Sari',
            url: route('siswa.materi.show', $materi->id),
            channels: ['database'],
        ));
        $this->assertEquals(1, $this->siswaA->fresh()->unreadNotifications()->count());

        $this->actingAs($this->siswaA)
            ->post(route('siswa.notifikasi.baca-semua'))
            ->assertRedirect();

        $this->assertEquals(0, $this->siswaA->fresh()->unreadNotifications()->count());
    }

    public function test_login_redirects_siswa_to_intended_notification_url(): void
    {
        $tugas = Tugas::create([
            'guru_id' => $this->guru->id,
            'mata_pelajaran_id' => $this->mapel->id,
            'judul' => 'Tugas Deep Link',
            'periode_id' => $this->periode->id,
        ]);
        $tugas->kelas()->attach($this->kelasA->id);

        $targetUrl = route('siswa.tugas.show', $tugas->id);

        // Unauthenticated visit stores intended URL
        $this->get($targetUrl)->assertRedirect('/login');

        // Login as siswa redirects to intended tugas URL
        $this->post('/login', [
            'login' => 'andi',
            'password' => 'password',
        ])->assertRedirect($targetUrl);

        $this->post('/logout');

        // If another role logs in while intended URL was /siswa/..., do not redirect to /siswa/...
        $this->get($targetUrl)->assertRedirect('/login');
        $this->post('/login', [
            'login' => 'gurusari',
            'password' => 'password',
        ])->assertRedirect('/guru/dashboard');
    }

    public function test_siswa_dashboard_and_notifikasi_pages_render_bell_and_opening_item_marks_read(): void
    {
        $this->withoutVite();

        $tugas = Tugas::create([
            'guru_id' => $this->guru->id,
            'mata_pelajaran_id' => $this->mapel->id,
            'judul' => 'PR Geometri',
            'deadline' => '2026-12-25 09:00:00',
            'periode_id' => $this->periode->id,
        ]);
        $tugas->kelas()->attach($this->kelasA->id);

        $notification = new PembelajaranBaruNotification(
            jenis: 'tugas',
            itemId: $tugas->id,
            judul: $tugas->judul,
            mataPelajaran: 'Matematika',
            namaGuru: 'Bu Sari',
            url: route('siswa.tugas.show', $tugas->id),
            deadlineLabel: '25 Dec 2026, 09:00',
            channels: ['database'],
        );

        $webPushArray = $notification->toWebPush($this->siswaA, $notification)->toArray();
        $this->assertSame('Tugas Baru — Matematika', $webPushArray['title']);
        $this->assertStringContainsString('PR Geometri', $webPushArray['body']);
        $this->assertStringContainsString('Deadline: 25 Dec 2026, 09:00', $webPushArray['body']);
        $this->assertSame(route('siswa.tugas.show', $tugas->id), $webPushArray['data']['url']);

        $this->siswaA->notifyNow($notification);

        $this->actingAs($this->siswaA)
            ->get(route('siswa.dashboard'))
            ->assertOk()
            ->assertSee('notifBellBtn')
            ->assertSee('PR Geometri');

        $this->actingAs($this->siswaA)
            ->get(route('siswa.notifikasi.index'))
            ->assertOk()
            ->assertSee('PR Geometri')
            ->assertSee('Tandai Semua Sudah Dibaca');

        // Direct visit to tugas show marks matching notification as read
        $this->actingAs($this->siswaA)
            ->get(route('siswa.tugas.show', $tugas->id))
            ->assertOk();

        $this->assertEquals(0, $this->siswaA->fresh()->unreadNotifications()->count());
    }
}
