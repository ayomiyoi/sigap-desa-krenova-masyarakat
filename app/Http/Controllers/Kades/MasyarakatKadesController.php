<?php

namespace App\Http\Controllers\Kades;

use App\Http\Controllers\Controller;
use App\Models\Warga;
use Illuminate\Http\Response;

class MasyarakatKadesController extends Controller
{
    public function index(): Response
    {
        return response('Masyarakat Kades', 200);
    }

    public function show(Warga $warga): Response
    {
        return response('Detail Masyarakat Kades', 200);
    }
}
