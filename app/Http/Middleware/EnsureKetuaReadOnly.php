<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;

class EnsureKetuaReadOnly
{
    public function handle(Request $request, Closure $next)
    {
        if ($request->user()?->role !== 'ketua') {
            return $next($request);
        }
        abort_unless($request->user()->registration_status === User::STATUS_APPROVED, 403);
        $name = (string) $request->route()?->getName();
        if (in_array($name, ['login.masuk', 'logout', 'ketua.akun.password'], true)) {
            return $next($request);
        }
        abort_unless($request->isMethodSafe(), 403, 'Ketua Smart City hanya memiliki akses baca.');
        $public = ['home', 'about.user', 'partners.user', 'programs.frontend.index', 'projects.frontend.index', 'news.index', 'news.show', 'publications.index', 'publications.show', 'publications.download', 'teams.frontend.index', 'biografi.user', 'contact', 'search', 'hki.show', 'login', 'password.request', 'password.reset'];
        abort_unless(str_starts_with($name, 'ketua.') || in_array($name, [...$public, 'hki.index', 'activities.index', 'activities.show'], true), 403);
        return $next($request);
    }
}