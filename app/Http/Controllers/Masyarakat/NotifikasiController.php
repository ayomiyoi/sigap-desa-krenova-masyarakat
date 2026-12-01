<?php

namespace App\Http\Controllers\Masyarakat;

use App\Http\Controllers\Controller;
use App\Models\Notifikasi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class NotifikasiController extends Controller
{
    /**
     * FR-NOT-01 — Daftar notifikasi in-app warga diurutkan terbaru dengan filter belum dibaca.
     */
    public function index(Request $request): View
    {
        $filter = $request->query('filter') === 'unread' ? 'unread' : 'all';

        $notifikasi = Notifikasi::query()
            ->where('user_id', Auth::id())
            ->when($filter === 'unread', fn ($query) => $query->whereNull('read_at'))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        $unreadCount = Notifikasi::query()
            ->where('user_id', Auth::id())
            ->whereNull('read_at')
            ->count();

        return view('masyarakat.notifikasi.index', [
            'notifikasi' => $notifikasi,
            'filter' => $filter,
            'unreadCount' => $unreadCount,
        ]);
    }

    /**
     * FR-NOT-03 — Tandai notifikasi sebagai dibaca dan arahkan ke tautan detail terkait.
     */
    public function show(Notifikasi $notifikasi): RedirectResponse
    {
        abort_unless((int) $notifikasi->user_id === (int) Auth::id(), 403);

        if ($notifikasi->read_at === null) {
            $notifikasi->update(['read_at' => now()]);
        }

        if (filled($notifikasi->url) && (str_starts_with((string) $notifikasi->url, '/') || str_starts_with((string) $notifikasi->url, url('/')))) {
            return redirect((string) $notifikasi->url);
        }

        return redirect()
            ->route('masyarakat.notifikasi.index')
            ->with('success', 'Notifikasi ditandai sudah dibaca.');
    }

    /**
     * FR-NOT-04 — Tandai seluruh notifikasi milik warga sebagai sudah dibaca.
     */
    public function bacaSemua(): RedirectResponse
    {
        Notifikasi::query()
            ->where('user_id', Auth::id())
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        return back()->with('success', 'Semua notifikasi ditandai sudah dibaca.');
    }

    /**
     * FR-NOT-04 — Hapus satu notifikasi milik warga.
     */
    public function destroy(Notifikasi $notifikasi): RedirectResponse
    {
        abort_unless((int) $notifikasi->user_id === (int) Auth::id(), 403);

        $notifikasi->delete();

        return back()->with('success', 'Notifikasi berhasil dihapus.');
    }
}
