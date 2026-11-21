<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Announcement;
use Illuminate\View\View;

class AnnouncementController extends Controller
{
    public function __invoke(): View
    {
        return view('tenant.announcements', [
            'announcements' => Announcement::query()->visible()->paginate(15),
        ]);
    }
}
