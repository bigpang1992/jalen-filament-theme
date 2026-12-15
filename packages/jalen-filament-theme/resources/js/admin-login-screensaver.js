/**
 * 登录页背景：Windows 经典屏保式撞边反弹 + 换色。
 * 仅在存在 .admin-login-jalen 时启动；尊重 prefers-reduced-motion。
 */
(function () {
    'use strict';

    var CANVAS_ID = 'jalen-login-screensaver';
    var COLORS = [
        '#5c6bc6', '#7886d2', '#3054EB', '#a2b3ff',
        '#85FFBD', '#81c995', '#26a69a', '#4dd0e1',
        '#ff8a65', '#ffb74d', '#f06292', '#ba68c8',
        '#7986cb', '#64b5f6', '#4db6ac', '#aed581',
    ];

    function pickColor(exclude) {
        var next = COLORS[Math.floor(Math.random() * COLORS.length)];
        if (exclude && COLORS.length > 1) {
            var guard = 0;
            while (next === exclude && guard < 8) {
                next = COLORS[Math.floor(Math.random() * COLORS.length)];
                guard += 1;
            }
        }
        return next;
    }

    function rand(min, max) {
        return min + Math.random() * (max - min);
    }

    function createShape(w, h) {
        var kinds = [
            'circle', 'rect', 'triangle', 'capsule',
            'diamond', 'star', 'hexagon', 'ring',
            'cross', 'pentagon', 'oval', 'arc',
        ];
        var kind = kinds[Math.floor(Math.random() * kinds.length)];
        var size = rand(48, 140);
        var speed = rand(0.22, 0.55);
        var angle = rand(0, Math.PI * 2);
        var vx = Math.cos(angle) * speed;
        var vy = Math.sin(angle) * speed;
        if (Math.abs(vx) < 0.12) vx = (vx < 0 ? -1 : 1) * 0.18;
        if (Math.abs(vy) < 0.12) vy = (vy < 0 ? -1 : 1) * 0.18;

        var width = size;
        var height = size;
        if (kind === 'capsule') {
            width = size * 1.35;
            height = size * 0.72;
        } else if (kind === 'rect') {
            height = size * rand(0.75, 1.15);
        } else if (kind === 'oval') {
            width = size * 1.25;
            height = size * 0.7;
        } else if (kind === 'cross') {
            width = size * 0.95;
            height = size * 0.95;
        }

        return {
            kind: kind,
            x: rand(size, Math.max(size + 1, w - size)),
            y: rand(size, Math.max(size + 1, h - size)),
            w: width,
            h: height,
            r: kind === 'rect' ? rand(12, 36) : size * 0.5,
            vx: vx,
            vy: vy,
            rot: rand(0, Math.PI * 2),
            spin: rand(-0.004, 0.004),
            color: pickColor(),
            alpha: rand(0.42, 0.72),
        };
    }

    function bounce(shape, w, h) {
        var hit = false;
        var halfW = shape.w * 0.5;
        var halfH = shape.h * 0.5;

        if (shape.x - halfW <= 0) {
            shape.x = halfW;
            shape.vx = Math.abs(shape.vx);
            hit = true;
        } else if (shape.x + halfW >= w) {
            shape.x = w - halfW;
            shape.vx = -Math.abs(shape.vx);
            hit = true;
        }

        if (shape.y - halfH <= 0) {
            shape.y = halfH;
            shape.vy = Math.abs(shape.vy);
            hit = true;
        } else if (shape.y + halfH >= h) {
            shape.y = h - halfH;
            shape.vy = -Math.abs(shape.vy);
            hit = true;
        }

        if (hit) {
            shape.color = pickColor(shape.color);
            shape.spin = rand(-0.008, 0.008);
            var boost = rand(0.98, 1.03);
            shape.vx *= boost;
            shape.vy *= boost;
            var max = 0.75;
            var min = 0.18;
            var speed = Math.hypot(shape.vx, shape.vy);
            if (speed > max) {
                shape.vx = (shape.vx / speed) * max;
                shape.vy = (shape.vy / speed) * max;
            } else if (speed < min) {
                shape.vx = (shape.vx / speed) * min;
                shape.vy = (shape.vy / speed) * min;
            }
        }
    }

    function drawShape(ctx, shape) {
        ctx.save();
        ctx.translate(shape.x, shape.y);
        ctx.rotate(shape.rot);
        ctx.globalAlpha = shape.alpha;
        ctx.fillStyle = shape.color;
        ctx.strokeStyle = shape.color;
        ctx.shadowColor = shape.color;
        ctx.shadowBlur = 18;

        var kind = shape.kind;
        var rw = shape.w;
        var rh = shape.h;

        if (kind === 'circle') {
            ctx.beginPath();
            ctx.arc(0, 0, shape.r, 0, Math.PI * 2);
            ctx.fill();
        } else if (kind === 'rect') {
            roundRect(ctx, -rw / 2, -rh / 2, rw, rh, Math.min(shape.r, rw * 0.45, rh * 0.45));
            ctx.fill();
        } else if (kind === 'triangle') {
            polygon(ctx, 3, rw * 0.55, -Math.PI / 2);
            ctx.fill();
        } else if (kind === 'capsule') {
            roundRect(ctx, -rw / 2, -rh / 2, rw, rh, rh / 2);
            ctx.fill();
        } else if (kind === 'diamond') {
            ctx.beginPath();
            ctx.moveTo(0, -rh * 0.55);
            ctx.lineTo(rw * 0.5, 0);
            ctx.lineTo(0, rh * 0.55);
            ctx.lineTo(-rw * 0.5, 0);
            ctx.closePath();
            ctx.fill();
        } else if (kind === 'star') {
            star(ctx, 5, rw * 0.5, rw * 0.22);
            ctx.fill();
        } else if (kind === 'hexagon') {
            polygon(ctx, 6, rw * 0.48, 0);
            ctx.fill();
        } else if (kind === 'ring') {
            ctx.beginPath();
            ctx.arc(0, 0, shape.r, 0, Math.PI * 2);
            ctx.arc(0, 0, shape.r * 0.52, 0, Math.PI * 2, true);
            ctx.fill('evenodd');
        } else if (kind === 'cross') {
            var arm = rw * 0.18;
            var len = rw * 0.48;
            roundRect(ctx, -arm / 2, -len, arm, len * 2, arm * 0.35);
            ctx.fill();
            roundRect(ctx, -len, -arm / 2, len * 2, arm, arm * 0.35);
            ctx.fill();
        } else if (kind === 'pentagon') {
            polygon(ctx, 5, rw * 0.48, -Math.PI / 2);
            ctx.fill();
        } else if (kind === 'oval') {
            ctx.beginPath();
            ctx.ellipse(0, 0, rw * 0.5, rh * 0.5, 0, 0, Math.PI * 2);
            ctx.fill();
        } else if (kind === 'arc') {
            ctx.lineWidth = Math.max(10, rw * 0.16);
            ctx.lineCap = 'round';
            ctx.beginPath();
            ctx.arc(0, 0, rw * 0.38, -Math.PI * 0.15, Math.PI * 1.15);
            ctx.stroke();
        }

        ctx.restore();
    }

    function polygon(ctx, sides, radius, startAngle) {
        ctx.beginPath();
        for (var i = 0; i < sides; i += 1) {
            var a = startAngle + (i * Math.PI * 2) / sides;
            var x = Math.cos(a) * radius;
            var y = Math.sin(a) * radius;
            if (i === 0) ctx.moveTo(x, y);
            else ctx.lineTo(x, y);
        }
        ctx.closePath();
    }

    function star(ctx, points, outer, inner) {
        ctx.beginPath();
        for (var i = 0; i < points * 2; i += 1) {
            var radius = i % 2 === 0 ? outer : inner;
            var a = -Math.PI / 2 + (i * Math.PI) / points;
            var x = Math.cos(a) * radius;
            var y = Math.sin(a) * radius;
            if (i === 0) ctx.moveTo(x, y);
            else ctx.lineTo(x, y);
        }
        ctx.closePath();
    }

    function roundRect(ctx, x, y, w, h, r) {
        var radius = Math.min(r, w / 2, h / 2);
        ctx.beginPath();
        ctx.moveTo(x + radius, y);
        ctx.arcTo(x + w, y, x + w, y + h, radius);
        ctx.arcTo(x + w, y + h, x, y + h, radius);
        ctx.arcTo(x, y + h, x, y, radius);
        ctx.arcTo(x, y, x + w, y, radius);
        ctx.closePath();
    }

    function start() {
        if (!document.querySelector('.admin-login-jalen')) {
            return;
        }

        if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
            return;
        }

        var existing = document.getElementById(CANVAS_ID);
        if (existing) {
            existing.remove();
        }

        var canvas = document.createElement('canvas');
        canvas.id = CANVAS_ID;
        canvas.className = 'jalen-login-screensaver';
        canvas.setAttribute('aria-hidden', 'true');
        document.body.prepend(canvas);

        var ctx = canvas.getContext('2d');
        if (!ctx) {
            return;
        }

        var shapes = [];
        var raf = 0;
        var running = true;
        var dpr = Math.max(1, Math.min(window.devicePixelRatio || 1, 2));

        function resize() {
            var w = window.innerWidth;
            var h = window.innerHeight;
            canvas.width = Math.floor(w * dpr);
            canvas.height = Math.floor(h * dpr);
            canvas.style.width = w + 'px';
            canvas.style.height = h + 'px';
            ctx.setTransform(dpr, 0, 0, dpr, 0, 0);

            if (shapes.length === 0) {
                var count = w < 720 ? 7 : 11;
                for (var i = 0; i < count; i += 1) {
                    shapes.push(createShape(w, h));
                }
            } else {
                for (var j = 0; j < shapes.length; j += 1) {
                    shapes[j].x = Math.min(Math.max(shapes[j].w * 0.5, shapes[j].x), w - shapes[j].w * 0.5);
                    shapes[j].y = Math.min(Math.max(shapes[j].h * 0.5, shapes[j].y), h - shapes[j].h * 0.5);
                }
            }
        }

        function tick() {
            if (!running) {
                return;
            }

            var w = window.innerWidth;
            var h = window.innerHeight;
            ctx.clearRect(0, 0, w, h);

            for (var i = 0; i < shapes.length; i += 1) {
                var shape = shapes[i];
                shape.x += shape.vx;
                shape.y += shape.vy;
                shape.rot += shape.spin;
                bounce(shape, w, h);
                drawShape(ctx, shape);
            }

            raf = window.requestAnimationFrame(tick);
        }

        function onVisibility() {
            if (document.hidden) {
                running = false;
                window.cancelAnimationFrame(raf);
            } else if (!running) {
                running = true;
                raf = window.requestAnimationFrame(tick);
            }
        }

        resize();
        window.addEventListener('resize', resize);
        document.addEventListener('visibilitychange', onVisibility);
        raf = window.requestAnimationFrame(tick);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', start);
    } else {
        start();
    }

    document.addEventListener('livewire:navigated', start);
})();
