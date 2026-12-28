<div class="jf-m-shop-filters">
    @foreach ($filterGroups as $group)
        <section class="jf-m-shop-filters__group">
            <h2>{{ $group['title'] }}</h2>
            @include('front.mobile.shop.browse.filter-options', ['filterTitle' => $group['title'], 'filterOptions' => $group['options']])
            @foreach ($group['children'] as $child)
                <details class="jf-m-shop-filters__sub" @if ($child['open']) open @endif>
                    <summary>{{ $child['title'] }}</summary>
                    @include('front.mobile.shop.browse.filter-options', ['filterTitle' => $child['title'], 'filterOptions' => $child['options']])
                </details>
            @endforeach
        </section>
    @endforeach
</div>
