<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function index(Request $request)
    {
        $notifications = $request->user()
            ->notifications()
            ->paginate(15);

        return view('halaman-dosen.notifikasi', compact('notifications'));
    }

    public function read(Request $request, string $id)
    {
        $notification = $request->user()->notifications()->find($id);

        if (! $notification) {
            return redirect()->route('dosen.notifications.index')
                ->with('info', 'Notifikasi tidak ditemukan atau sudah dihapus.');
        }

        $notification->markAsRead();

        if (($notification->data['jenis'] ?? null) === 'registrasi') {
            return redirect()->route('dosen.status');
        }

        $data = $notification->data;
        if (($data['jenis'] ?? null) === 'publikasi') {
            $record = \App\Models\Publication::forDosen($request->user())->whereKey($data['content_id'] ?? 0)->first();
            return $record && $record->status === 'Publish'
                ? redirect()->route('publications.show', $record)
                : redirect()->route('dosen.publikasi.index');
        }
        if (($data['jenis'] ?? null) === 'aktivitas') {
            $record = \App\Models\AktivitasDosen::milik($request->user())->whereKey($data['content_id'] ?? 0)->first();
            return $record ? redirect()->route('dosen.aktivitas.show', $record) : redirect()->route('dosen.aktivitas.index');
        }
        return redirect()->route('dosen.hki.index');
    }

    public function readAll(Request $request)
    {
        $request->user()->unreadNotifications()->update(['read_at' => now()]);

        return back()->with('success', 'Semua notifikasi sudah ditandai dibaca.');
    }
}
