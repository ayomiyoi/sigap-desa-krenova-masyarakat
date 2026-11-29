<?php

namespace App\Http\Controllers\Kades;

use App\Http\Controllers\Controller;
use App\Models\Berita;
use Illuminate\Http\Request;
use Illuminate\View\View;

class InformasiKadesController extends Controller
{
    public function index(Request $request): View
    {
        $tipe = $request->filled('tipe') ? $request->string('tipe')->toString() : '';

        $berita = Berita::query()
            ->published()
            ->when(in_array($tipe, ['berita', 'pengumuman', 'agenda'], true), fn ($q) => $q->where('tipe', $tipe))
            ->latest('published_at')
            ->paginate(12)
            ->withQueryString();

        return view('kades.informasi.index', [
            'berita' => $berita,
            'tipe' => $tipe,
        ]);
    }
}
