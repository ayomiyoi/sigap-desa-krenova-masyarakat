<?php

namespace App\Http\Controllers\Kades;

use App\Http\Controllers\Controller;
use App\Models\Surat;
use Illuminate\Http\Response;

class SuratKadesController extends Controller
{
    public function index(): Response
    {
        return response('Surat Kades', 200);
    }

    public function show(Surat $surat): Response
    {
        return response('Detail Surat Kades', 200);
    }

    public function preview(Surat $surat): Response
    {
        return response('Preview', 200);
    }

    public function download(Surat $surat): Response
    {
        return response('Download', 200);
    }

    public function approve(Surat $surat): Response
    {
        return response('Approve Surat', 200);
    }

    public function reject(Surat $surat): Response
    {
        return response('Reject Surat', 200);
    }

    public function terbitkan(Surat $surat): Response
    {
        return response('Terbitkan Surat', 200);
    }
}
