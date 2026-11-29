<?php

namespace App\Http\Controllers\Publik;

use App\Http\Controllers\Controller;
use App\Models\FasilitasDesa;
use App\Models\PotensiDesa;
use App\Models\Wilayah;
use Illuminate\View\View;

class PetaDesaController extends Controller
{
    public function index(): View
    {
        $rt = Wilayah::rt()->with('parent')->orderBy('nama')->get();
        $fasilitas = FasilitasDesa::query()
            ->whereNotNull('latitude')
            ->whereNotNull('longitude')
            ->get();
        $potensi = PotensiDesa::query()
            ->aktif()
            ->whereNotNull('latitude')
            ->whereNotNull('longitude')
            ->get();

        return view('publik.peta', [
            'rt' => $rt,
            'desa' => Wilayah::where('tipe', 'desa')->first(),
            'fasilitas' => $fasilitas,
            'potensi' => $potensi,
        ]);
    }
}
