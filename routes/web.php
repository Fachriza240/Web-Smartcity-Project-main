<?php

use App\Http\Controllers\AboutController;
use App\Http\Controllers\Admin\AkunController as AdminAkunController;
use App\Http\Controllers\Admin\AktivitasDosenController as AdminAktivitasDosenController;
use App\Http\Controllers\Admin\DssBobotController as AdminDssBobotController;
use App\Http\Controllers\Admin\DssHasilController as AdminDssHasilController;
use App\Http\Controllers\Admin\HkiController as AdminHkiController;
use App\Http\Controllers\Admin\NewsController as AdminNewsController;
use App\Http\Controllers\Admin\PartnerController as AdminPartnerController;
use App\Http\Controllers\Admin\ProgramController as AdminProgramController;
use App\Http\Controllers\Admin\ProjectController as AdminProjectController;
use App\Http\Controllers\Admin\PublicationController as AdminPublicationController;
use App\Http\Controllers\Admin\SettingsController;
use App\Http\Controllers\Admin\StatistikProyekController as AdminStatistikProyekController;
use App\Http\Controllers\Admin\TeamController as AdminTeamController;
use App\Http\Controllers\Admin\ValidationController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BiografiController;
use App\Http\Controllers\DormantAccountController;
use App\Http\Controllers\DosenAktivitasController;
use App\Http\Controllers\DosenKontenController;
use App\Http\Controllers\LoginConfirmationController;
use App\Http\Controllers\NewsController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PasswordResetController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ProgramController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\PublicationController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\TeamController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'halaman-user.beranda-user')->name('home');
Route::get('/about-user', [AboutController::class, 'userIndex'])->name('about.user');
Route::get('/mitra-user', [AboutController::class, 'partnersIndex'])->name('partners.user');
Route::get('/program-user', [ProgramController::class, 'index'])->name('programs.frontend.index');
Route::get('/project-user', [ProjectController::class, 'index'])->name('projects.frontend.index');
Route::get('/news-user', [NewsController::class, 'index'])->name('news.index');
Route::get('/news/{news:slug}', [NewsController::class, 'show'])->name('news.show');
Route::get('/publication-user', [PublicationController::class, 'index'])->name('publications.index');
Route::get('/hki', [\App\Http\Controllers\HkiController::class, 'index'])->name('hki.index');
Route::get('/aktivitas', [\App\Http\Controllers\ActivityController::class, 'index'])->name('activities.index');
Route::get('/aktivitas/{aktivitas}', [\App\Http\Controllers\ActivityController::class, 'show'])->whereNumber('aktivitas')->name('activities.show');
Route::get('/publications/{publication}', [PublicationController::class, 'show'])->name('publications.show');
Route::get('/publications/{publication}/download', [PublicationController::class, 'download'])->name('publications.download');
Route::get('/team-user', [TeamController::class, 'index'])->name('teams.frontend.index');
Route::get('/biografi-user/{user?}', [BiografiController::class, 'user'])->whereNumber('user')->name('biografi.user');
Route::view('/kontak', 'halaman-user.contact-user')->name('contact');
Route::redirect('/contact', '/kontak', 301);
Route::get('/cari', [SearchController::class, 'index'])->middleware('throttle:60,1,cari')->name('search');

Route::middleware('guest')->group(function () {
    Route::get('/registrasi', [AuthController::class, 'showRegister'])->name('registrasi');
    Route::post('/registrasi', [AuthController::class, 'register'])->middleware('throttle:60,1,registrasi');
    Route::get('/lupa-password', [PasswordResetController::class, 'request'])->name('password.request');
    Route::post('/lupa-password', [PasswordResetController::class, 'email'])->middleware('throttle:6,10,lupa-password')->name('password.email');
    Route::get('/reset-password/{token}', [PasswordResetController::class, 'edit'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'update'])->middleware('throttle:10,10,reset-password')->name('password.update');
});

Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.masuk');

