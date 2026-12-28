@php
    use App\Support\ShopCatalog;
    $cover = ($withCover ?? true) ? \App\Support\ShopPlaceholder::article($article->slug) : null;
    $excerptText = ($withExcerpt ?? true) && $article->excerpt ? ShopCatalog::articleField($article->slug, 'excerpt', $article->excerpt) : null;
@endphp
<x-m::list-item class="jf-m-shop-article-item" :href="route($routeName, ['slug' => $article->slug])" :title="ShopCatalog::articleField($article->slug, 'title', $article->title)" :meta="$excerptText" :image="$cover" />
