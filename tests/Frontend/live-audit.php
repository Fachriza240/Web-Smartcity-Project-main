<?php

if (! in_array(PHP_SAPI, ['cli', 'cli-server'], true) || ! getenv('SMARTCITY_LIVE_DIR')) {
    exit(1);
}

$root = dirname(__DIR__, 2);
$directory = getenv('SMARTCITY_LIVE_DIR');
if (PHP_SAPI === 'cli-server') {
    $assetPath = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    $asset = realpath($root.'/public'.$assetPath);
    if ($assetPath !== '/' && ! str_starts_with($assetPath, '/storage/') && $asset && str_starts_with($asset, realpath($root.'/public').DIRECTORY_SEPARATOR) && is_file($asset)) {
        return false;
    }
}
foreach (['framework/views', 'framework/sessions', 'framework/cache', 'logs', 'app/public', 'mail'] as $folder) {
    if (! is_dir($directory.'/'.$folder)) {
        mkdir($directory.'/'.$folder, 0777, true);
    }
}
require $root.'/vendor/autoload.php';
$app = require $root.'/bootstrap/app.php';
$app->useStoragePath($directory);
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
config([
    'app.env' => 'testing',
    'app.url' => 'http://127.0.0.1:8013',
    'database.default' => 'sqlite',
    'database.connections.sqlite.url' => null,
    'database.connections.sqlite.database' => $directory.'/audit.sqlite',
    'session.driver' => 'file',
    'session.files' => $directory.'/framework/sessions',
    'session.cookie' => 'smartcity_live_audit',
    'session.secure' => false,
    'cache.default' => 'array',
    'mail.default' => 'array',
    'queue.default' => 'sync',
    'filesystems.disks.public.root' => $directory.'/app/public',
    'filesystems.disks.public.url' => 'http://127.0.0.1:8013/storage',
]);
Illuminate\Support\Facades\DB::purge();
Illuminate\Support\Facades\Event::listen(Illuminate\Mail\Events\MessageSent::class, function ($event) use ($directory) {
    file_put_contents($directory.'/mail/latest.html', $event->message->getHtmlBody());
});

if (PHP_SAPI === 'cli') {
    if (file_exists($directory.'/audit.sqlite')) {
        throw new RuntimeException('Gunakan direktori pengujian baru.');
    }
    touch($directory.'/audit.sqlite');
    Illuminate\Support\Facades\Artisan::call('migrate', ['--force' => true]);
    Illuminate\Support\Facades\Artisan::call('db:seed', ['--class' => Database\Seeders\DssKriteriaSeeder::class, '--force' => true]);
    foreach (['admin', 'content_creator', 'dosen', 'ketua'] as $index => $role) {
        App\Models\User::factory()->create(['fullname' => 'Penguji '.$role, 'email' => $role.'@audit.example.com', 'password' => 'AuditTest123!', 'role' => $role, 'registration_status' => 'approved', 'nip' => '123450'.$index, 'is_active' => true, 'last_login_at' => now()]);
    }
    App\Models\User::factory()->create(['fullname' => 'Pendaftar Uji', 'email' => 'pending@audit.example.com', 'role' => 'dosen', 'registration_status' => 'pending']);
    $dosen = App\Models\User::where('role', 'dosen')->first();
    foreach ([App\Models\Program::class, App\Models\Project::class, App\Models\News::class] as $model) {
        $model::create(['judul' => 'Konten Uji Browser Kota Cerdas', 'status' => 'Publish']);
    }
    App\Models\Partner::create(['nama' => 'Mitra Uji Browser', 'status' => 'Publish']);
    App\Models\Team::create(['nama' => 'Tim Uji Browser', 'status' => 'Publish', 'tipe' => 'Staff']);
    App\Models\Publication::create(['judul' => 'Publikasi Uji Browser Kota Cerdas', 'user_id' => $dosen->id, 'submission_type' => 'member', 'status' => 'Publish']);
    App\Models\Hki::create(['judul_sertifikat' => 'HKI Uji Browser Kota Cerdas', 'user_id' => $dosen->id, 'submission_type' => 'member', 'jenis_sertifikat' => 'Hak Cipta', 'status' => 'Publish']);
    App\Models\AktivitasDosen::create(['judul' => 'Aktivitas Uji Browser Kota Cerdas', 'user_id' => $dosen->id, 'jenis' => 'penelitian', 'status' => 'Publish']);
    echo "Live audit initialized\n";
    exit;
}

$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
if ($path === '/__audit/mail') {
    header('Content-Type: text/html; charset=utf-8');
    echo is_file($directory.'/mail/latest.html') ? file_get_contents($directory.'/mail/latest.html') : 'Belum ada email uji.';
    exit;
}
if (str_starts_with($path, '/storage/')) {
    $file = realpath($directory.'/app/public/'.substr($path, 9));
    if ($file && str_starts_with($file, realpath($directory.'/app/public').DIRECTORY_SEPARATOR) && is_file($file)) {
        header('Content-Type: '.mime_content_type($file));
        readfile($file);
    } else {
        http_response_code(404);
    }
    exit;
}
if ($path !== '/' && is_file($root.'/public'.$path)) {
    return false;
}
$app->handleRequest(Illuminate\Http\Request::capture());
