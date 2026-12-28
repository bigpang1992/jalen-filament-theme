<a class="jf-m-account-orderrow" href="{{ route('front.shop.order', ['number' => $row->number]) }}">
    <span class="jf-m-account-orderrow__main">
        <strong dir="ltr">{{ $row->number }}</strong>
        <x-m::badge :tone="\App\Support\FrontPage\AccountOrder::tone($row)">{{ $row->status?->getLabel() }}</x-m::badge>
    </span>
    <x-m::price :value="$row->total_price" />
    <x-m::icon name="next" size="18" class="jf-m-item__go" />
</a>
