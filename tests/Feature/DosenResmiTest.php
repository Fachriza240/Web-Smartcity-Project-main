<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\LoginConfirmationNotification;
use Database\Seeders\DosenResmiSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class DosenResmiTest extends TestCase
{
    use RefreshDatabase;

    public function test_akun_dataset_langsung_login_dan_seeder_tidak_mereset_password_baru(): void
    {
        Notification::fake();
        config(['login.email_confirmation' => true]);
        $this->seed(DosenResmiSeeder::class);
        $rows = json_decode(file_get_contents(database_path('seeders/data/dosen_resmi.json')), true);
        $this->assertSame(count($rows), User::count());
        foreach ($rows as $row) {
            $user = User::where('email', $row['email'])->firstOrFail();
            $this->assertSame('approved', $user->registration_status);
            $this->assertTrue($user->skip_login_confirmation);
            $this->assertTrue(Hash::check('Aa123456!!', $user->password));
            $this->post('/login', ['email' => $user->email, 'password' => 'Aa123456!!'])
                ->assertRedirect(route('beranda.dosen'));
            $this->assertAuthenticatedAs($user);
            $this->post('/logout');
        }
        Notification::assertNothingSent();
        $first = User::firstOrFail();
        $first->password = 'SandiBaruMandiri123';
        $first->save();
        $this->seed(DosenResmiSeeder::class);
        $this->assertSame(count($rows), User::count());
        $this->assertTrue(Hash::check('SandiBaruMandiri123', $first->fresh()->password));
    }

    public function test_akun_biasa_tetap_memerlukan_konfirmasi(): void
    {
        Notification::fake();
        config(['login.email_confirmation' => true]);
        $user = User::factory()->create(['role' => 'dosen', 'registration_status' => 'approved']);
        $this->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect(route('login.konfirmasi.menunggu'));
        Notification::assertSentTo($user, LoginConfirmationNotification::class);
    }
}
