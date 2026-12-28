<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Support\AppModules;
use App\Support\Forum\ForumProfiles;
use App\Support\Forum\Social\ForumSocialHooks;
use App\Support\SiteKind;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureForumFront
{
    /** @param  Closure(Request): Response  $next */
    public function handle(Request $request, Closure $next): Response
    {
        if (! SiteKind::is(SiteKind::FORUM_SHOP) || ! AppModules::hasForum()) {
            abort(404);
        }

        $profile = ForumProfiles::current();
        if ($profile) {
            ForumSocialHooks::touch($profile);
        }

        return $next($request);
    }
}
