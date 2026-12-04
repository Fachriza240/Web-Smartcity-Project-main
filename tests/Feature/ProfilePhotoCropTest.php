<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProfilePhotoCropTest extends TestCase
{
    use RefreshDatabase;

    public function test_photo_forms_share_cropper_and_accept_cropped_jpeg(): void
    {
        Storage::fake('public');
        $dosen = User::factory()->create(['role'=>'dosen', 'registration_status'=>'approved']);
        $admin = User::factory()->create(['role'=>'admin', 'registration_status'=>'approved']);
        $this->actingAs($dosen)->get('/profil-dosen')->assertOk()->assertSee('data-photo-dialog', false)->assertSee('profile-photo.js');
        $this->put('/profil-dosen', ['fullname'=>$dosen->fullname, 'email'=>$dosen->email, 'foto'=>UploadedFile::fake()->image('foto-profil.jpg', 1024, 1024)])
            ->assertSessionHasNoErrors();
        $path = $dosen->fresh()->foto;
        Storage::disk('public')->assertExists($path);
        $this->put('/profil-dosen', ['fullname'=>$dosen->fullname, 'email'=>$dosen->email])->assertSessionHasNoErrors();
        $this->assertSame($path, $dosen->fresh()->foto);
        $this->actingAs($admin)->get('/admin/dosen-accounts/'.$dosen->id.'/edit')->assertOk()->assertSee('data-photo-dialog', false);
        $this->get('/admin/teams/create')->assertOk()->assertSee('data-photo-dialog', false);
        $this->post('/admin/teams', ['nama'=>'Staf Foto Uji', 'tipe'=>'Staff', 'status'=>'Publish', 'foto'=>UploadedFile::fake()->image('foto-profil.jpg', 1024, 1024)])
            ->assertSessionHasNoErrors();
        $team = \App\Models\Team::where('nama', 'Staf Foto Uji')->firstOrFail();
        Storage::disk('public')->assertExists($team->foto_path);
    }
}
