@extends('front.mobile.layouts.app')

@section('content')
@include('front.cms.partials-flash', ['feedbackWide' => true])
<div class="jf-m-starter-live">
    @include('front.mobile.templates.previews.shell', [
        'template' => $live,
        'siteName' => $siteName,
        'live' => true,
    ])
</div>
@endsection
