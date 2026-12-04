<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\AkunSeeder;
use Database\Seeders\KetuaSmartCitySeeder;
use Database\Seeders\StaffAccountEmailSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

class StaffAccountEmailTest extends TestCase
{
    use RefreshDatabase;

    public function test_email_changes_preserve_existing_accounts_and_passwords(): void
    {
        $creator = User::factory()->create(['role' => 'content_creator', 'email' => 'creator@smartcity.ac.id']);
        $ketua = User::factory()->create(['role' => 'ketua', 'email' => 'ketuasmartcity@gmail.com']);
        $creatorHash = $creator->password;
        $ketuaHash = $ketua->password;

        $this->seed(StaffAccountEmailSeeder::class);
        $this->seed(StaffAccountEmailSeeder::class);
        $this->seed(KetuaSmartCitySeeder::class);
        AkunSeeder::simpan(collect(AkunSeeder::akun())->firstWhere('email', 'smartcitycoe@gmail.com'));

        $this->assertSame(2, User::count());
        $this->assertSame('smartcitycoe@gmail.com', $creator->fresh()->email);
        $this->assertSame('coesmartcityoffice@gmail.com', $ketua->fresh()->email);
        $this->assertSame($creatorHash, $creator->fresh()->password);
        $this->assertSame($ketuaHash, $ketua->fresh()->password);
    }

    public function test_conflicting_email_rolls_back_both_changes(): void
    {
        $creator = User::factory()->create(['role' => 'content_creator', 'email' => 'creator@smartcity.ac.id']);
        User::factory()->create(['role' => 'ketua', 'email' => 'ketuasmartcity@gmail.com']);
        User::factory()->create(['role' => 'dosen', 'email' => 'coesmartcityoffice@gmail.com']);

        try {
            $this->seed(StaffAccountEmailSeeder::class);
            $this->fail('Konflik email harus ditolak.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('berbenturan', $exception->getMessage());
        }

        $this->assertSame('creator@smartcity.ac.id', $creator->fresh()->email);
        $this->assertSame(3, User::count());
    }
}
