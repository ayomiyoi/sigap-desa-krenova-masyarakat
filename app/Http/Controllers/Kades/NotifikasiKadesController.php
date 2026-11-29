<?php

namespace App\Http\Controllers\Kades;

use App\Http\Controllers\Controller;
use App\Models\Notifikasi;
use Illuminate\Http\Response;

class NotifikasiKadesController extends Controller
{
    public function index(): Response
    {
        return response('Notifikasi Kades', 200);
    }

    public function markRead(Notifikasi $notifikasi): Response
    {
        return response('Read', 200);
    }

    public function markAllRead(): Response
    {
        return response('Read All', 200);
    }
}
