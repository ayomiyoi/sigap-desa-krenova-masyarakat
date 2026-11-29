<?php

namespace App\Http\Controllers\Kades;

use App\Http\Controllers\Controller;
use Illuminate\Http\Response;

class ProfilKadesController extends Controller
{
    public function edit(): Response
    {
        return response('Profil Kades', 200);
    }

    public function update(): Response
    {
        return response('Update Profil Kades', 200);
    }
}
