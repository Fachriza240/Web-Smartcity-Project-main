<?php

namespace App\Http\Controllers;

use App\Models\Hki;
use App\Models\Publication;
use App\Models\TrustedDevice;
use App\Rules\PersonName;
use App\Rules\SafeText;
use App\Services\PublicFileService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ProfileController extends Controller
{
    public function show()
    {
        $user = Auth::user();

        $publications = Publication::published()
            ->forDosen($user)
            ->orderByDesc('tahun')
            ->limit(6)
            ->get();

        $hkis = Hki::published()
            ->forDosen($user)
            ->orderByDesc('tgl_terbit')
            ->limit(6)
            ->get();

        return view('halaman-dosen.profil-dosen', compact('user', 'publications', 'hkis'));
    }

    public function update(Request $request)
    {
        $user = Auth::user();

        $originalEmail = $request->input('email');

        if (is_string($originalEmail)) {
            $request->merge(['email' => mb_strtolower(trim($originalEmail))]);
        }

        $emailBerubah = $request->input('email') !== mb_strtolower((string) $user->email);

        try {
            $data = $request->validate([
                ...\App\Support\DosenProfile::rules(),
                'fullname' => ['required', 'string', 'min:3', 'max:100', new PersonName],
                'email' => ['required', 'string', 'email:rfc', 'min:6', 'max:254', Rule::unique('users', 'email')->ignore($user->id)],
                'nip' => ['nullable', 'regex:/^[0-9]+$/', 'digits_between:4,30', Rule::unique('users', 'nip')->ignore($user->id)],
                'prodi' => ['nullable', 'string', 'min:2', 'max:100', new SafeText],
                'fakultas' => ['nullable', 'string', 'min:2', 'max:100', new SafeText],
                'bio' => ['nullable', 'string', 'max:2000', new SafeText],
                'bidang_penelitian' => ['nullable', 'string', 'max:500', new SafeText],
                'foto' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
                'password_konfirmasi' => $emailBerubah ? ['required', 'string', 'current_password'] : ['nullable'],
            ], [
                'password_konfirmasi.required' => 'Masukkan password saat ini untuk mengubah email.',
                'password_konfirmasi.current_password' => 'Password saat ini tidak sesuai.',
            ]);
        } catch (ValidationException $e) {
            $request->merge(['email' => $originalEmail]);

            throw $e;
        }

        $data['fullname'] = preg_replace('/\s+/u', ' ', trim($data['fullname']));
        unset($data['foto'], $data['password_konfirmasi']);

        app(PublicFileService::class)->save($user, $data, [
            'foto' => [$request->file('foto'), 'foto-users'],
        ]);

        return redirect()->route('profil.dosen')->with('success', 'Profil berhasil diperbarui.');
    }

    public function updatePassword(Request $request)
    {
        $user = Auth::user();

        $data = $request->validateWithBag('dosenPassword', [
            'current_password' => ['required', 'string', 'current_password'],
            'password' => ['required', 'string', 'min:8', 'max:64', 'confirmed', 'different:current_password'],
        ], [
            'current_password.current_password' => 'Password saat ini tidak sesuai.',
            'password.different' => 'Password baru harus berbeda dari password saat ini.',
            'password.confirmed' => 'Konfirmasi password baru tidak cocok.',
        ], [
            'current_password' => 'Password saat ini',
            'password' => 'Password baru',
        ]);

        $user->forceFill([
            'password' => $data['password'],
            'remember_token' => Str::random(60),
        ])->save();

        TrustedDevice::forgetFor($user);

        $request->session()->regenerate();

        return redirect()->route('profil.dosen')->with('success', 'Password berhasil diperbarui.');
    }
}