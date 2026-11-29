<?php

namespace App\Http\Controllers\Kades;

use App\Http\Controllers\Controller;
use Illuminate\Http\Response;

class InformasiKadesController extends Controller
{
    public function index(): Response
    {
        return response('Informasi Desa', 200);
    }
}
