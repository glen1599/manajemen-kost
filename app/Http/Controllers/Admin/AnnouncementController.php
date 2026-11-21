<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AnnouncementRequest;
use App\Models\Announcement;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class AnnouncementController extends Controller
{
    public function index(): View
    {
        return view('admin.announcements.index', [
            'announcements' => Announcement::query()
                ->orderByRaw('published_at is null desc')
                ->orderByDesc('is_pinned')
                ->orderByDesc('published_at')
                ->paginate(20),
        ]);
    }

    public function create(): View
    {
        return view('admin.announcements.create', ['announcement' => new Announcement(['published_at' => now()])]);
    }

    public function store(AnnouncementRequest $request): RedirectResponse
    {
        $announcement = new Announcement($this->attributes($request));
        $announcement->author()->associate($request->user());
        $announcement->save();

        return redirect()->route('admin.pengumuman.index')->with('status', $announcement->isPublished()
            ? 'Pengumuman diterbitkan dan langsung terlihat di portal penyewa.'
            : 'Pengumuman disimpan sebagai draf.');
    }

    public function edit(Announcement $announcement): View
    {
        return view('admin.announcements.edit', ['announcement' => $announcement]);
    }

    public function update(AnnouncementRequest $request, Announcement $announcement): RedirectResponse
    {
        $announcement->update($this->attributes($request, $announcement));

        return redirect()->route('admin.pengumuman.index')->with('status', 'Pengumuman sudah diperbarui.');
    }

    public function destroy(Announcement $announcement): RedirectResponse
    {
        $announcement->delete();

        return redirect()->route('admin.pengumuman.index')->with('status', 'Pengumuman dihapus.');
    }

    /**
     * Saat diterbitkan ulang, tanggal terbit lama dipertahankan.
     *
     * @return array{title: string, body: string, is_pinned: bool, published_at: mixed}
     */
    private function attributes(AnnouncementRequest $request, ?Announcement $existing = null): array
    {
        return [
            'title' => $request->validated('title'),
            'body' => $request->validated('body'),
            'is_pinned' => $request->boolean('is_pinned'),
            'published_at' => $request->boolean('publish') ? ($existing?->published_at ?? now()) : null,
        ];
    }
}
