@extends('front.layouts.app')

@section('content')
@include('front.cms.partials-flash', ['feedbackWide' => true])
<div class="jf-container jf-skin-live">
    @include('front.templates.previews.shell', [
        'template' => $live,
        'siteName' => $siteName,
        'live' => true,
    ])
</div>
@endsection
