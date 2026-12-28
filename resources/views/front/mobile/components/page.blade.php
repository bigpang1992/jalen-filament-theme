@props(['title' => null, 'lead' => null, 'kicker' => null])
<div {{ $attributes->class('jf-m-page') }}>
    @if ($title)
        <header class="jf-m-pagehead">
            @if ($kicker)<p class="jf-m-kicker">{{ $kicker }}</p>@endif
            <h1>{{ $title }}</h1>
            @if ($lead)<p class="jf-m-lead">{{ $lead }}</p>@endif
        </header>
    @endif
    {!! \App\Support\Feedback\FrontFeedbackPage::SLOT !!}
    {{ $slot }}
</div>
