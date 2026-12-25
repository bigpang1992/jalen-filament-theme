{{-- FilePond 尚未就绪时的占位：空字段直接显示上传区，已有图片直接出预览，避免「加载中...」。 --}}
@php
    $variant = is_string($variant ?? null) ? $variant : null;
    $files = is_array($files ?? null) ? $files : [];
    $styled = filled($variant);
    $classes = ['jalen-upload-boot'];
    if ($styled) {
        $classes[] = 'jalen-image-upload';
        $classes[] = 'jalen-image-upload--'.$variant;
    } else {
        $classes[] = 'jalen-upload-boot--plain';
    }
@endphp
<div
    class="{{ implode(' ', $classes) }}"
    @if ($styled) data-jalen-upload="{{ $variant }}" @endif
    aria-hidden="true"
>
    @if ($files === [])
        <div class="jalen-upload-boot__drop">
            @if ($styled)
                <span class="jalen-upload-boot__cloud"></span>
                {!! \Jalen\FilamentTheme\ImageUpload::PLACEHOLDER_HTML !!}
            @else
                <span class="jalen-upload-boot__plain-label">将文件拖到这里，或点击选择</span>
            @endif
        </div>
    @else
        <div class="jalen-upload-boot__list">
            @foreach ($files as $file)
                <div class="jalen-upload-boot__card">
                    <img
                        class="jalen-upload-thumb"
                        src="{{ $file['url'] }}"
                        alt="{{ $file['name'] }}"
                        data-jalen-boot-thumb
                    />
                    <p class="jalen-upload-title" title="{{ $file['name'] }}">{{ $file['name'] }}</p>
                </div>
            @endforeach
        </div>
    @endif
</div>
