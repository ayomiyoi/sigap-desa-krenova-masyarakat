<?php

namespace App\Http\Controllers\Kades;

use App\Http\Controllers\Controller;
use Illuminate\Http\Response;

class DashboardKadesController extends Controller
{
    public function index(): Response
    {
        return response('Panel Kepala Desa aktif.', 200);
    }
}
