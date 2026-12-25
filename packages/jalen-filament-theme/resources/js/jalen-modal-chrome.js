/**
 * 后台 Filament 弹窗：标题栏拖拽 + 放大 / 缩小。
 * 拖拽走 transform + rAF 合并指针，避免 mousemove 触发 layout。
 * 放大只加宽并放宽高度上限，短内容保持自身高度，避免整屏留白。
 */
(function () {
    'use strict';

    if (window.__jalenModalChrome) {
        return;
    }
    window.__jalenModalChrome = true;

    var NARROW_PX = 900;
    var KEEP_PX = 56;
    var IGNORE_SEL = 'button, a, input, textarea, select, option, label, summary, [contenteditable="true"], [role="button"], [role="tab"], [role="menuitem"], .fi-icon-btn, .fi-modal-close-btn, .jalen-modal-fs-btn';

    var script = document.currentScript || document.querySelector('script[data-jalen-style="modal-chrome"]');
    var labelFs = (script && script.getAttribute('data-label-fullscreen')) || 'Enlarge';
    var labelRestore = (script && script.getAttribute('data-label-restore')) || 'Shrink';

    var states = typeof WeakMap === 'function' ? new WeakMap() : null;
    var drag = null;
    var enhanceQueued = false;
    var observer = null;

    var ICON_FS = '<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 3.75v4.5m0-4.5h4.5m-4.5 0L9 9M3.75 20.25v-4.5m0 4.5h4.5m-4.5 0L9 15M20.25 3.75h-4.5m4.5 0v4.5m0-4.5L15 9m5.25 11.25h-4.5m4.5 0v-4.5m0 4.5L15 15"/></svg>';
    var ICON_RESTORE = '<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 9H4.5V4.5M15 9h4.5V4.5M9 15H4.5v4.5M15 15h4.5v4.5"/></svg>';

    function getState(win) {
        if (!states) {
            return { tx: 0, ty: 0, fs: false };
        }
        var s = states.get(win);
        if (!s) {
            s = { tx: 0, ty: 0, fs: false };
            states.set(win, s);
        }
        return s;
    }

    function isNarrow() {
        return window.innerWidth < NARROW_PX;
    }

    function skipModal(modal) {
        if (!modal) {
            return true;
        }
        if (modal.classList.contains('fi-modal-slide-over')) {
            return true;
        }
        if (modal.classList.contains('fi-width-screen')) {
            return true;
        }
        if (modal.classList.contains('fi-modal-click-through')) {
            return true;
        }
        return false;
    }

    function isConfirmDialog(win) {
        return !!(win && win.querySelector('.fi-modal-icon-bg, .fi-modal-icon-ctn, .fi-modal-icon'));
    }

    function applyTransform(win, tx, ty) {
        if (tx === 0 && ty === 0) {
            win.style.transform = '';
        } else {
            win.style.transform = 'translate3d(' + tx + 'px,' + ty + 'px,0)';
        }
    }

    function resetWindow(win) {
        if (!win) {
            return;
        }
        var s = getState(win);
        s.tx = 0;
        s.ty = 0;
        s.fs = false;
        win.classList.remove('jalen-modal-moved', 'jalen-modal-dragging', 'jalen-modal-fullscreen');
        win.style.transform = '';
        win.style.willChange = '';
        var btn = win.querySelector('.jalen-modal-fs-btn');
        if (btn) {
            syncFsButton(btn, false);
        }
    }

    function syncFsButton(btn, enlarged) {
        var pressed = enlarged ? 'true' : 'false';
        // 状态没变就不要重写 SVG。MutationObserver 会把 innerHTML 当成页面变化，
        // 每帧重建图标会让真实点击在 mousedown/mouseup 之间丢掉 click。
        if (btn.getAttribute('aria-pressed') === pressed && btn.querySelector('svg')) {
            return;
        }
        btn.setAttribute('aria-pressed', pressed);
        btn.setAttribute('aria-label', enlarged ? labelRestore : labelFs);
        btn.setAttribute('title', enlarged ? labelRestore : labelFs);
        btn.innerHTML = enlarged ? ICON_RESTORE : ICON_FS;
    }

    function ensureHeader(win) {
        var header = win.querySelector(':scope > .fi-modal-header');
        if (header) {
            return header;
        }
        header = document.createElement('div');
        header.className = 'fi-modal-header jalen-modal-chrome-bar';
        win.insertBefore(header, win.firstChild);
        return header;
    }

    function ensureButton(header) {
        var btn = header.querySelector(':scope > .jalen-modal-fs-btn');
        if (btn) {
            return btn;
        }
        btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'jalen-modal-fs-btn';
        var closeBtn = header.querySelector(':scope > .fi-modal-close-btn');
        if (closeBtn) {
            header.insertBefore(btn, closeBtn);
        } else {
            header.appendChild(btn);
        }
        syncFsButton(btn, false);
        return btn;
    }

    function removeButton(header) {
        var btn = header.querySelector(':scope > .jalen-modal-fs-btn');
        if (btn) {
            btn.parentNode.removeChild(btn);
        }
    }

    function enhanceWindow(win) {
        var modal = win.closest('.fi-modal');
        if (skipModal(modal)) {
            return;
        }
        win.classList.add('jalen-modal-chrome');
        var header = ensureHeader(win);
        header.classList.add('jalen-modal-drag-handle');
        if (isConfirmDialog(win)) {
            removeButton(header);
            if (win.classList.contains('jalen-modal-fullscreen')) {
                resetWindow(win);
            }
            return;
        }
        var btn = ensureButton(header);
        syncFsButton(btn, win.classList.contains('jalen-modal-fullscreen'));
    }

    function enhanceAll() {
        var modals = document.getElementsByClassName('fi-modal');
        var i;
        var wins;
        var j;
        var win;
        var modal;
        for (i = 0; i < modals.length; i++) {
            modal = modals[i];
            wins = modal.getElementsByClassName('fi-modal-window');
            for (j = 0; j < wins.length; j++) {
                win = wins[j];
                if (!modal.classList.contains('fi-modal-open')) {
                    if (win.classList.contains('jalen-modal-moved') || win.classList.contains('jalen-modal-fullscreen') || win.classList.contains('jalen-modal-dragging')) {
                        resetWindow(win);
                    }
                    continue;
                }
                enhanceWindow(win);
            }
        }
    }

    function scheduleEnhance() {
        if (enhanceQueued) {
            return;
        }
        enhanceQueued = true;
        requestAnimationFrame(function () {
            enhanceQueued = false;
            enhanceAll();
        });
    }

    function clampMove(originLeft, originTop, winW, winH, dx, dy, vw, vh) {
        var left = originLeft + dx;
        var top = originTop + dy;
        var pad = 8;
        var minLeft;
        var maxLeft;
        var minTop = pad;
        var maxTop = vh - KEEP_PX;
        if (winW + pad * 2 <= vw) {
            minLeft = pad;
            maxLeft = vw - winW - pad;
        } else {
            minLeft = vw - winW - pad;
            maxLeft = pad;
        }
        if (maxTop < minTop) {
            maxTop = minTop;
        }
        if (left < minLeft) {
            left = minLeft;
        } else if (left > maxLeft) {
            left = maxLeft;
        }
        if (top < minTop) {
            top = minTop;
        } else if (top > maxTop) {
            top = maxTop;
        }
        return { dx: left - originLeft, dy: top - originTop };
    }

    function applyDragFrame() {
        if (!drag) {
            return;
        }
        drag.raf = 0;
        var rawDx = drag.nextX - drag.startX;
        var rawDy = drag.nextY - drag.startY;
        var clamped = clampMove(drag.originLeft, drag.originTop, drag.winW, drag.winH, rawDx, rawDy, drag.vw, drag.vh);
        var tx = drag.baseTx + clamped.dx;
        var ty = drag.baseTy + clamped.dy;
        drag.tx = tx;
        drag.ty = ty;
        drag.win.style.transform = 'translate3d(' + tx + 'px,' + ty + 'px,0)';
    }

    function endDrag(e) {
        if (!drag) {
            return;
        }
        if (e && e.pointerId !== drag.pointerId) {
            return;
        }
        if (drag.raf) {
            cancelAnimationFrame(drag.raf);
            applyDragFrame();
        }
        var win = drag.win;
        var handle = drag.handle;
        var s = getState(win);
        s.tx = drag.tx;
        s.ty = drag.ty;
        if (s.tx !== 0 || s.ty !== 0) {
            win.classList.add('jalen-modal-moved');
        } else {
            win.classList.remove('jalen-modal-moved');
            win.style.transform = '';
        }
        win.classList.remove('jalen-modal-dragging');
        win.style.willChange = '';
        try {
            if (handle && handle.hasPointerCapture && handle.hasPointerCapture(drag.pointerId)) {
                handle.releasePointerCapture(drag.pointerId);
            }
        } catch (err) {
            /* 节点可能已被 morph 掉 */
        }
        drag = null;
    }

    function onPointerDown(e) {
        if (e.button !== 0 && e.pointerType === 'mouse') {
            return;
        }
        if (drag) {
            return;
        }
        var target = e.target;
        if (!target || !target.closest) {
            return;
        }
        if (target.closest(IGNORE_SEL)) {
            return;
        }
        var handle = target.closest('.fi-modal-header');
        if (!handle) {
            return;
        }
        var win = handle.closest('.fi-modal-window');
        var modal = handle.closest('.fi-modal');
        if (!win || skipModal(modal) || !modal.classList.contains('fi-modal-open')) {
            return;
        }
        if (win.classList.contains('jalen-modal-fullscreen')) {
            return;
        }
        if (isNarrow()) {
            return;
        }
        enhanceWindow(win);

        var rect = win.getBoundingClientRect();
        var s = getState(win);
        drag = {
            win: win,
            handle: handle,
            pointerId: e.pointerId,
            startX: e.clientX,
            startY: e.clientY,
            nextX: e.clientX,
            nextY: e.clientY,
            originLeft: rect.left,
            originTop: rect.top,
            winW: rect.width,
            winH: rect.height,
            vw: window.innerWidth,
            vh: window.innerHeight,
            baseTx: s.tx,
            baseTy: s.ty,
            tx: s.tx,
            ty: s.ty,
            raf: 0,
        };

        win.classList.add('jalen-modal-dragging');
        win.style.willChange = 'transform';
        try {
            handle.setPointerCapture(e.pointerId);
        } catch (err) {
            /* 部分环境不支持 capture */
        }
        e.preventDefault();
    }

    function onPointerMove(e) {
        if (!drag || e.pointerId !== drag.pointerId) {
            return;
        }
        drag.nextX = e.clientX;
        drag.nextY = e.clientY;
        if (!drag.raf) {
            drag.raf = requestAnimationFrame(applyDragFrame);
        }
    }

    function toggleEnlarge(win) {
        if (!win || isConfirmDialog(win)) {
            return;
        }
        var s = getState(win);
        var btn = win.querySelector('.jalen-modal-fs-btn');
        s.fs = win.classList.contains('jalen-modal-fullscreen');
        if (s.fs) {
            s.fs = false;
            win.classList.remove('jalen-modal-fullscreen');
            applyTransform(win, s.tx, s.ty);
            if (s.tx !== 0 || s.ty !== 0) {
                win.classList.add('jalen-modal-moved');
            } else {
                win.classList.remove('jalen-modal-moved');
            }
            if (btn) {
                syncFsButton(btn, false);
            }
            return;
        }
        if (drag) {
            endDrag(null);
        }
        s.fs = true;
        win.classList.add('jalen-modal-fullscreen');
        win.classList.remove('jalen-modal-dragging');
        win.style.transform = '';
        win.style.willChange = '';
        if (btn) {
            syncFsButton(btn, true);
        }
    }

    function windowFromEvent(e) {
        var target = e.target;
        if (!target || !target.closest) {
            return null;
        }
        var btn = target.closest('.jalen-modal-fs-btn');
        if (btn) {
            return btn.closest('.fi-modal-window');
        }
        return null;
    }

    function onClick(e) {
        var win = windowFromEvent(e);
        if (!win) {
            return;
        }
        e.preventDefault();
        e.stopPropagation();
        toggleEnlarge(win);
    }

    function onDblClick(e) {
        var target = e.target;
        if (!target || !target.closest) {
            return;
        }
        if (target.closest(IGNORE_SEL)) {
            return;
        }
        var handle = target.closest('.fi-modal-header');
        if (!handle) {
            return;
        }
        var win = handle.closest('.fi-modal-window');
        var modal = handle.closest('.fi-modal');
        if (!win || skipModal(modal) || !modal.classList.contains('fi-modal-open') || isConfirmDialog(win)) {
            return;
        }
        e.preventDefault();
        toggleEnlarge(win);
    }

    function onResize() {
        if (drag) {
            endDrag(null);
        }
        if (isNarrow()) {
            var moved = document.querySelectorAll('.fi-modal-window.jalen-modal-moved');
            var i;
            for (i = 0; i < moved.length; i++) {
                if (!moved[i].classList.contains('jalen-modal-fullscreen')) {
                    var s = getState(moved[i]);
                    s.tx = 0;
                    s.ty = 0;
                    moved[i].classList.remove('jalen-modal-moved');
                    moved[i].style.transform = '';
                }
            }
        }
    }

    document.addEventListener('pointerdown', onPointerDown, true);
    document.addEventListener('pointermove', onPointerMove, true);
    document.addEventListener('pointerup', endDrag, true);
    document.addEventListener('pointercancel', endDrag, true);
    document.addEventListener('click', onClick, true);
    document.addEventListener('dblclick', onDblClick, true);
    window.addEventListener('resize', onResize);
    window.addEventListener('open-modal', scheduleEnhance);
    window.addEventListener('close-modal', scheduleEnhance);
    window.addEventListener('close-modal-quietly', scheduleEnhance);

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', scheduleEnhance);
    } else {
        scheduleEnhance();
    }

    observer = new MutationObserver(function (mutations) {
        if (drag) {
            return;
        }
        var i;
        var node;
        for (i = 0; i < mutations.length; i++) {
            node = mutations[i].target;
            if (node && node.nodeType === 1 && node.closest && node.closest('.jalen-modal-fs-btn')) {
                continue;
            }
            if (node && node.parentElement && node.parentElement.closest && node.parentElement.closest('.jalen-modal-fs-btn')) {
                continue;
            }
            scheduleEnhance();
            return;
        }
    });
    observer.observe(document.documentElement, { childList: true, subtree: true, attributes: true, attributeFilter: ['class'] });
})();
