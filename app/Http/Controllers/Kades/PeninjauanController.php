<?php

namespace App\Http\Controllers\Kades;

use App\Http\Controllers\Controller;
use App\Models\Laporan;
use Illuminate\Http\Response;

class PeninjauanController extends Controller
{
    public function index(): Response
    {
        return response('Peninjauan Ulang', 200);
    }

    public function proses(Laporan $laporan): Response
    {
        return response('Proses Peninjauan', 200);
    }
}
