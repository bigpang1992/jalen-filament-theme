{{-- 后台通用图片预览层：点击 FilePond 缩略图或表格图片，弹出大图并支持上一张/下一张。 --}}
<div id="admin-image-lightbox" class="ail" hidden role="dialog" aria-modal="true" aria-label="图片预览">
    <div class="ail-backdrop" data-ail-close></div>
    <div class="ail-shell">
        <button type="button" class="ail-close" data-ail-close aria-label="关闭预览">×</button>
        <button type="button" class="ail-nav ail-prev" data-ail-prev aria-label="上一张">‹</button>
        <figure class="ail-stage">
            <img class="ail-image" src="" alt="" />
            <figcaption class="ail-caption"></figcaption>
        </figure>
        <button type="button" class="ail-nav ail-next" data-ail-next aria-label="下一张">›</button>
        <div class="ail-counter" aria-live="polite"></div>
    </div>
</div>

{{-- Dcat 风格：删除图片前二次确认 --}}
<div id="jalen-upload-confirm" class="juc" hidden role="alertdialog" aria-modal="true" aria-labelledby="jalen-upload-confirm-title" aria-describedby="jalen-upload-confirm-desc">
    <div class="juc-backdrop" data-juc-cancel></div>
    <div class="juc-dialog">
        <div class="juc-title" id="jalen-upload-confirm-title">确认删除？</div>
        <p class="juc-body" id="jalen-upload-confirm-desc">将从预览中移除该图片。只有点击保存提交表单后，才会真正删除服务器上的文件。</p>
        <div class="juc-actions">
            <button type="button" class="juc-btn juc-btn--ghost" data-juc-cancel>取消</button>
            <button type="button" class="juc-btn juc-btn--danger" data-juc-ok>删除</button>
        </div>
    </div>
</div>

