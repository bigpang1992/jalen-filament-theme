@extends('front.forum.my.layout')

@section('account')
@include('front.forum.partials.threads', ['empty' => __('front.forum.empty')])
<div class="jf-forum-pager">{{ $threads->links() }}</div>
@endsection
