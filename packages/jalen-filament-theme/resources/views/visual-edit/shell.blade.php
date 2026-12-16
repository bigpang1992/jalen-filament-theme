{{--
  前台可视化编辑壳（仅在 VisualEdit::enabled($permission) 时 include）。

  必填：$saveUrl
  可选：$hubUrl、$title、$seo = ['title'=>,'description'=>,'keywords'=>,'titleKey'=>,'descriptionKey'=>,'keywordsKey'=>]

  CSS/JS 必须 @push 到布局 head/scripts，勿在 include 顶层写 <link>/<script>（避免非法 body 资源与 Livewire 多根节点）。
--}}
@php
  $veTitle = $title ?? '页面可视化编辑';
  $veSeo = $seo ?? null;
  $veSeoInit = is_array($veSeo) ? [
    'titleKey' => $veSeo['titleKey'] ?? 'seo_title',
    'descriptionKey' => $veSeo['descriptionKey'] ?? 'seo_description',
    'keywordsKey' => $veSeo['keywordsKey'] ?? 'seo_keywords',
  ] : null;
@endphp

@push('head')
  <link rel="stylesheet" href="{{ \Jalen\FilamentTheme\VisualEdit\VisualEdit::cssUrl() }}" data-jalen-ve="sheet">
@endpush

<div id="jalen-ve-bar" class="jalen-ve-bar">
  <div class="jalen-ve-bar__left">
    <span class="jalen-ve-pill">{{ $veTitle }}</span>
    <span id="jalen-ve-count" class="jalen-ve-count">未修改（点击页面任意虚线文字即可直接改）</span>
  </div>
  <div class="jalen-ve-bar__right">
    @if (is_array($veSeo))
      <button type="button" id="jalen-ve-seo-btn" class="jalen-ve-btn jalen-ve-btn--ghost">SEO 设置</button>
    @endif
    @if (! empty($hubUrl))
      <a href="{{ $hubUrl }}" target="_blank" rel="noopener noreferrer" class="jalen-ve-btn jalen-ve-btn--ghost">后台完整编辑</a>
    @endif
    <button type="button" id="jalen-ve-revert" class="jalen-ve-btn jalen-ve-btn--danger" disabled>撤销全部</button>
    <button type="button" id="jalen-ve-save" class="jalen-ve-btn jalen-ve-btn--save" disabled>保存修改</button>
    <button type="button" id="jalen-ve-exit" class="jalen-ve-btn jalen-ve-btn--ghost">退出编辑</button>
  </div>
</div>

<div id="jalen-ve-tooltip" class="jalen-ve-tooltip"></div>
<div id="jalen-ve-toast" class="jalen-ve-toast"></div>

<div id="jalen-ve-html-modal" class="jalen-ve-modal-backdrop" role="dialog" aria-modal="true">
  <div class="jalen-ve-modal">
    <h3 id="jalen-ve-html-title">编辑段落内容</h3>
    <div class="jalen-ve-field">
      <label for="jalen-ve-html-input">支持纯文本或基础 HTML</label>
      <textarea id="jalen-ve-html-input"></textarea>
    </div>
    <div class="jalen-ve-modal__foot">
      <button type="button" id="jalen-ve-html-cancel" class="jalen-ve-btn jalen-ve-btn--ghost">取消</button>
      <button type="button" id="jalen-ve-html-apply" class="jalen-ve-btn jalen-ve-btn--primary">应用到页面</button>
    </div>
  </div>
</div>

@if (is_array($veSeo))
  <div id="jalen-ve-seo-modal" class="jalen-ve-modal-backdrop" role="dialog" aria-modal="true">
    <div class="jalen-ve-modal">
      <h3>SEO 设置</h3>
      <div class="jalen-ve-field">
        <label for="jalen-ve-seo-title">页面标题</label>
        <input type="text" id="jalen-ve-seo-title" value="{{ $veSeo['title'] ?? '' }}" maxlength="255">
      </div>
      <div class="jalen-ve-field">
        <label for="jalen-ve-seo-desc">页面描述</label>
        <textarea id="jalen-ve-seo-desc" style="min-height:80px">{{ $veSeo['description'] ?? '' }}</textarea>
      </div>
      <div class="jalen-ve-field">
        <label for="jalen-ve-seo-keywords">关键词</label>
        <input type="text" id="jalen-ve-seo-keywords" value="{{ $veSeo['keywords'] ?? '' }}" maxlength="500">
      </div>
      <div class="jalen-ve-modal__foot">
        <button type="button" id="jalen-ve-seo-cancel" class="jalen-ve-btn jalen-ve-btn--ghost">取消</button>
        <button type="button" id="jalen-ve-seo-apply" class="jalen-ve-btn jalen-ve-btn--primary">暂存 SEO 修改</button>
      </div>
    </div>
  </div>
@endif

@push('scripts')
  <script src="{{ \Jalen\FilamentTheme\VisualEdit\VisualEdit::jsUrl() }}"></script>
  <script>
    window.JalenVisualEdit.init({
      saveUrl: @json($saveUrl),
      csrf: @json(csrf_token()),
      seo: @json($veSeoInit),
    });
  </script>
@endpush
