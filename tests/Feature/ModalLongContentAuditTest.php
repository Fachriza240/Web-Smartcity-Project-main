<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\Publication;
use App\Models\User;
use App\Services\DssHitungService;
use Database\Seeders\DssKriteriaSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;
use Tests\TestCase;

class ModalLongContentAuditTest extends TestCase
{
    use RefreshDatabase;

    public function test_long_project_modal_content_is_available_to_each_role(): void
    {
        $title = mb_substr(str_repeat('JudulPenelitianTanpaSpasi', 15), 0, 255);
        $description = mb_substr(str_repeat('Penelitian dan pengembangan sistem kota cerdas untuk masyarakat. ', 100), 0, 5000);
        Project::create(['judul' => $title, 'deskripsi' => $description, 'status' => 'Publish']);
        foreach (['guest', 'admin', 'content_creator', 'dosen', 'ketua'] as $role) {
            if ($role !== 'guest') {
                $this->actingAs(User::factory()->create(['role' => $role, 'registration_status' => 'approved']));
            }
            $url = '/project-user?audit=long-modal';
            $response = $this->get($url)->assertOk()->assertSee($title)->assertSee($description);
            $this->export($role, $url, $response->getContent());
            if ($role === 'dosen') {
                $url = '/project-dosen?audit=long-modal';
                $this->export($role, $url, $this->get($url)->assertOk()->getContent());
            }
        }
    }

    public function test_rejection_modal_preserves_long_identity_reason_and_validation_error(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin', 'registration_status' => 'approved']));
        $pending = User::factory()->create([
            'fullname' => mb_substr(str_repeat('PendaftarPenelitiTanpaSpasi', 12), 0, 255),
            'email' => str_repeat('peneliti', 8).'@'.str_repeat('lab', 20).'.example.com',
            'role' => 'dosen',
            'registration_status' => 'pending',
        ]);
        $reason = str_repeat('AlasanPerluDiperbaiki', 26);
        $message = 'Alasan terlalu panjang. '.str_repeat('PeriksaKembaliIsian', 25);
        $errors = (new ViewErrorBag)->put('default', new MessageBag(['alasan' => $message]));
        $url = '/admin/validasi-registrasi?audit=long-modal-error';
        $response = $this->withSession(['tolak_id' => $pending->id, '_old_input' => ['alasan' => $reason], 'errors' => $errors])
            ->get($url)->assertOk()->assertSee($pending->fullname)->assertSee($reason)->assertSee($message);
        $this->export('admin', $url, $response->getContent());
        $this->assertSame('pending', $pending->fresh()->registration_status);
    }

    public function test_chart_dialogs_preserve_long_labels_on_all_ketua_pages(): void
    {
        $this->seed(DssKriteriaSeeder::class);
        for ($index = 0; $index < 12; $index++) {
            $user = User::factory()->create([
                'fullname' => mb_substr(str_repeat('NamaDosenPenelitiTanpaSpasi', 12), 0, 250).$index,
                'role' => 'dosen',
                'registration_status' => 'approved',
            ]);
            Publication::create(['judul' => 'Publikasi Uji Modal '.$index, 'user_id' => $user->id, 'submission_type' => 'member', 'status' => 'Publish']);
        }
        app(DssHitungService::class)->hitungSemua();
        $this->actingAs(User::factory()->create(['role' => 'ketua', 'registration_status' => 'approved']));
        foreach (['/ketua/dashboard', '/ketua/dss', '/ketua/dss/'.User::where('role', 'dosen')->firstOrFail()->id] as $path) {
            $url = $path.'?audit=long-modal';
            $response = $this->get($url)->assertOk()->assertSee('Data grafik');
            $this->export('ketua', $url, $response->getContent());
        }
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
