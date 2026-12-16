<?php

namespace Jalen\FilamentTheme\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Jalen\FilamentTheme\Foundation\Support\AdminLocale;
use Symfony\Component\HttpFoundation\Response;

/**
 * 按 session / 管理员 locale 字段应用后台界面语言（默认 zh_CN）。
 */
class SetAdminLocale
{
  public function handle(Request $request, Closure $next): Response
  {
    AdminLocale::apply();

    return $next($request);
  }
}
