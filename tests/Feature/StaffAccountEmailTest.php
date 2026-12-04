<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\AkunSeeder;
use Database\Seeders\KetuaSmartCitySeeder;
use Database\Seeders\StaffAccountEmailSeeder;
use Database\Seeders\StaffAccountSetupSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use RuntimeException;
use Tests\TestCase;

class StaffAccountEmailTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_default_password_and_existing_password_are_preserved(): void
    {
        $data = collect(AkunSeeder::akun())->firstWhere('email', 'smartcity1945@gmail.com');
        $admin = AkunSeeder::simpan($data);
        $this->assertTrue(Hash::check('Aa123456!!', $admin->password));
        $this->post('/login', ['email'=>$admin->email, 'password'=>'Aa123456!!'])->assertRedirect('/beranda-admin');
        $this->post('/logout');
        $admin->forceFill(['password'=>'PasswordSudahDiganti123!!'])->save();
        $hash = $admin->fresh()->password;
        AkunSeeder::simpan($data);
        $this->assertSame($hash, $admin->fresh()->password);
    }

    public function test_staff_password_update_removes_only_named_examples(): void
    {
        $creator = User::factory()->create(['role'=>'content_creator', 'email'=>'smartcitycoe@gmail.com', 'registration_status'=>'approved']);
        $ketua = User::factory()->create(['role'=>'ketua', 'email'=>'coesmartcityoffice@gmail.com', 'registration_status'=>'approved']);
        $admin = User::factory()->create(['role'=>'admin']);
        $dosen = User::factory()->create(['role'=>'dosen']);
        $unchanged = [$admin->password, $dosen->password];
        foreach (['creator.pending@smartcity.ac.id', 'creator.pending2@smartcity.ac.id', 'creator.rejected@smartcity.ac.id'] as $email) {
            User::factory()->create(['role'=>'content_creator', 'email'=>$email]);
        }
        $this->seed(StaffAccountSetupSeeder::class);
        $this->seed(StaffAccountSetupSeeder::class);
        $this->assertSame(4, User::count());
        foreach ([$creator, $ketua] as $user) {
            $this->assertTrue(Hash::check('Aa123456!!', $user->fresh()->password));
            $this->assertFalse(Hash::check('password', $user->fresh()->password));
        }
        $this->assertSame($unchanged, [$admin->fresh()->password, $dosen->fresh()->password]);
        $this->actingAs($creator)->post('/logout');
        $this->post('/login', ['email'=>$creator->email, 'password'=>'Aa123456!!'])->assertRedirect('/beranda-creator');
        $this->post('/logout');
        $this->post('/login', ['email'=>$ketua->email, 'password'=>'Aa123456!!'])->assertRedirect('/ketua/dashboard');
    }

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
