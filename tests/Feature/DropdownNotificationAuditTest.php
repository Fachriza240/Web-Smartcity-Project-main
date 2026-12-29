<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DssKriteriaSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Tests\TestCase;

class DropdownNotificationAuditTest extends TestCase
{
    use RefreshDatabase;

    public function test_long_identity_alerts_and_database_notifications_remain_available_for_each_role(): void
    {
        $this->seed(DssKriteriaSeeder::class);
        $name = mb_substr(str_repeat('NamaPenelitiTanpaSpasi', 15), 0, 255);
        $message = 'Informasi akun: '.str_repeat('PesanNotifikasiTanpaSpasi', 35);
        $title = str_repeat('JudulPenelitianTanpaSpasi', 25);
        $dosen = User::factory()->create(['fullname' => $name, 'email' => str_repeat('peneliti', 8).'@'.str_repeat('lab', 20).'.example.com', 'role' => 'dosen', 'registration_status' => 'approved']);
        for ($index = 0; $index < 18; $index++) {
            $kind = ['publikasi', 'aktivitas', 'hki', 'registrasi'][$index % 4];
            $dosen->notifications()->create([
                'id' => (string) Str::uuid(),
                'type' => 'App\\Notifications\\ContentAddedNotification',
                'data' => ['jenis' => $kind, 'judul' => $title, 'oleh' => $name, 'message' => $message, 'status' => 'rejected', 'alasan' => $message],
                'read_at' => $index % 3 === 0 ? now() : null,
            ]);
        }
        $pages = [
            'guest' => ['/', '/registrasi'],
            'admin' => ['/beranda-admin', '/admin/aktivitas-dosen/create'],
            'content_creator' => ['/beranda-creator', '/creator/news/create'],
            'dosen' => ['/beranda-dosen', '/dosen/notifications', '/profil-dosen', '/dosen/aktivitas/create'],
            'ketua' => ['/ketua/dashboard', '/ketua/data/proyek'],
        ];
        foreach ($pages as $role => $urls) {
            if ($role !== 'guest') {
                $actor = $role === 'dosen' ? $dosen : User::factory()->create(['fullname' => $name, 'role' => $role, 'registration_status' => 'approved']);
                $this->actingAs($actor);
            }
            foreach ($urls as $path) {
                $url = $path.'?audit=long-dropdown-notification';
                $flash = $path === '/registrasi' ? ['error' => $message] : ['success' => $message];
                $response = $this->withSession($flash + ['_old_input' => ['user_id' => $dosen->id]])->get($url)->assertOk()->assertSee($message);
                if ($path === '/dosen/notifications') {
                    $response->assertSee($title)->assertSee($name)->assertSee('Tandai semua dibaca');
                }
                $this->export($role, $url, $response->getContent());
            }
        }
        $this->assertSame(18, $dosen->notifications()->count());
        $this->assertSame(12, $dosen->unreadNotifications()->count());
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
