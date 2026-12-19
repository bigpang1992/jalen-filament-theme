@if (session('cms_ok'))
    <p class="jf-site-flash" role="status">{{ session('cms_ok') }}</p>
@endif
@if (session('landing_ok'))
    <p class="jf-site-flash" role="status">{{ session('landing_ok') }}</p>
@endif
