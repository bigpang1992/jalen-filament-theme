<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Support\Feedback\FrontFeedback;
use App\Support\Feedback\FrontFields;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** 记住提交失败的表单，并清掉闪存里的敏感输入。 */
final class TrackFrontFormFeedback
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);
        if ($request->isMethodSafe() || ! $response instanceof RedirectResponse || ! $request->hasSession()) {
            return $response;
        }

        $session = $request->session();
        $old = $session->get('_old_input');
        if (is_array($old)) {
            $session->put('_old_input', array_filter(
                $old,
                static fn (mixed $key): bool => ! FrontFields::isSensitive((string) $key),
                ARRAY_FILTER_USE_KEY,
            ));
        }

        if (is_array($old) || $session->has('errors') || $session->has(FrontFeedback::FIELD_KEY)) {
            $session->flash(FrontFeedback::FORM_KEY, FrontFeedback::path($request->getPathInfo()));
        }

        return $response;
    }
}