<style>
    .ail[hidden] { display: none; }

    .ail {
        position: fixed;
        inset: 0;
        z-index: 99999;
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 24px;
    }

    .ail-backdrop {
        position: absolute;
        inset: 0;
        background: rgb(12 13 16 / 0.78);
        backdrop-filter: blur(6px);
        -webkit-backdrop-filter: blur(6px);
    }

    .ail-shell {
        position: relative;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 12px;
        max-width: 100%;
        max-height: 100%;
    }

    .ail-stage {
        margin: 0;
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: 10px;
        max-width: 100%;
    }

    .ail-image {
        display: block;
        max-width: min(88vw, 1400px);
        max-height: 78vh;
        width: auto;
        height: auto;
        object-fit: contain;
        border-radius: 10px;
        background: #ffffff;
        box-shadow: 0 24px 70px -24px rgb(0 0 0 / 0.75);
    }

    .ail-caption {
        max-width: min(88vw, 1400px);
        color: #e8e9ed;
        font-size: 12px;
        line-height: 1.4;
        text-align: center;
        overflow-wrap: anywhere;
    }

    .ail-close,
    .ail-nav {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex: none;
        border: 1px solid rgb(255 255 255 / 0.24);
        background: rgb(255 255 255 / 0.1);
        color: #fff;
        cursor: pointer;
        transition: background-color 140ms ease, border-color 140ms ease;
    }

    .ail-close:hover,
    .ail-nav:hover:not(:disabled) {
        background: rgb(255 255 255 / 0.2);
        border-color: rgb(255 255 255 / 0.45);
    }

    .ail-close:focus-visible,
    .ail-nav:focus-visible {
        outline: 2px solid #e8bc66;
        outline-offset: 2px;
    }

    .ail-close {
        position: absolute;
        top: -18px;
        right: -18px;
        width: 36px;
        height: 36px;
        border-radius: 50%;
        font-size: 24px;
        line-height: 1;
    }

    .ail-nav {
        width: 42px;
        height: 42px;
        border-radius: 50%;
        font-size: 28px;
        line-height: 1;
    }

    .ail-nav:disabled {
        opacity: 0.35;
        cursor: default;
    }

    .ail-counter {
        position: absolute;
        bottom: -22px;
        left: 50%;
        transform: translateX(-50%);
        color: rgb(255 255 255 / 0.75);
        font-size: 12px;
        font-variant-numeric: tabular-nums;
        white-space: nowrap;
    }

    .fi-fo-file-upload .filepond--image-preview,
    .fi-fo-file-upload .filepond--image-preview-wrapper {
        background: #ffffff;
    }

    .fi-fo-file-upload .filepond--image-preview,
    .fi-fo-file-upload .filepond--image-preview-wrapper,
    .fi-ta-cell img,
    .fi-ta-image img {
        cursor: zoom-in;
    }

    /* 悬停条样式已迁入 jalen-style.css（Dcat .file-panel） */
    @media (max-width: 640px) {
        .ail { padding: 12px; }
        .ail-shell { gap: 6px; }
        .ail-nav { width: 34px; height: 34px; font-size: 22px; }
        .ail-close { top: -12px; right: -12px; width: 32px; height: 32px; }
        .ail-image { max-width: 82vw; max-height: 74vh; }
    }

    .juc[hidden] { display: none; }

    .juc {
        position: fixed;
        inset: 0;
        z-index: 100000;
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 20px;
    }

    .juc-backdrop {
        position: absolute;
        inset: 0;
        background: rgb(12 13 16 / 0.55);
        backdrop-filter: blur(3px);
        -webkit-backdrop-filter: blur(3px);
    }

    .juc-dialog {
        position: relative;
        width: min(92vw, 22rem);
        padding: 1.15rem 1.2rem 1rem;
        border: 1px solid var(--jalen-line, #e5e7eb);
        border-radius: 8px;
        background: #fff;
        box-shadow: 0 18px 48px -20px rgb(0 0 0 / 0.45);
        color: var(--jalen-graphite, #1f2937);
    }

    .juc-title {
        margin: 0;
        font-size: 1rem;
        font-weight: 700;
        line-height: 1.35;
    }

    .juc-body {
        margin: 0.55rem 0 0;
        font-size: 0.875rem;
        line-height: 1.5;
        color: var(--jalen-muted, #6b7280);
    }

    .juc-actions {
        display: flex;
        justify-content: flex-end;
        gap: 0.55rem;
        margin-top: 1.1rem;
    }

    .juc-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-width: 4.5rem;
        padding: 0.4rem 0.9rem;
        border: 1px solid transparent;
        border-radius: 4px;
        font-size: 0.875rem;
        font-weight: 600;
        line-height: 1.3;
        cursor: pointer;
    }

    .juc-btn--ghost {
        border-color: var(--jalen-line, #d1d5db);
        background: #fff;
        color: var(--jalen-graphite, #374151);
    }

    .juc-btn--ghost:hover {
        background: #f3f4f6;
    }

    .juc-btn--danger {
        background: #ea5455;
        color: #fff;
    }

    .juc-btn--danger:hover {
        background: #d63333;
    }

    .juc-btn:focus-visible {
        outline: 2px solid var(--jalen-teal-500, #4b7bec);
        outline-offset: 2px;
    }

    .dark .juc-dialog {
        border-color: var(--jalen-dark-line, #2f3340);
        background: var(--jalen-dark-elevated, #1c1f2a);
        color: var(--jalen-dark-text, #e8e9ed);
        box-shadow: 0 18px 48px -16px rgb(0 0 0 / 0.7);
    }

    .dark .juc-body {
        color: var(--jalen-dark-muted, #9ca3af);
    }

    .dark .juc-btn--ghost {
        border-color: var(--jalen-dark-line, #3a3f4e);
        background: transparent;
        color: var(--jalen-dark-text, #e8e9ed);
    }

    .dark .juc-btn--ghost:hover {
        background: rgba(255, 255, 255, 0.06);
    }
</style>

<script>
    (() => {
        const root = document.getElementById('admin-image-lightbox')
        if (!root) {
            return
        }

        const image = root.querySelector('.ail-image')
        const caption = root.querySelector('.ail-caption')
        const counter = root.querySelector('.ail-counter')
        const prevButton = root.querySelector('[data-ail-prev]')
        const nextButton = root.querySelector('[data-ail-next]')
        const closeButton = root.querySelector('[data-ail-close]:not(.ail-backdrop)')
        const objectUrls = new WeakMap()

        let gallery = []
        let current = 0
        let lastTrigger = null
        let previousOverflow = ''

        const alpineData = (el) => {
            if (window.Alpine && typeof window.Alpine.$data === 'function') {
                try {
                    return window.Alpine.$data(el)
                } catch (e) {
                    // fall through
                }
            }

            return (el._x_dataStack || [])[0] || null
        }

        const asStringUrl = (value) => {
            if (typeof value !== 'string') {
                return ''
            }

            const url = value.trim()
            if (url === '' || url === 'null' || url === 'undefined') {
                return ''
            }

            return url
        }

        const blobUrlFor = (fileItem, blob) => {
            if (!(blob instanceof Blob)) {
                return ''
            }

            let cached = objectUrls.get(fileItem)
            if (!cached) {
                cached = URL.createObjectURL(blob)
                objectUrls.set(fileItem, cached)
            }

            return cached
        }

        const canvasUrl = (previewEl) => {
            const canvas = previewEl?.querySelector?.('canvas')
            if (!canvas || typeof canvas.toDataURL !== 'function') {
                return ''
            }

            try {
                return canvas.toDataURL('image/jpeg', 0.92)
            } catch (e) {
                return ''
            }
        }

        /**
         * 解析 FilePond 文件可预览 URL。
         * 新建刚上传时 source 常是 File/Blob（非字符串），旧逻辑会跳过 → 点图无预览。
         */
        const resolveFileUrl = (fileItem, previewEl) => {
            if (!fileItem) {
                return ''
            }

            const meta = typeof fileItem.getMetadata === 'function'
                ? fileItem.getMetadata() || {}
                : {}

            return asStringUrl(meta.openableUrl)
                || asStringUrl(meta.downloadableUrl)
                || asStringUrl(fileItem.source)
                || blobUrlFor(fileItem, fileItem.file)
                || blobUrlFor(fileItem, fileItem.source instanceof Blob ? fileItem.source : null)
                || canvasUrl(previewEl)
        }

        const collect = () => {
            const result = []

            document.querySelectorAll('.fi-fo-file-upload').forEach((field) => {
                const data = alpineData(field)
                const pond = data && data.pond
                // FilePond 实例要用 getFiles()；直接读 .files 在部分状态下是空数组
                const files = pond && typeof pond.getFiles === 'function'
                    ? pond.getFiles()
                    : []
                const previews = field.querySelectorAll('.filepond--image-preview-wrapper, .filepond--image-preview')

                files.forEach((file, index) => {
                    const item = field.querySelectorAll('.filepond--item')[index] || null
                    const preview = previews[index] || null
                    const thumb = item?.querySelector?.('.jalen-upload-thumb') || null
                    const url = resolveFileUrl(file, preview)
                        || asStringUrl(thumb?.currentSrc || thumb?.getAttribute('src'))
                    if (!url) {
                        return
                    }

                    result.push({
                        url,
                        name: file.filename || file.file?.name || url.split('/').pop() || '',
                        trigger: thumb || preview || field,
                        fileId: file.id || null,
                    })
                })
            })

            document.querySelectorAll('.fi-ta-cell img, .fi-ta-image img').forEach((img) => {
                if (!img.getAttribute('src')) {
                    return
                }

                result.push({
                    url: img.currentSrc || img.src,
                    name: img.getAttribute('alt') || '',
                    trigger: img,
                    fileId: null,
                })
            })

            return result
        }

        const render = () => {
            const item = gallery[current]
            if (!item) {
                return
            }

            image.src = item.url
            image.alt = item.name
            caption.textContent = item.name
            counter.textContent = gallery.length > 1
                ? `${current + 1} / ${gallery.length}`
                : ''
            prevButton.disabled = gallery.length < 2
            nextButton.disabled = gallery.length < 2
        }

        const open = (index, trigger) => {
            gallery = collect()
            if (!gallery.length) {
                return
            }

            current = Math.max(0, Math.min(index, gallery.length - 1))
            lastTrigger = trigger || gallery[current].trigger || null
            previousOverflow = document.body.style.overflow
            document.body.style.overflow = 'hidden'
            root.hidden = false
            render()
            closeButton.focus()
        }

        const openFromTrigger = (trigger) => {
            if (!trigger) {
                return false
            }

            gallery = collect()
            let index = gallery.findIndex((item) => item.trigger === trigger)

            if (index < 0) {
                const itemEl = trigger.closest?.('.filepond--item')
                const fileId = itemEl?.id?.replace(/^filepond--item-/, '') || null
                if (fileId) {
                    index = gallery.findIndex((item) => item.fileId === fileId)
                }
            }

            if (index < 0 && gallery.length === 1) {
                index = 0
            }

            if (index < 0) {
                return false
            }

            open(index, trigger)
            return true
        }

        const close = () => {
            if (root.hidden) {
                return
            }

            root.hidden = true
            image.removeAttribute('src')
            document.body.style.overflow = previousOverflow
            if (lastTrigger && typeof lastTrigger.focus === 'function') {
                lastTrigger.focus()
            }
            lastTrigger = null
        }

        const move = (step) => {
            if (gallery.length < 2) {
                return
            }

            current = (current + step + gallery.length) % gallery.length
            render()
        }

        /* Dcat file-panel：预览用放大镜，删除用垃圾桶 */
        const searchSvg = () => (
            '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'
            + '<circle cx="11" cy="11" r="6.5"/>'
            + '<path d="M16.5 16.5 21 21"/>'
            + '</svg>'
        )

        const trashSvg = () => (
            '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'
            + '<path d="M4 7h16"/>'
            + '<path d="M10 11v6"/>'
            + '<path d="M14 11v6"/>'
            + '<path d="M6 7l1 12a2 2 0 0 0 2 2h6a2 2 0 0 0 2-2l1-12"/>'
            + '<path d="M9 7V5a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2"/>'
            + '</svg>'
        )

        const ensureActionPanel = (item) => {
            let panel = item.querySelector('.jalen-upload-actions')
            if (!panel) {
                panel = document.createElement('div')
                panel.className = 'jalen-upload-actions'
                item.appendChild(panel)
            }

            if (!panel.querySelector('[data-jalen-preview]')) {
                const previewBtn = document.createElement('button')
                previewBtn.type = 'button'
                previewBtn.className = 'jalen-upload-actions__btn'
                previewBtn.setAttribute('data-jalen-preview', '')
                previewBtn.title = '预览'
                previewBtn.setAttribute('aria-label', '预览')
                previewBtn.innerHTML = searchSvg()
                panel.appendChild(previewBtn)
            }

            if (!panel.querySelector('[data-jalen-remove]')) {
                const removeBtn = document.createElement('button')
                removeBtn.type = 'button'
                removeBtn.className = 'jalen-upload-actions__btn jalen-upload-actions__btn--danger'
                removeBtn.setAttribute('data-jalen-remove', '')
                removeBtn.title = '删除'
                removeBtn.setAttribute('aria-label', '删除')
                removeBtn.innerHTML = trashSvg()
                panel.appendChild(removeBtn)
            }

            return panel
        }

        const ensureProgress = (item) => {
            let bar = item.querySelector('.jalen-upload-progress')
            if (!bar) {
                bar = document.createElement('div')
                bar.className = 'jalen-upload-progress'
                bar.innerHTML = '<span></span>'
                item.appendChild(bar)
            }

            return bar
        }

        const ensureTitle = (item, name) => {
            let title = item.querySelector('.jalen-upload-title')
            if (!name) {
                if (title) {
                    title.remove()
                }
                return null
            }

            if (!title) {
                title = document.createElement('p')
                title.className = 'jalen-upload-title'
                item.appendChild(title)
            }

            if (title.textContent !== name) {
                title.textContent = name
                title.title = name
            }

            return title
        }

        const fileProgress = (file) => {
            if (!file) {
                return 0
            }

            // FilePond FileStatus：PROCESSING / LOADING 时可读 progress
            const status = file.status
            if (typeof file.getMetadata === 'function') {
                const meta = file.getMetadata() || {}
                if (typeof meta.progress === 'number') {
                    return Math.max(0, Math.min(1, meta.progress))
                }
            }

            // 部分版本挂在 file.serverId / 内部；尽力读常见字段
            if (typeof file.progress === 'number') {
                return Math.max(0, Math.min(1, file.progress))
            }

            // 处理中但无具体值：给不确定进度视觉（先 35%）
            if (status === 3 || status === 5 || status === 9) {
                return 0.35
            }

            return 1
        }

        /**
         * Dcat filelist 卡片：真实 <img> + 文件名 + 进度 + 悬停条（预览 / 删除）。
         */
        const ensureDcatThumbs = () => {
            document.querySelectorAll('.jalen-image-upload').forEach((field) => {
                const data = alpineData(field)
                const pond = data && data.pond
                const files = pond && typeof pond.getFiles === 'function'
                    ? pond.getFiles()
                    : []

                field.querySelectorAll('.filepond--item').forEach((item, index) => {
                    const file = files[index]
                    if (!file) {
                        return
                    }

                    const name = file.filename || file.file?.name || ''
                    const url = resolveFileUrl(
                        file,
                        item.querySelector('.filepond--image-preview-wrapper, .filepond--image-preview'),
                    )

                    // 上传中也可能尚无 URL；仍挂进度条与操作区
                    const progressBar = ensureProgress(item)
                    const fill = progressBar.querySelector('span')
                    if (fill) {
                        const pct = Math.round(fileProgress(file) * 100)
                        fill.style.width = pct + '%'
                    }

                    ensureTitle(item, name)
                    ensureActionPanel(item)

                    const itemState = item.getAttribute('data-filepond-item-state') || ''
                    const loadFailed = /error|invalid/.test(itemState)
                    if (!item.dataset.jalenLoadStarted) {
                        item.dataset.jalenLoadStarted = String(Date.now())
                    }
                    const loadTimedOut = Date.now() - Number(item.dataset.jalenLoadStarted) > 8000
                    const missing = !url && (loadFailed || loadTimedOut)

                    if (!url && !missing) {
                        if (!item.dataset.jalenLoadWatch) {
                            item.dataset.jalenLoadWatch = '1'
                            setTimeout(scheduleThumbs, 8100)
                        }
                        return
                    }

                    let thumb = item.querySelector('.jalen-upload-thumb')
                    if (!thumb) {
                        thumb = document.createElement('img')
                        thumb.className = 'jalen-upload-thumb'
                        thumb.decoding = 'async'
                        item.insertBefore(thumb, item.firstChild)
                    }
                    bindThumbFallback(thumb)

                    if (thumb.getAttribute('alt') !== name) {
                        thumb.alt = name
                    }

                    if (missing) {
                        thumb.classList.add('jalen-upload-thumb--missing')
                        thumb.removeAttribute('src')
                        return
                    }

                    if (thumb.getAttribute('src') !== url) {
                        thumb.classList.remove('jalen-upload-thumb--missing')
                        thumb.src = url
                    }
                })
            })
        }

        const removePondItem = (item) => {
            if (!item) {
                return
            }

            const nativeRemove = item.querySelector('.filepond--action-remove-item')
            if (nativeRemove && !nativeRemove.disabled) {
                nativeRemove.click()
                return
            }

            const field = item.closest('.jalen-image-upload')
            const data = alpineData(field)
            const pond = data && data.pond
            if (!pond || typeof pond.removeFile !== 'function') {
                return
            }

            const files = typeof pond.getFiles === 'function' ? pond.getFiles() : []
            const index = Array.prototype.indexOf.call(
                field.querySelectorAll('.filepond--item'),
                item,
            )
            const file = files[index]
            if (file) {
                pond.removeFile(file.id)
            }
        }

        const confirmRoot = document.getElementById('jalen-upload-confirm')
        let pendingRemoveItem = null
        let confirmLastFocus = null

        const closeConfirm = () => {
            if (!confirmRoot || confirmRoot.hidden) {
                pendingRemoveItem = null
                return
            }

            confirmRoot.hidden = true
            pendingRemoveItem = null
            if (confirmLastFocus && typeof confirmLastFocus.focus === 'function') {
                confirmLastFocus.focus()
            }
            confirmLastFocus = null
        }

        const openConfirm = (item, trigger) => {
            if (!confirmRoot || !item) {
                return
            }

            pendingRemoveItem = item
            confirmLastFocus = trigger || document.activeElement
            confirmRoot.hidden = false
            const okBtn = confirmRoot.querySelector('[data-juc-ok]')
            if (okBtn && typeof okBtn.focus === 'function') {
                okBtn.focus()
            }
        }

        document.addEventListener('click', (event) => {
            if (event.target.closest('[data-juc-cancel]')) {
                event.preventDefault()
                closeConfirm()
                return
            }

            if (event.target.closest('[data-juc-ok]')) {
                event.preventDefault()
                const item = pendingRemoveItem
                closeConfirm()
                removePondItem(item)
                return
            }

            if (event.target.closest('[data-ail-close]')) {
                close()
                return
            }

            if (event.target.closest('[data-ail-prev]')) {
                move(-1)
                return
            }

            if (event.target.closest('[data-ail-next]')) {
                move(1)
                return
            }

            const previewBtn = event.target.closest('[data-jalen-preview]')
            if (previewBtn) {
                const item = previewBtn.closest('.filepond--item')
                const thumb = item?.querySelector('.jalen-upload-thumb, .filepond--image-preview-wrapper, .filepond--image-preview')
                event.preventDefault()
                event.stopPropagation()
                openFromTrigger(thumb || item)
                return
            }

            const removeBtn = event.target.closest('[data-jalen-remove]')
            if (removeBtn) {
                event.preventDefault()
                event.stopPropagation()
                openConfirm(removeBtn.closest('.filepond--item'), removeBtn)
                return
            }

            // 点编辑/删除/打开外链等操作按钮时不抢预览
            if (event.target.closest('.filepond--file-action-button, .filepond--action-edit-item, a.filepond--open-icon, a.filepond--download-icon, .jalen-upload-actions')) {
                return
            }

            const thumb = event.target.closest('.jalen-upload-thumb')
            const preview = event.target.closest('.filepond--image-preview-wrapper, .filepond--image-preview')
            const tableImage = event.target.closest('.fi-ta-cell img, .fi-ta-image img')
            const trigger = thumb || preview || tableImage
            if (!trigger) {
                return
            }

            if (!openFromTrigger(trigger)) {
                return
            }

            event.preventDefault()
            event.stopPropagation()
        })

        document.addEventListener('keydown', (event) => {
            if (confirmRoot && !confirmRoot.hidden) {
                if (event.key === 'Escape') {
                    event.preventDefault()
                    closeConfirm()
                }
                return
            }

            if (root.hidden) {
                return
            }

            if (event.key === 'Escape') {
                event.preventDefault()
                close()
            } else if (event.key === 'ArrowLeft') {
                event.preventDefault()
                move(-1)
            } else if (event.key === 'ArrowRight') {
                event.preventDefault()
                move(1)
            }
        })

        const bindThumbFallback = (img) => {
            if (!(img instanceof HTMLImageElement) || img.dataset.jalenThumbBound === '1') {
                return
            }

            img.dataset.jalenThumbBound = '1'
            img.addEventListener('error', () => {
                img.classList.add('jalen-upload-thumb--missing')
                img.removeAttribute('src')
            })
        }

        const bindBootThumbs = () => {
            document.querySelectorAll('[data-jalen-boot-thumb]').forEach(bindThumbFallback)
        }

        let scheduled = false
        const scheduleThumbs = () => {
            if (scheduled) {
                return
            }
            scheduled = true
            requestAnimationFrame(() => {
                scheduled = false
                bindBootThumbs()
                ensureDcatThumbs()
                bindPondProgress()
            })
        }

        const boundPonds = new WeakSet()
        const bindPondProgress = () => {
            document.querySelectorAll('.jalen-image-upload').forEach((field) => {
                const data = alpineData(field)
                const pond = data && data.pond
                if (!pond || boundPonds.has(pond)) {
                    return
                }
                boundPonds.add(pond)
                ;['addfile', 'processfile', 'processfileprogress', 'processfilestart', 'processfileabort', 'removefile', 'updatefiles'].forEach((evt) => {
                    try {
                        pond.on(evt, scheduleThumbs)
                    } catch (e) {
                        // ignore
                    }
                })
            })
        }

        const observer = new MutationObserver(scheduleThumbs)
        observer.observe(document.body, { childList: true, subtree: true, attributes: true, attributeFilter: ['data-filepond-item-state'] })
        document.addEventListener('livewire:navigated', scheduleThumbs)
        document.addEventListener('livewire:update', scheduleThumbs)
        bindBootThumbs()
        ensureDcatThumbs()
        bindPondProgress()
    })()
</script>