Route::controller(DormantAccountController::class)->prefix('login/keaktifan')->name('login.keaktifan.')->group(function () {
    Route::get('/', 'show')->name('tampil');
    Route::post('/', 'confirm')->name('konfirmasi');
    Route::post('/batal', 'cancel')->name('batal');
});

Route::controller(LoginConfirmationController::class)->prefix('login/konfirmasi')->name('login.konfirmasi.')->group(function () {
    Route::get('/', 'show')->name('menunggu');
    Route::get('/status', 'status')->name('status');
    Route::post('/lanjut', 'continue')->name('lanjut');
    Route::post('/kirim-ulang', 'resend')->name('kirim-ulang');
    Route::post('/batal', 'cancel')->name('batal');
    Route::get('/{token}/{aksi}', 'review')->where(['token' => '[A-Za-z0-9]{64}', 'aksi' => 'ini-saya|bukan-saya'])->name('tinjau');
    Route::post('/{token}/ini-saya', 'approve')->where('token', '[A-Za-z0-9]{64}')->name('setujui');
    Route::post('/{token}/bukan-saya', 'reject')->where('token', '[A-Za-z0-9]{64}')->name('tolak');
});

Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

Route::middleware('auth')->group(function () {
    Route::get('/{peran}/status', fn () => view('halaman-dosen.status-pending'))->where('peran', 'dosen|creator')->name('dosen.status');
    Route::get('/registrasi/perbaikan', [AuthController::class, 'showPerbaikan'])->name('registrasi.perbaikan');
    Route::put('/registrasi/perbaikan', [AuthController::class, 'updatePerbaikan'])->name('registrasi.perbaikan.update');
});

Route::middleware('approved')->group(function () {
    Route::get('/beranda-dosen', fn () => view('halaman-dosen.beranda-dosen'))->middleware('role:dosen')->name('beranda.dosen');
    Route::get('/about-dosen', [AboutController::class, 'dosenIndex'])->name('about.dosen');
    Route::get('/mitra-dosen', [AboutController::class, 'partnersDosenIndex'])->name('partners.dosen');
    Route::get('/program-dosen', [ProgramController::class, 'dosenIndex'])->name('programs.dosen');
    Route::get('/project-dosen', [ProjectController::class, 'dosenIndex'])->name('projects.dosen');
    Route::get('/news-dosen', [NewsController::class, 'dosenIndex'])->name('news.dosen');
    Route::get('/team-dosen', [TeamController::class, 'dosenIndex'])->name('teams.dosen');
    Route::get('/biografi-dosen/{user?}', [BiografiController::class, 'dosen'])->whereNumber('user')->name('biografi.dosen');

    Route::get('/profil-dosen', [ProfileController::class, 'show'])->name('profil.dosen');
    Route::put('/profil-dosen', [ProfileController::class, 'update'])->middleware('throttle:20,1,profil')->name('profil.dosen.update');
    Route::put('/profil-dosen/password', [ProfileController::class, 'updatePassword'])->middleware('throttle:10,1,ganti-password')->name('profil.dosen.password'); 

    Route::prefix('dosen')->name('dosen.')->middleware('role:dosen')->group(function () {
        Route::prefix('kelola/{entity}')->where(['entity'=>'program|proyek|mitra'])->name('katalog.')->controller(\App\Http\Controllers\DosenCatalogController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/create', 'create')->name('create');
            Route::post('/', 'store')->name('store');
            Route::get('/{id}/edit', 'edit')->whereNumber('id')->name('edit');
            Route::put('/{id}', 'update')->whereNumber('id')->name('update');
            Route::delete('/{id}', 'destroy')->whereNumber('id')->name('destroy');
        });
        Route::controller(DosenKontenController::class)->group(function () {
            Route::get('/publikasi', 'publikasiIndex')->name('publikasi.index');
            Route::get('/publikasi/create', 'publikasiCreate')->name('publikasi.create');
            Route::post('/publikasi', 'publikasiStore')->name('publikasi.store');
            Route::get('/publikasi/{p}/edit', 'publikasiEdit')->name('publikasi.edit');
            Route::put('/publikasi/{p}', 'publikasiUpdate')->name('publikasi.update');
            Route::delete('/publikasi/{p}', 'publikasiDestroy')->name('publikasi.destroy');

            Route::get('/hki', 'hkiIndex')->name('hki.index');
            Route::get('/hki/create', 'hkiCreate')->name('hki.create');
            Route::post('/hki', 'hkiStore')->name('hki.store');
            Route::get('/hki/{h}/edit', 'hkiEdit')->name('hki.edit');
            Route::put('/hki/{h}', 'hkiUpdate')->name('hki.update');
            Route::delete('/hki/{h}', 'hkiDestroy')->name('hki.destroy');
        });

        Route::controller(DosenAktivitasController::class)->group(function () {
            Route::get('/aktivitas', 'index')->name('aktivitas.index');
            Route::get('/aktivitas/create', 'create')->name('aktivitas.create');
            Route::post('/aktivitas', 'store')->name('aktivitas.store');
            Route::get('/aktivitas/{aktivitas}', 'show')->whereNumber('aktivitas')->name('aktivitas.show');
            Route::get('/aktivitas/{aktivitas}/edit', 'edit')->name('aktivitas.edit');
            Route::put('/aktivitas/{aktivitas}', 'update')->name('aktivitas.update');
            Route::delete('/aktivitas/{aktivitas}', 'destroy')->name('aktivitas.destroy');
        });

        Route::controller(NotificationController::class)->group(function () {
            Route::get('/notifications', 'index')->name('notifications.index');
            Route::post('/notifications/read-all', 'readAll')->name('notifications.read-all');
            Route::get('/notifications/{id}/read', 'read')->whereUuid('id')->name('notifications.read');
        });
    });
});

