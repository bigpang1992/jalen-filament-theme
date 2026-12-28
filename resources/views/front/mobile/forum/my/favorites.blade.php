@extends('front.mobile.layouts.account')

@section('account')
@include('front.mobile.forum.partials.threads', ['empty' => __('front.forum.empty')])
{{ $threads->links('front.mobile.pagination') }}
@endsection
