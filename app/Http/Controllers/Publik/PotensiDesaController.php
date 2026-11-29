<?php

namespace App\Http\Controllers\Publik;

use App\Http\Controllers\Controller;
use App\Models\FasilitasDesa;
use App\Models\PotensiDesa;
use Illuminate\View\View;

class PotensiDesaController extends Controller
{
    public function index(): View
    {
        $wisata = PotensiDesa::query()->aktif()->whereIn('tipe', ['wisata', 'budaya'])->orderBy('nama')->get();
        $umkm = PotensiDesa::query()->aktif()->whereIn('tipe', ['umkm', 'pertanian'])->orderBy('nama')->get();
        $fasilitas = FasilitasDesa::query()->orderBy('nama')->get();

        return view('publik.potensi', [
            'wisata' => $wisata,
            'umkm' => $umkm,
            'fasilitas' => $fasilitas,
        ]);
    }
}
