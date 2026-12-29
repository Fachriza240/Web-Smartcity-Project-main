<?php

namespace Tests\Feature;

use App\Models\LoginConfirmation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class FormModalAuditTest extends TestCase
{
    use RefreshDatabase;

    public static function forms(): array
    {
        return [
            ['guest', '/login'],
            ['guest', '/registrasi'],
            ['guest', '/lupa-password'],
            ['guest', '/reset-password/audit-token'],
            ['admin', '/admin/publications/create'],
            ['admin', '/admin/dosen-accounts/create'],
            ['content_creator', '/creator/projects/create'],
            ['dosen', '/profil-dosen'],
            ['dosen', '/registrasi/perbaikan'],
            ['content_creator', '/registrasi/perbaikan'],
        ];
    }

    #[DataProvider('forms')]
    public function test_forms_preserve_long_input_and_validation_feedback(string $role, string $url): void
    {
        $text = str_repeat('IdentitasPenelitiKotaCerdas', 8);
        $email = str_repeat('peneliti', 7).'@smartcity.example.com';
        $message = 'Periksa kembali isian '.$text.' sebelum menyimpan perubahan.';
        if ($role !== 'guest') {
            $this->actingAs(User::factory()->create([
                'role' => $role,
                'registration_status' => $url === '/registrasi/perbaikan' ? 'rejected' : 'approved',
                'fullname' => $text,
                'email' => $email,
                'rejection_reason' => $message,
                'foto' => 'img/projects/simbasa-international-2026/workshop-youtube.jpg',
            ]));
        }
        $input = array_fill_keys(['fullname', 'judul', 'penulis', 'prodi', 'fakultas', 'bio', 'abstrak', 'deskripsi', 'alasan'], $text);
        $input['email'] = $email;
        $input['role'] = 'dosen';
        $errors = (new ViewErrorBag)->put('default', new MessageBag(array_fill_keys(array_keys($input), $message)));
        $url .= '?audit=long-form';
        $response = $this->withSession(['_old_input' => $input, 'errors' => $errors])->get($url)->assertOk()->assertSee($message);
        $this->export($role, $url, $response->getContent());
    }

    public function test_login_review_forms_display_long_identity_without_consuming_confirmation(): void
    {
        $user = User::factory()->create(['email' => str_repeat('peneliti', 7).'@smartcity.example.com']);
        $token = str_repeat('a', 64);
        $confirmation = LoginConfirmation::create([
            'user_id' => $user->id,
            'token' => hash('sha256', $token),
            'status' => LoginConfirmation::STATUS_PENDING,
            'ip_address' => '2001:db8:1234:5678:90ab:cdef:1234:5678',
            'user_agent' => 'Mozilla/5.0 Windows Chrome/130.0',
            'expires_at' => now()->addMinutes(15),
        ]);
        foreach (['ini-saya', 'bukan-saya'] as $action) {
            $url = route('login.konfirmasi.tinjau', ['token' => $token, 'aksi' => $action]);
            $response = $this->get($url)->assertOk()->assertSee($user->email);
            $this->export('guest', $url, $response->getContent());
        }
        $this->assertSame(LoginConfirmation::STATUS_PENDING, $confirmation->fresh()->status);
    }

    private function export(string $role, string $url, string $html): void
    {
        if ($directory = getenv('SMARTCITY_AUDIT_DIR')) {
            File::ensureDirectoryExists($directory);
            $name = $role.'-'.md5($url).'.html';
            File::put($directory.'/'.$name, $html);
            File::append($directory.'/pages.jsonl', json_encode(['role' => $role, 'url' => $url, 'file' => $name]).PHP_EOL);
        }
    }
}
