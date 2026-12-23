<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class YoneticiKontrol
{
    // Yalnızca is_admin yetkisi olan kullanıcıları geçirir, diğerlerine 403 döner
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless((bool) $request->user()?->is_admin, 403, 'Bu sayfaya erişim yetkiniz yok.');

        return $next($request);
    }
}
