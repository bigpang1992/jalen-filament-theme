@php
    use App\Support\Mobile\FrontDevice;
    use App\Support\Mobile\FrontView;
@endphp
@if (FrontDevice::isActive() && ! FrontView::isFallback())
    <form class="jf-view-mode" method="post" action="{{ route('front.view-mode') }}">
        @csrf
        <input type="hidden" name="mode" value="{{ $mode }}">
        <input type="hidden" name="return" value="{{ FrontDevice::currentPath(request()) }}">
        <button type="submit">{{ __('front_mobile.view_'.$mode) }}</button>
    </form>
@endif
