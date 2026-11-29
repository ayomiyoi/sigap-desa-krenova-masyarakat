<?php

namespace App\Http\Controllers\Kades;

use App\Http\Controllers\Controller;
use App\Models\Laporan;
use Illuminate\Http\Response;

class LaporanKadesController extends Controller
{
    public function index(): Response
    {
        return response('Laporan Kades', 200);
    }

    public function show(Laporan $laporan): Response
    {
        return response('Detail Laporan Kades', 200);
    }

    public function approve(Laporan $laporan): Response
    {
        return response('Approve', 200);
    }

    public function reject(Laporan $laporan): Response
    {
        return response('Reject', 200);
    }

    public function instruksi(Laporan $laporan): Response
    {
        return response('Instruksi', 200);
    }

    public function validasi(Laporan $laporan): Response
    {
        return response('Validasi', 200);
    }
}
