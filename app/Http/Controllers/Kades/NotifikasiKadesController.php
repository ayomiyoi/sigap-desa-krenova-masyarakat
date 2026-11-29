<?php

namespace App\Http\Controllers\Kades;

use App\Http\Controllers\Controller;
use App\Models\Notifikasi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

class NotifikasiKadesController extends Controller
{
    public function index(Request $request): View
    {
        $filter = $request->query('filter') === 'unread' ? 'unread' : 'all';

        $notifikasi = Notifikasi::query()
            ->where('user_id', Auth::id())
            ->when($filter === 'unread', fn ($q) => $q->whereNull('read_at'))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('kades.notifikasi.index', [
            'notifikasi' => $notifikasi,
            'filter' => $filter,
        ]);
    }

    public function markRead(Notifikasi $notifikasi): RedirectResponse
    {
        abort_unless($notifikasi->user_id === Auth::id(), 403);

        if ($notifikasi->read_at === null) {
            $notifikasi->update(['read_at' => now()]);
        }

        if (Auth::id()) {
            Cache::forget('kades_sidebar_counts_'.Auth::id());
        }

        return back()->with('success', 'Notifikasi ditandai sudah dibaca.');
    }

    public function markAllRead(): RedirectResponse
    {
        Notifikasi::query()
            ->where('user_id', Auth::id())
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        if (Auth::id()) {
            Cache::forget('kades_sidebar_counts_'.Auth::id());
        }

        return back()->with('success', 'Semua notifikasi ditandai sudah dibaca.');
    }
}
