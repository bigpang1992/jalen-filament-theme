@php
    $phone = $site?->phone;
    $email = $site?->email;
    $rows = array_filter([
        ['phone', __('front.cms.phone'), $phone, \App\Support\FrontPage\ContentCmsPages::telHref($phone), __('front_mobile_content.call'), true],
        ['mail', __('front.cms.email'), $email, \App\Support\FrontPage\ContentCmsPages::mailHref($email), __('front_mobile_content.send_mail'), true],
        ['chat', __('front.cms.wechat'), ($full ?? false) ? $profile?->wechat : null, null, null, true],
        ['pin', __('front.cms.address'), $profile?->t('address'), null, null, false],
        ['clock', __('front.cms.hours'), ($full ?? false) ? $profile?->t('hours') : null, null, null, false],
    ], static fn (array $row): bool => filled($row[2]));
@endphp
@if ($rows !== [])
    <ul class="jf-m-list jf-m-cms-contact">
        @foreach ($rows as [$icon, $label, $value, $href, $action, $ltr])
            <li>
                @if ($href)
                    <a class="jf-m-cms-contact__row" href="{{ $href }}">
                @else
                    <div class="jf-m-cms-contact__row">
                @endif
                    <span class="jf-m-cms-contact__icon"><x-m::icon :name="$icon" size="20" /></span>
                    <span class="jf-m-cms-contact__body">
                        <small>{{ $label }}</small>
                        @if ($ltr)<bdi dir="ltr">{{ $value }}</bdi>@else<span>{{ $value }}</span>@endif
                    </span>
                    @if ($href)<span class="jf-m-cms-contact__action">{{ $action }}</span>@endif
                @if ($href)
                    </a>
                @else
                    </div>
                @endif
            </li>
        @endforeach
    </ul>
@endif
