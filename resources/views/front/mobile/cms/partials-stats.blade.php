@if (($stats ?? []) !== [])
    <section class="jf-m-grid jf-m-cms-stats" aria-label="{{ __('front.cms.stats') }}">
        @foreach ($stats as $stat)
            <div class="jf-m-stat">
                <strong>{{ $stat['value'] }}</strong>
                <span>{{ $stat['label'] }}</span>
            </div>
        @endforeach
    </section>
@endif
