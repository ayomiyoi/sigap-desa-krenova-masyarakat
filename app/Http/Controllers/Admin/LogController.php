<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Spatie\Activitylog\Models\Activity;

class LogController extends Controller
{
    /**
     * Tampilkan daftar riwayat aktivitas sistem dengan filter pengguna, modul, event, dan tanggal.
     */
    public function index(Request $request): View
    {
        $logs = Activity::query()
            ->with(['causer', 'subject'])
            ->when($request->filled('user_id'), fn ($q) => $q->where('causer_type', User::class)->where('causer_id', $request->integer('user_id')))
            ->when($request->filled('log_name'), fn ($q) => $q->where('log_name', $request->string('log_name')->toString()))
            ->when($request->filled('event'), fn ($q) => $q->where('event', $request->string('event')->toString()))
            ->when($request->filled('tanggal_dari'), fn ($q) => $q->whereDate('created_at', '>=', $request->string('tanggal_dari')->toString()))
            ->when($request->filled('tanggal_sampai'), fn ($q) => $q->whereDate('created_at', '<=', $request->string('tanggal_sampai')->toString()))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        $users = User::query()->orderBy('name')->get(['id', 'name']);
        $modules = Activity::query()->distinct()->pluck('log_name')->filter()->sort()->values();

        return view('admin.log.index', [
            'logs' => $logs,
            'users' => $users,
            'modules' => $modules,
        ]);
    }

    /**
     * Tampilkan log khusus akses data pribadi kependudukan (NIK lengkap & Kartu Keluarga).
     */
    public function aksesPribadi(Request $request): View
    {
        $logs = Activity::query()
            ->with(['causer', 'subject'])
            ->whereIn('log_name', ['akses_nik', 'akses_kk'])
            ->when($request->filled('user_id'), fn ($q) => $q->where('causer_type', User::class)->where('causer_id', $request->integer('user_id')))
            ->when($request->filled('tanggal_dari'), fn ($q) => $q->whereDate('created_at', '>=', $request->string('tanggal_dari')->toString()))
            ->when($request->filled('tanggal_sampai'), fn ($q) => $q->whereDate('created_at', '<=', $request->string('tanggal_sampai')->toString()))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        $users = User::query()->orderBy('name')->get(['id', 'name']);

        return view('admin.log.akses-pribadi', [
            'logs' => $logs,
            'users' => $users,
        ]);
    }
}
