@extends('front.layouts.app')

@section('content')
<article class="jf-container jf-mall-page">
    <div class="jf-mall-pagehead">
        <h1>{{ $title }}</h1>
    </div>
    @if ($cover = \App\Support\ShopPlaceholder::article($article->slug))
        <img class="jf-mall-article-cover" src="{{ $cover }}" alt="" fetchpriority="high" decoding="async">
    @endif
    @if ($article->excerpt)
        <p class="jf-mall-muted">{{ \App\Support\ShopCatalog::articleField($article->slug, 'excerpt', $article->excerpt) }}</p>
    @endif
    <div class="jf-mall-body">{!! \Jalen\FilamentTheme\Support\HtmlSanitizer::clean((string) \App\Support\ShopCatalog::articleField($article->slug, 'body', $article->body)) !!}</div>
</article>
@endsection
