<x-m::section class="jf-m-shop-discussions" :title="__('front.forum.discussions')">
    @include('front.mobile.forum.partials.threads', ['threads' => $discussions ?? collect(), 'withExcerpt' => true])
    <x-m::button variant="soft" block :href="route('front.forum.create', ['product' => $product->id])">
        <x-m::icon name="chat" size="18" />{{ __('front.forum.discuss_product') }}
    </x-m::button>
</x-m::section>
