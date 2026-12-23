<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class LocalFrontendAssetsTest extends TestCase
{
    use RefreshDatabase;

    public static function rolePages(): array
    {
        return [
            ['guest', '/'],
            ['admin', '/beranda-admin'],
            ['content_creator', '/beranda-creator'],
            ['dosen', '/beranda-dosen'],
            ['ketua', '/ketua/dashboard'],
        ];
    }

    #[DataProvider('rolePages')]
    public function test_role_layouts_load_essential_styles_and_scripts_locally(string $role, string $url): void
    {
        if ($role !== 'guest') {
            $this->actingAs(User::factory()->create(['role' => $role, 'registration_status' => 'approved']));
        }
        $response = $this->get($url)->assertOk();
        foreach (['vendor/bootstrap/css/bootstrap.min.css', 'vendor/bootstrap/js/bootstrap.bundle.min.js', 'vendor/bootstrap-icons/bootstrap-icons.min.css'] as $asset) {
            $response->assertSee(asset($asset), false);
            $this->assertFileExists(public_path($asset));
        }
        $response->assertDontSee('cdn.jsdelivr.net', false)->assertDontSee('cdnjs.cloudflare.com', false);
    }

    public function test_authentication_and_error_layouts_use_local_icons(): void
    {
        $this->get('/login')->assertOk()->assertSee(asset('vendor/bootstrap-icons/bootstrap-icons.min.css'), false);
        $this->get('/halaman-uji-tidak-ada')->assertNotFound()->assertSee(asset('vendor/bootstrap-icons/bootstrap-icons.min.css'), false);
    }

    public function test_icon_font_files_referenced_by_local_styles_exist(): void
    {
        foreach (['vendor/bootstrap-icons/bootstrap-icons.min.css', 'vendor/fontawesome/css/all.min.css'] as $stylesheet) {
            $path = public_path($stylesheet);
            preg_match_all('/url\([\'"]?([^\)\'"\s]+)[\'"]?\)/', file_get_contents($path), $matches);
            $this->assertNotEmpty($matches[1]);
            foreach ($matches[1] as $url) {
                $font = explode('?', $url)[0];
                $this->assertFileExists(dirname($path).'/'.$font);
            }
        }
    }
}
