<div class="jalen-upload-demo">
    {{ $this->form }}
    <p class="jalen-ui-toolbar__hint">
        @if ($variant === 'gallery')
            拖入多张图片后出现图集卡，可排序；悬停预览或删除。仅表单态，不写入数据库。
        @else
            点击「添加文件」或拖入图片后出现预览卡；悬停可放大或删除。仅表单态，不写入数据库。
        @endif
    </p>
</div>