Route::get('/beranda-admin', fn () => view('halaman-admin.beranda-admin'))
    ->middleware('role:admin')
    ->name('beranda.admin');

Route::get('/beranda-creator', fn () => view('halaman-creator.beranda-creator'))
    ->middleware(['approved', 'role:content_creator'])
    ->name('beranda.creator');

Route::middleware('role:admin,content_creator')->group(function () {
    Route::get('/research-team-admin', fn () => redirect()->route('admin.teams.index'));
    Route::get('/news-admin', fn () => redirect()->route('admin.news.index'));
    Route::get('/program-admin', fn () => redirect()->route('admin.programs.index'));
});

Route::middleware(['auth', 'approved'])->prefix('{panel}')->where(['panel' => 'admin|creator'])->name('admin.')->group(function () {
    Route::resource('/dosen-accounts', \App\Http\Controllers\Admin\DosenAccountController::class)->parameters(['dosen-accounts'=>'dosen'])->middleware('role:admin');
    Route::get('/validasi-registrasi', [ValidationController::class, 'index'])->name('validasi.index');
    Route::post('/validasi-registrasi/{id}/approve', [ValidationController::class, 'approve'])->name('validasi.approve');
    Route::post('/validasi-registrasi/{id}/reject', [ValidationController::class, 'reject'])->name('validasi.reject');
    Route::post('/validasi-registrasi/{id}/nonaktifkan', [ValidationController::class, 'deactivate'])->name('validasi.deactivate');
    Route::post('/validasi-registrasi/{id}/aktifkan', [ValidationController::class, 'activate'])->name('validasi.activate');

    Route::get('/hki/{hki}', [AdminHkiController::class, 'show'])->whereNumber('hki')->name('hki.show');

    Route::resource('/publications', AdminPublicationController::class)->except(['show']);

    foreach ([
        'projects' => [AdminProjectController::class, 'project'],
        'news' => [AdminNewsController::class, 'news'],
        'programs' => [AdminProgramController::class, 'program'],
        'teams' => [AdminTeamController::class, 'team'],
        'partners' => [AdminPartnerController::class, 'partner'],
        'hki' => [AdminHkiController::class, 'hki'],
    ] as $uri => [$controller, $param]) {
        Route::get("/{$uri}", [$controller, 'index'])->name("{$uri}.index");
        Route::get("/{$uri}/create", [$controller, 'create'])->name("{$uri}.create");
        Route::post("/{$uri}", [$controller, 'store'])->name("{$uri}.store");
        Route::get("/{$uri}/{{$param}}/edit", [$controller, 'edit'])->name("{$uri}.edit");
        Route::put("/{$uri}/{{$param}}", [$controller, 'update'])->name("{$uri}.update");
        Route::delete("/{$uri}/{{$param}}", [$controller, 'destroy'])->name("{$uri}.destroy");
    }

    Route::controller(AdminStatistikProyekController::class)->prefix('/statistik-proyek')->name('statistik-proyek.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/', 'store')->name('store');
        Route::get('/{statistikProyek}/edit', 'edit')->name('edit');
        Route::put('/{statistikProyek}', 'update')->name('update');
        Route::delete('/{statistikProyek}', 'destroy')->name('destroy');
    });

    Route::middleware('role:admin')->controller(AdminAktivitasDosenController::class)->prefix('/aktivitas-dosen')->name('aktivitas-dosen.')->group(function () {
        Route::get('/{aktivitas}', 'show')->whereNumber('aktivitas')->name('show');
        Route::get('/', 'index')->name('index');
        Route::get('/create', 'create')->name('create');
        Route::post('/', 'store')->name('store');
        Route::get('/{aktivitas}/edit', 'edit')->name('edit');
        Route::put('/{aktivitas}', 'update')->name('update');
        Route::delete('/{aktivitas}', 'destroy')->name('destroy');
    });

    Route::middleware('role:admin')->controller(AdminDssBobotController::class)->prefix('/dss/bobot')->name('dss.bobot.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/hitung', 'hitung')->name('hitung');
        Route::post('/simpan', 'simpan')->name('simpan');
        Route::post('/reset', 'reset')->name('reset');
    });

    Route::middleware('role:admin')->controller(AdminDssHasilController::class)->prefix('/dss')->name('dss.')->group(function () {
        Route::get('/hasil', 'index')->name('hasil.index');
        Route::get('/hasil/ekspor', 'ekspor')->name('hasil.ekspor');
        Route::post('/hasil/hitung', 'hitung')->name('hasil.hitung');
        Route::get('/hasil/{dosen}', 'show')->whereNumber('dosen')->name('hasil.show');
        Route::get('/peta-kompetensi', 'peta')->name('peta');
    });

    Route::get('/akun', [AdminAkunController::class, 'index'])->name('akun');
    Route::put('/akun/email', [AdminAkunController::class, 'updateEmail'])->middleware('throttle:10,1,akun-email')->name('akun.email');
    Route::put('/akun/password', [AdminAkunController::class, 'updatePassword'])->middleware('throttle:10,1,ganti-password')->name('akun.password');

    Route::get('/settings', [SettingsController::class, 'index'])->name('settings');
});
Route::get('/hki/{hki}', \App\Http\Controllers\HkiDetailController::class)->whereNumber('hki')->name('hki.show');

Route::middleware(['auth', 'role:ketua', 'approved'])->prefix('ketua')->name('ketua.')->group(function () {
    Route::get('/dashboard', [\App\Http\Controllers\KetuaController::class, 'dashboard'])->name('dashboard');
    Route::get('/data/{entity}', [\App\Http\Controllers\KetuaController::class, 'index'])->name('data');
    Route::get('/data/{entity}/{id}', [\App\Http\Controllers\KetuaController::class, 'show'])->whereNumber('id')->name('detail');
    Route::get('/dss', [\App\Http\Controllers\KetuaController::class, 'dss'])->name('dss');
    Route::get('/dss/{id}', [\App\Http\Controllers\KetuaController::class, 'hasil'])->whereNumber('id')->name('hasil');
    Route::get('/akun', [\App\Http\Controllers\KetuaController::class, 'akun'])->name('akun');
    Route::put('/akun/password', [\App\Http\Controllers\KetuaController::class, 'updatePassword'])->middleware('throttle:10,1,ganti-password')->name('akun.password');
});