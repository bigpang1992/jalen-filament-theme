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
         * 瑙ｆ瀽 FilePond 鏂囦欢鍙瑙?URL銆?
         * 鏂板缓鍒氫笂浼犳椂 source 甯告槸 File/Blob锛堥潪瀛楃涓诧級锛屾棫閫昏緫浼氳烦杩?鈫?鐐瑰浘鏃犻瑙堛€?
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
                // FilePond 瀹炰緥瑕佺敤 getFiles()锛涚洿鎺ヨ .files 鍦ㄩ儴鍒嗙姸鎬佷笅鏄┖鏁扮粍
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

        /* Dcat file-panel锛氶瑙堢敤鏀惧ぇ闀滐紝鍒犻櫎鐢ㄥ瀮鍦炬《 */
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
                previewBtn.title = '棰勮'
                previewBtn.setAttribute('aria-label', '棰勮')
                previewBtn.innerHTML = searchSvg()
                panel.appendChild(previewBtn)
            }

            if (!panel.querySelector('[data-jalen-remove]')) {
                const removeBtn = document.createElement('button')
                removeBtn.type = 'button'
                removeBtn.className = 'jalen-upload-actions__btn jalen-upload-actions__btn--danger'
                removeBtn.setAttribute('data-jalen-remove', '')
                removeBtn.title = '鍒犻櫎'
                removeBtn.setAttribute('aria-label', '鍒犻櫎')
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

            // FilePond FileStatus锛歅ROCESSING / LOADING 鏃跺彲璇?progress
            const status = file.status
            if (typeof file.getMetadata === 'function') {
                const meta = file.getMetadata() || {}
                if (typeof meta.progress === 'number') {
                    return Math.max(0, Math.min(1, meta.progress))
                }
            }

            // 閮ㄥ垎鐗堟湰鎸傚湪 file.serverId / 鍐呴儴锛涘敖鍔涜甯歌瀛楁
            if (typeof file.progress === 'number') {
                return Math.max(0, Math.min(1, file.progress))
            }

            // 澶勭悊涓絾鏃犲叿浣撳€硷細缁欎笉纭畾杩涘害瑙嗚锛堝厛 35%锛?
            if (status === 3 || status === 5 || status === 9) {
                return 0.35
            }

            return 1
        }

        /**
         * Dcat filelist 鍗＄墖锛氱湡瀹?<img> + 鏂囦欢鍚?+ 杩涘害 + 鎮仠鏉★紙棰勮 / 鍒犻櫎锛夈€?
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

                    // 涓婁紶涓篃鍙兘灏氭棤 URL锛涗粛鎸傝繘搴︽潯涓庢搷浣滃尯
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

            // 鐐圭紪杈?鍒犻櫎/鎵撳紑澶栭摼绛夋搷浣滄寜閽椂涓嶆姠棰勮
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
