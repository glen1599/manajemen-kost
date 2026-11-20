<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Services\WhatsAppLinkBuilder;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __invoke(WhatsAppLinkBuilder $whatsApp): View
    {
        return view('public.home', [
            'whatsAppUrl' => $whatsApp->toOwner('Halo, saya ingin bertanya tentang kamar kost yang tersedia.'),
        ]);
    }
}
