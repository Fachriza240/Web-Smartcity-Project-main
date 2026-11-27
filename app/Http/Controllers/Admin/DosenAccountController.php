<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Rules\PersonName;
use App\Rules\SafeText;
use App\Services\DosenAccountService;
use App\Services\PublicFileService;
use App\Support\DosenProfile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class DosenAccountController extends Controller
{
    public function index(Request $request)
    {
        $this->authorizeAdmin();
        $search = Str::limit(trim((string) $request->query('q', '')), 100, '');
        $dosens = User::where('role', 'dosen')
            ->when($search !== '', fn ($query) => $query->where(fn ($q) => $q->where('fullname', 'like', '%'.$search.'%')->orWhere('email', 'like', '%'.$search.'%')->orWhere('nip', 'like', '%'.$search.'%')))
            ->when($request->query('status') === 'inactive', fn ($q) => $q->where('is_active', false))
            ->when(in_array($request->query('status'), ['approved', 'pending', 'rejected'], true), fn ($q) => $q->where('registration_status', $request->query('status')))
            ->orderBy('fullname')->paginate(20)->withQueryString();
        return view('admin.dosen-accounts.index', compact('dosens', 'search'));
    }

    public function create()
    {
        $this->authorizeAdmin();
        return view('admin.dosen-accounts.form', ['dosen'=>new User(['is_active'=>true]), 'creating'=>true]);
    }

    public function show(User $dosen)
    {
        $this->authorizeDosen($dosen);
        return view('admin.dosen-accounts.show', compact('dosen'));
    }

    public function edit(User $dosen)
    {
        $this->authorizeDosen($dosen);
        return view('admin.dosen-accounts.form', ['dosen'=>$dosen, 'creating'=>false]);
    }

    public function store(Request $request)
    {
        $this->authorizeAdmin();
        $this->save($request, new User);
        return redirect()->route('admin.dosen-accounts.index')->with('success', 'Akun/profil dosen berhasil ditambahkan dan disetujui oleh admin.');
    }

    public function update(Request $request, User $dosen)
    {
        $this->authorizeDosen($dosen);
        $this->save($request, $dosen);
        return redirect()->route('admin.dosen-accounts.show', $dosen)->with('success', 'Data akun dosen berhasil diperbarui.');
    }

    public function destroy(User $dosen, DosenAccountService $accounts)
    {
        $this->authorizeDosen($dosen);
        app(PublicFileService::class)->delete($dosen, [], fn ($saved) => $accounts->detachAccount($saved));
        return redirect()->route('admin.dosen-accounts.index')->with('success', 'Akun dosen dihapus. Publikasi, HKI, dan aktivitas tetap tersimpan. Hitung ulang DSS untuk memperbarui peringkat.');
    }

    private function save(Request $request, User $dosen): void
    {
        $creating = ! $dosen->exists;
        $request->merge([
            'fullname'=>preg_replace('/\s+/u', ' ', trim((string) $request->input('fullname'))),
            'email'=>$request->has('email') ? ($request->filled('email') ? mb_strtolower(trim((string) $request->input('email'))) : null) : $dosen->email,
        ]);
        $data = $request->validate([
            ...DosenProfile::rules(),
            'fullname'=>['required', 'string', 'min:3', 'max:100', new PersonName],
            'email'=>['nullable', 'email:rfc', 'min:6', 'max:254', Rule::unique('users', 'email')->ignore($dosen->id)],
            'nip'=>['nullable', 'regex:/^[0-9]+$/', 'digits_between:4,30', Rule::unique('users', 'nip')->ignore($dosen->id)],
            'prodi'=>['nullable', 'string', 'min:2', 'max:100', new SafeText],
            'fakultas'=>['nullable', 'string', 'min:2', 'max:100', new SafeText],
            'bidang_penelitian'=>['nullable', 'string', 'max:500', new SafeText],
            'bio'=>['nullable', 'string', 'max:2000', new SafeText],
            'password'=>[Rule::requiredIf($request->filled('email') && ($creating || ! $dosen->email)), 'nullable', 'string', 'min:8', 'max:64', 'confirmed'],
            'is_active'=>['sometimes', 'boolean'],
            'foto'=>['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ]);
        if ($data['email'] && User::where(User::emailCredential($data['email']))->when($dosen->exists, fn ($q) => $q->where('id', '<>', $dosen->id))->exists()) {
            throw ValidationException::withMessages(['email'=>'Email tersebut sudah digunakan akun lain.']);
        }
        $active = $data['is_active'] ?? ($creating ? true : $dosen->isActive());
        unset($data['is_active'], $data['foto']);
        if (! $request->filled('password')) {
            unset($data['password']);
            if ($creating) { $data['password'] = Str::random(48); }
        }
        if ($creating) {
            $data['role'] = 'dosen';
            $data['registration_status'] = User::STATUS_APPROVED;
        }
        app(PublicFileService::class)->save($dosen, $data, ['foto'=>[$request->file('foto'), 'foto-users']], function (User $saved, array $previous) use ($active, $creating) {
            $saved->forceFill(['is_active'=>$active] + ($creating ? ['last_login_at'=>now()] : []))->save();
            if (! $creating && (($previous['email'] ?? null) !== $saved->email || ($previous['password'] ?? null) !== $saved->getAuthPassword() || ! $active)) {
                app(DosenAccountService::class)->revokeAuthentication($saved, $previous['email'] ?? null);
            }
        });
    }

    private function authorizeAdmin(): void
    {
        abort_unless(Auth::check() && Auth::user()->role === 'admin', 403);
    }

    private function authorizeDosen(User $dosen): void
    {
        $this->authorizeAdmin();
        abort_unless($dosen->role === 'dosen', 404);
    }
}
