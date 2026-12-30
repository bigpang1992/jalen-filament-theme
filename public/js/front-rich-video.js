/**
 * 富文本视频前台增强（零依赖原生 JS）：
 * - 正文只显示居中预览帧与播放按钮，点击后在弹窗内按横竖屏自适应播放；
 * - 无 JS 时自动保留原生 <video controls playsinline preload="metadata"> 内联播放；
 * - 弹窗打开前校验 src 协议，拒绝 javascript:/vbscript:/data: 等危险伪协议；
 * - 兼容 .jalen-rich-video / .ft-rich-video 及裸 <video>（CMS、商城、移动端、通用富文本）。
 */
(function () {
    'use strict';

    var SELECTOR = [
        '.jf-site-body video',
        '.jf-mall-body video',
        '.jf-m-prose video',
        '.jf-prose video',
        '.jv-article-body--rich video',
        '.ft-rich video',
    ].join(', ');

    var currentScript = document.currentScript;
    var playLabel = (currentScript && currentScript.getAttribute('data-label-play')) || 'Play video';
    var closeLabel = (currentScript && currentScript.getAttribute('data-label-close')) || 'Close video';

    var modal = null;
    var player = null;
    var lastFocus = null;
    var prevBodyOverflow = '';
    var hasScrollLock = false;

    function isSafePlaybackSrc(src) {
        if (!src || typeof src !== 'string') {
            return false;
        }

        var trimmed = src.trim();
        if (!trimmed) {
            return false;
        }

        var compact = trimmed.replace(/[\x00-\x20]+/g, '').toLowerCase();
        if (
            compact.indexOf('javascript:') === 0 ||
            compact.indexOf('vbscript:') === 0 ||
            compact.indexOf('data:') === 0 ||
            compact.indexOf('file:') === 0 ||
            compact.indexOf('//') === 0 ||
            compact.indexOf('/\\') === 0
        ) {
            return false;
        }

        if (trimmed.charAt(0) === '/') {
            return true;
        }

        try {
            var parsed = new URL(trimmed, window.location.origin);
            return parsed.origin === window.location.origin && (parsed.protocol === 'http:' || parsed.protocol === 'https:');
        } catch (err) {
            return false;
        }
    }

    function videoSrc(video) {
        if (video.currentSrc) {
            return video.currentSrc;
        }

        var src = video.getAttribute('src');
        if (src) {
            return src;
        }

        var source = video.querySelector('source');
        return source ? (source.getAttribute('src') || '') : '';
    }

    function setScrollLock(locked) {
        var body = document.body;
        if (!body) {
            return;
        }

        if (locked && !hasScrollLock) {
            prevBodyOverflow = body.style.overflow;
            body.style.overflow = 'hidden';
            hasScrollLock = true;
            return;
        }

        if (!locked && hasScrollLock) {
            body.style.overflow = prevBodyOverflow;
            prevBodyOverflow = '';
            hasScrollLock = false;
        }
    }

    function closeModal() {
        if (!modal || modal.hidden) {
            return;
        }

        if (player) {
            try {
                player.pause();
            } catch (err) {}
            player.removeAttribute('src');
            player.removeAttribute('poster');
            try {
                player.load();
            } catch (err) {}
        }

        modal.hidden = true;
        setScrollLock(false);

        if (lastFocus && typeof lastFocus.focus === 'function') {
            try {
                lastFocus.focus();
            } catch (err) {}
        }
        lastFocus = null;
    }

    function ensureModal() {
        if (modal) {
            return modal;
        }

        modal = document.createElement('div');
        modal.className = 'jf-video-modal';
        modal.hidden = true;
        modal.setAttribute('role', 'dialog');
        modal.setAttribute('aria-modal', 'true');
        modal.setAttribute('aria-label', playLabel);

        var closeBtn = document.createElement('button');
        closeBtn.type = 'button';
        closeBtn.className = 'jf-video-modal__close';
        closeBtn.setAttribute('data-jf-video-close', '');
        closeBtn.setAttribute('aria-label', closeLabel);
        closeBtn.innerHTML = '&times;';

        player = document.createElement('video');
        player.setAttribute('controls', 'controls');
        player.setAttribute('playsinline', 'playsinline');
        player.setAttribute('preload', 'metadata');

        modal.appendChild(closeBtn);
        modal.appendChild(player);
        document.body.appendChild(modal);

        modal.addEventListener('click', function (event) {
            var target = event.target;
            if (target === modal || (target && target.closest && target.closest('[data-jf-video-close]'))) {
                closeModal();
            }
        });

        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape' && modal && !modal.hidden) {
                event.preventDefault();
                closeModal();
            }
        });

        return modal;
    }

    function formatDuration(seconds) {
        if (!isFinite(seconds) || seconds <= 0) {
            return '';
        }

        var total = Math.round(seconds);
        var h = Math.floor(total / 3600);
        var m = Math.floor((total % 3600) / 60);
        var s = total % 60;
        var ss = s < 10 ? '0' + s : '' + s;
        if (h > 0) {
            var mm = m < 10 ? '0' + m : '' + m;
            return h + ':' + mm + ':' + ss;
        }
        return m + ':' + ss;
    }

    function capturePosterDataUrl(video) {
        var attrPoster = video.getAttribute('poster');
        if (attrPoster && isSafePlaybackSrc(attrPoster)) {
            return attrPoster;
        }

        if (!video.videoWidth || !video.videoHeight || video.readyState < 2) {
            return '';
        }

        try {
            var maxDim = 960;
            var scale = Math.min(1, maxDim / Math.max(video.videoWidth, video.videoHeight));
            var canvas = document.createElement('canvas');
            canvas.width = Math.max(1, Math.round(video.videoWidth * scale));
            canvas.height = Math.max(1, Math.round(video.videoHeight * scale));
            var ctx = canvas.getContext('2d');
            if (!ctx) {
                return '';
            }
            ctx.drawImage(video, 0, 0, canvas.width, canvas.height);
            return canvas.toDataURL('image/jpeg', 0.82);
        } catch (err) {
            return '';
        }
    }

    function drawAmbientBackdrop(stage, canvas, video) {
        if (!canvas || !video.videoWidth || !video.videoHeight || video.readyState < 2) {
            return;
        }

        try {
            var ctx = canvas.getContext('2d');
            if (!ctx) {
                return;
            }
            canvas.width = 64;
            canvas.height = 36;
            ctx.drawImage(video, 0, 0, canvas.width, canvas.height);
            stage.classList.add('has-backdrop');
        } catch (err) {}
    }

    function openModal(src, trigger, posterUrl) {
        if (!isSafePlaybackSrc(src)) {
            return;
        }

        ensureModal();
        lastFocus = trigger || document.activeElement;
        if (posterUrl) {
            player.setAttribute('poster', posterUrl);
        } else {
            player.removeAttribute('poster');
        }
        player.src = src;
        modal.hidden = false;
        setScrollLock(true);

        var closeBtn = modal.querySelector('[data-jf-video-close]');
        if (closeBtn && typeof closeBtn.focus === 'function') {
            try {
                closeBtn.focus();
            } catch (err) {}
        }

        try {
            var playPromise = player.play();
            if (playPromise && typeof playPromise.catch === 'function') {
                playPromise.catch(function () {});
            }
        } catch (err) {}
    }

    function markOrient(figure, video) {
        if (!video.videoWidth || !video.videoHeight) {
            return;
        }

        figure.classList.toggle('is-portrait', video.videoHeight > video.videoWidth);
        figure.classList.toggle('is-landscape', video.videoWidth >= video.videoHeight);
    }

    function paintFrame(video) {
        try {
            if (video.readyState >= 1 && !video.getAttribute('poster') && video.currentTime < 0.05) {
                video.currentTime = 0.1;
            }
        } catch (err) {}
    }

    function enhanceVideo(video) {
        if (!video || !video.parentNode) {
            return;
        }
        if (video.closest && video.closest('.jf-video-modal')) {
            return;
        }
        if (video.dataset.jalenRichPreview === '1') {
            return;
        }

        var src = videoSrc(video);
        if (!isSafePlaybackSrc(src)) {
            return;
        }

        var figure = video.closest ? video.closest('figure') : null;
        if (!figure) {
            figure = document.createElement('figure');
            figure.className = 'jalen-rich-video';
            video.parentNode.insertBefore(figure, video);
            figure.appendChild(video);
        } else if (!figure.classList.contains('jalen-rich-video') && !figure.classList.contains('ft-rich-video')) {
            figure.classList.add('jalen-rich-video');
        }

        video.dataset.jalenRichPreview = '1';
        video.classList.add('jf-rich-video-preview');
        video.controls = false;
        video.removeAttribute('controls');
        try {
            video.pause();
        } catch (err) {}
        video.setAttribute('playsinline', 'playsinline');
        video.setAttribute('preload', 'metadata');
        video.setAttribute('tabindex', '-1');
        figure.classList.add('is-preview');

        var stage = document.createElement('div');
        stage.className = 'jf-rich-video__stage';
        video.parentNode.insertBefore(stage, video);

        var backdrop = document.createElement('canvas');
        backdrop.className = 'jf-rich-video__backdrop';
        backdrop.setAttribute('aria-hidden', 'true');
        stage.appendChild(backdrop);

        stage.appendChild(video);

        var eyebrow = document.createElement('span');
        eyebrow.className = 'jf-rich-video__eyebrow';
        eyebrow.setAttribute('aria-hidden', 'true');
        eyebrow.textContent = 'VIDEO';
        stage.appendChild(eyebrow);

        var durationBadge = document.createElement('span');
        durationBadge.className = 'jf-rich-video__duration';
        durationBadge.setAttribute('aria-hidden', 'true');
        durationBadge.hidden = true;
        stage.appendChild(durationBadge);

        var playBtn = document.createElement('button');
        playBtn.type = 'button';
        playBtn.className = 'jf-rich-video__play';
        playBtn.setAttribute('aria-label', playLabel);

        var playIcon = document.createElement('span');
        playIcon.className = 'jf-rich-video__play-icon';
        playIcon.setAttribute('aria-hidden', 'true');

        var playText = document.createElement('span');
        playText.className = 'jf-rich-video__play-label';
        playText.textContent = playLabel;

        playBtn.appendChild(playIcon);
        playBtn.appendChild(playText);
        stage.appendChild(playBtn);

        function syncMeta() {
            markOrient(figure, video);
            var label = formatDuration(video.duration);
            if (label) {
                durationBadge.textContent = label;
                durationBadge.hidden = false;
            }
        }

        function openFromPreview(event) {
            event.preventDefault();
            event.stopPropagation();
            openModal(videoSrc(video), playBtn, capturePosterDataUrl(video));
        }

        playBtn.addEventListener('click', openFromPreview);
        figure.addEventListener('click', function (event) {
            var target = event.target;
            if (target && target.closest && target.closest('figcaption, a')) {
                return;
            }
            openFromPreview(event);
        });

        video.addEventListener('loadedmetadata', syncMeta);
        video.addEventListener('loadeddata', function () {
            paintFrame(video);
            drawAmbientBackdrop(stage, backdrop, video);
        });
        video.addEventListener('seeked', function () {
            try {
                video.pause();
            } catch (err) {}
            drawAmbientBackdrop(stage, backdrop, video);
        });

        syncMeta();
        if (video.readyState >= 2) {
            paintFrame(video);
            drawAmbientBackdrop(stage, backdrop, video);
        }
    }

    function init() {
        var videos = document.querySelectorAll(SELECTOR);
        if (!videos.length) {
            return;
        }

        for (var i = 0; i < videos.length; i++) {
            enhanceVideo(videos[i]);
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
