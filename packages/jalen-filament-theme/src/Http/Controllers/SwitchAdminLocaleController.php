<?php

namespace Jalen\FilamentTheme\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Jalen\FilamentTheme\Foundation\FoundationConfig;
use Jalen\FilamentTheme\Foundation\Support\AdminLocale;

final class SwitchAdminLocaleController
{
  public function __invoke(Request $request, string $locale): RedirectResponse
  {
    AdminLocale::persist($locale);

    $fallback = filament()->getCurrentOrDefaultPanel()?->getUrl()
      ?? url('/'.FoundationConfig::panelPath());

    $referer = $request->headers->get('Referer');

    return redirect()->to(is_string($referer) && $referer !== '' ? $referer : $fallback);
  }
}
