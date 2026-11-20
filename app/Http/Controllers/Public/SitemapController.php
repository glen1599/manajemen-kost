<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Room;
use Illuminate\Http\Response;

class SitemapController extends Controller
{
    public function __invoke(): Response
    {
        $urls = collect([
            ['loc' => route('beranda'), 'lastmod' => Room::max('updated_at')],
            ['loc' => route('kamar.index'), 'lastmod' => Room::max('updated_at')],
            ['loc' => route('booking.create'), 'lastmod' => null],
        ])->merge(
            Room::query()->ordered()->get(['code', 'updated_at'])
                ->map(fn (Room $room) => ['loc' => route('kamar.show', $room), 'lastmod' => $room->updated_at]),
        );

        return response()
            ->view('public.sitemap', ['urls' => $urls])
            ->header('Content-Type', 'application/xml');
    }
}
