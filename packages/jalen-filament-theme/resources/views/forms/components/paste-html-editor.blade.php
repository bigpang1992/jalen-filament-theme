{{-- 粘贴保样式 HTML 编辑器；contenteditable + clipboard HTML --}}
<x-dynamic-component
    :component="$getFieldWrapperView()"
    :field="$field"
>
    <div
        wire:ignore
        class="jalen-paste-html"
        x-data="{
            state: $wire.{{ $applyStateBindingModifiers("\$entangle('{$getStatePath()}')") }},
            syncing: false,
            init() {
                this.$nextTick(() => {
                    this.$refs.ed.innerHTML = this.state || '';
                });
                this.$watch('state', (value) => {
                    if (this.syncing) return;
                    const next = value || '';
                    if (this.$refs.ed.innerHTML !== next) {
                        this.$refs.ed.innerHTML = next;
                    }
                });
            },
            sync() {
                this.syncing = true;
                this.state = this.$refs.ed.innerHTML;
                this.$nextTick(() => { this.syncing = false; });
            },
            extractHtml(raw) {
                if (! raw) return '';
                try {
                    const doc = new DOMParser().parseFromString(raw, 'text/html');
                    doc.querySelectorAll('script,style,link,meta,iframe,object,embed').forEach((n) => n.remove());
                    return doc.body ? doc.body.innerHTML : raw;
                } catch (e) {
                    return raw;
                }
            },
            onPaste(event) {
                event.preventDefault();
                const clip = event.clipboardData || window.clipboardData;
                const html = clip ? clip.getData('text/html') : '';
                const text = clip ? clip.getData('text/plain') : '';
                const insert = html ? this.extractHtml(html) : (text || '').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/\n/g,'<br>');
                if (document.queryCommandSupported && document.queryCommandSupported('insertHTML')) {
                    document.execCommand('insertHTML', false, insert);
                } else {
                    this.$refs.ed.innerHTML = (this.$refs.ed.innerHTML || '') + insert;
                }
                this.sync();
            },
            cmd(name) {
                this.$refs.ed.focus();
                document.execCommand(name, false, null);
                this.sync();
            },
            clearAll() {
                this.$refs.ed.innerHTML = '';
                this.sync();
            }
        }"
        {{ $getExtraAttributeBag() }}
    >
        <div class="jalen-paste-html__bar" role="toolbar" aria-label="格式">
            <button type="button" class="jalen-paste-html__btn" @click="cmd('bold')" title="加粗">B</button>
            <button type="button" class="jalen-paste-html__btn" @click="cmd('italic')" title="斜体"><em>I</em></button>
            <button type="button" class="jalen-paste-html__btn" @click="cmd('underline')" title="下划线"><span style="text-decoration:underline">U</span></button>
            <button type="button" class="jalen-paste-html__btn" @click="cmd('insertUnorderedList')" title="无序列表">• 列表</button>
            <button type="button" class="jalen-paste-html__btn" @click="cmd('insertOrderedList')" title="有序列表">1. 列表</button>
            <button type="button" class="jalen-paste-html__btn jalen-paste-html__btn--muted" @click="clearAll()" title="清空">清空</button>
            <span class="jalen-paste-html__hint">直接 Ctrl+V 粘贴文档/网页表格，样式会尽量保留</span>
        </div>
        <div
            x-ref="ed"
            class="jalen-paste-html__editor"
            contenteditable="true"
            role="textbox"
            aria-multiline="true"
            @paste="onPaste($event)"
            @input="sync()"
            @blur="sync()"
        ></div>
    </div>
</x-dynamic-component>
