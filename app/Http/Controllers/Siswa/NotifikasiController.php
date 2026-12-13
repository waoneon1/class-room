<?php

namespace App\Http\Controllers\Siswa;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NotifikasiController extends Controller
{
    public function index(Request $request): View
    {
        $notifikasiList = $request->user()
            ->notifications()
            ->latest()
            ->paginate(15);

        return view('siswa.notifikasi.index', compact('notifikasiList'));
    }

    public function baca(Request $request, string $id): RedirectResponse
    {
        $notifikasi = $request->user()
            ->notifications()
            ->where('id', $id)
            ->firstOrFail();

        if ($notifikasi->read_at === null) {
            $notifikasi->markAsRead();
        }

        return redirect($notifikasi->data['url'] ?? route('siswa.dashboard'));
    }

    public function bacaSemua(Request $request): RedirectResponse
    {
        $request->user()->unreadNotifications->markAsRead();

        return back()->with('success', 'Semua notifikasi ditandai sudah dibaca.');
    }
}
