@if (\App\Support\MarketRegion::shouldShowConsentBanner(request()))
    <aside class="jf-consent" role="dialog" aria-label="{{ __('front.privacy.title') }}">
        <p class="jf-consent__text">{{ __('front.privacy.notice') }}</p>
        <form method="post" action="{{ route('front.privacy.consent') }}" class="jf-consent__actions">
            @csrf
            <button type="submit" name="choice" value="essential" class="jf-consent__btn">{{ __('front.privacy.essential') }}</button>
            <button type="submit" name="choice" value="accepted" class="jf-consent__btn jf-consent__btn--primary">{{ __('front.privacy.accept') }}</button>
        </form>
    </aside>
@endif
