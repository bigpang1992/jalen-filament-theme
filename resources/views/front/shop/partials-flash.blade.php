@if (session('shop_ok'))
    <p class="jf-mall-flash jf-mall-flash--ok" role="status">{{ session('shop_ok') }}</p>
@endif
@if (session('shop_error'))
    <p class="jf-mall-flash jf-mall-flash--err" role="alert">{{ session('shop_error') }}</p>
@endif
@if ($errors->any())
    <p class="jf-mall-flash jf-mall-flash--err" role="alert">{{ $errors->first() }}</p>
@endif
