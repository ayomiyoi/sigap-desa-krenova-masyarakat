<?php

namespace App\Http\Controllers\Kades;

use App\Http\Controllers\Controller;
use Illuminate\Http\Response;

class StatistikKadesController extends Controller
{
    public function index(): Response
    {
        return response('Statistik Desa', 200);
    }

    public function exportCsv(): Response
    {
        return response('Export Statistik', 200);
    }
}
