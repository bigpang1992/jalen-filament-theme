/**
 * 登录页左侧粒子：刷新后聚成品牌字，成形后静止。
 * 自研 Canvas，不依赖外链。尊重 prefers-reduced-motion。
 */
(function () {
    'use strict';

    var INTRO_MS = 8400;
    var FORM_UNTIL = 0.12;
    var SPHERE_UNTIL = 0.24;
    var SNAP_UNTIL = 0.46;
    var RIM_UNTIL = 0.54;
    var GATHER_DONE = 0.92;
    var FONT_STACK = '"Segoe UI","PingFang SC","Microsoft YaHei","Noto Sans SC",sans-serif';

    function prefersReduced() {
        return window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    }

    function clamp(n, min, max) {
        return Math.min(max, Math.max(min, n));
    }

    function lerp(a, b, t) {
        return a + (b - a) * t;
    }

    function smootherstep(t) {
        t = clamp(t, 0, 1);
        return t * t * t * (t * (t * 6 - 15) + 10);
    }

    function easeGather(t) {
        t = clamp(t, 0, 1);
        return t * 0.32 + smootherstep(t) * 0.68;
    }

    function brandText(raw) {
        var text = String(raw || '').replace(/\s+/g, ' ').trim();
        if (!text) {
            text = 'Jalen';
        }
        if (text.length > 12) {
            text = text.slice(0, 12);
        }
        return text;
    }

    function point(x, y, z, kind, size) {
        return { x: x, y: y, z: z || 0, kind: kind, size: size };
    }

    function sampleAlpha(data, width, height, x, y) {
        var ix = Math.max(0, Math.min(width - 1, Math.floor(x)));
        var iy = Math.max(0, Math.min(height - 1, Math.floor(y)));
        return data[(iy * width + ix) * 4 + 3];
    }

    function brandTracking(size) {
        return size * 0.045;
    }

    function measureBrandText(ctx, text, size) {
        var tracking = brandTracking(size);
        var chars;
        var total;
        var i;
        if ('letterSpacing' in ctx) {
            ctx.letterSpacing = tracking + 'px';
            total = ctx.measureText(text).width;
            ctx.letterSpacing = '0px';
            return total;
        }
        chars = Array.from(text);
        total = 0;
        for (i = 0; i < chars.length; i += 1) {
            total += ctx.measureText(chars[i]).width;
        }
        return total + tracking * Math.max(0, chars.length - 1);
    }

    function fillBrandText(ctx, text, x, y, size) {
        var tracking = brandTracking(size);
        var chars;
        var widths;
        var total;
        var cursor;
        var i;
        if ('letterSpacing' in ctx) {
            ctx.letterSpacing = tracking + 'px';
            ctx.fillText(text, x, y);
            ctx.letterSpacing = '0px';
            return;
        }
        chars = Array.from(text);
        widths = [];
        total = 0;
        for (i = 0; i < chars.length; i += 1) {
            widths[i] = ctx.measureText(chars[i]).width;
            total += widths[i];
        }
        total += tracking * Math.max(0, chars.length - 1);
        cursor = x - total / 2;
        ctx.textAlign = 'left';
        for (i = 0; i < chars.length; i += 1) {
            ctx.fillText(chars[i], cursor, y);
            cursor += widths[i] + tracking;
        }
        ctx.textAlign = 'center';
    }

    function collectTextHits(img, width, height, scale, gap, psize) {
        var hits = [];
        var step = gap * scale;
        var start = step * 0.5;
        var y;
        var x;
        for (y = start; y < height - start; y += step) {
            for (x = start; x < width - start; x += step) {
                if (sampleAlpha(img, width, height, x, y) > 128) {
                    hits.push(point(x / scale, y / scale, 0.72, 'text', psize));
                }
            }
        }
        return hits;
    }

    function sampleText(text, w, h) {
        var scale = 2;
        var off = document.createElement('canvas');
        off.width = Math.max(1, Math.floor(w * scale));
        off.height = Math.max(1, Math.floor(h * scale));
        var ctx = off.getContext('2d', { willReadFrequently: true });
        if (!ctx) {
            return [];
        }

        var size = Math.min(w * 0.4, h * 0.48, 148);
        ctx.setTransform(scale, 0, 0, scale, 0, 0);
        ctx.textAlign = 'center';
        ctx.textBaseline = 'middle';
        ctx.fillStyle = '#ffffff';
        ctx.font = '700 ' + size + 'px ' + FONT_STACK;
        while (size > 22 && measureBrandText(ctx, text, size) > w * 0.84) {
            size -= 2;
            ctx.font = '700 ' + size + 'px ' + FONT_STACK;
        }

        fillBrandText(ctx, text, w * 0.5, h * 0.5, size);

        var img = ctx.getImageData(0, 0, off.width, off.height).data;
        var gap = clamp(size / 52, 2.15, 2.95);
        var psize = clamp(gap * 0.38, 0.86, 1.14);
        var hits = collectTextHits(img, off.width, off.height, scale, gap, psize);
        var guard = 0;
        while (hits.length > 2600 && gap < 3.6 && guard < 8) {
            gap += 0.18;
            psize = clamp(gap * 0.38, 0.86, 1.18);
            hits = collectTextHits(img, off.width, off.height, scale, gap, psize);
            guard += 1;
        }
        guard = 0;
        while (hits.length > 0 && hits.length < 420 && gap > 1.85 && guard < 8) {
            gap -= 0.12;
            psize = clamp(gap * 0.38, 0.82, 1.14);
            hits = collectTextHits(img, off.width, off.height, scale, gap, psize);
            guard += 1;
        }

        return hits;
    }

    function fitPoints(points, count) {
        var out = [];
        var i;
        if (!points.length) {
            for (i = 0; i < count; i += 1) {
                out.push(point(0, 0, 0, 'dust', 1));
            }
            return out;
        }
        for (i = 0; i < count; i += 1) {
            out.push(points[i % points.length]);
        }
        return out;
    }

    function scatterPoints(w, h, count) {
        var cx = w * 0.5;
        var cy = h * 0.5;
        var pts = [];
        var i;
        for (i = 0; i < count; i += 1) {
            var ang = (i / Math.max(1, count)) * Math.PI * 2 + (i % 7) * 0.17;
            var rad = (0.18 + ((i * 47) % 100) / 100 * 0.82) * Math.min(w, h) * 0.5;
            pts.push(point(
                cx + Math.cos(ang) * rad * 1.05,
                cy + Math.sin(ang) * rad * 0.86,
                ((i % 13) / 12) * 2 - 1,
                'dust',
                0.85 + (i % 5) * 0.12
            ));
        }
        return pts;
    }

    function spherePoints(w, h, count, t) {
        var cx = w * 0.5;
        var cy = h * 0.5;
        var radius = Math.min(w, h) * 0.29;
        var pts = [];
        var nSphere = Math.max(1, Math.floor(count * 0.7));
        var golden = Math.PI * (3 - Math.sqrt(5));
        var i;
        for (i = 0; i < nSphere; i += 1) {
            var yy = 1 - (i / Math.max(1, nSphere - 1)) * 2;
            var rr = Math.sqrt(Math.max(0, 1 - yy * yy));
            var theta = golden * i + t * 0.48;
            var xx = Math.cos(theta) * rr;
            var zz = Math.sin(theta) * rr;
            var persp = 1.92 / (1.92 - zz * 0.52);
            var depth = (zz + 1) * 0.5;
            pts.push(point(
                cx + xx * radius * persp,
                cy + yy * radius * persp,
                zz,
                'sphere',
                1.02 + depth * 0.78
            ));
        }

        var orbits = [
            { rx: radius * 1.62, ry: radius * 0.34, tilt: -0.52, speed: 0.3 },
            { rx: radius * 1.88, ry: radius * 0.44, tilt: 0.58, speed: -0.24 },
        ];
        var remain = Math.max(0, count - nSphere);
        var per = Math.floor(remain / orbits.length) || 1;
        var o;
        for (o = 0; o < orbits.length; o += 1) {
            var orb = orbits[o];
            var n = o === orbits.length - 1 ? remain - per * (orbits.length - 1) : per;
            for (i = 0; i < n; i += 1) {
                var ang = (i / Math.max(1, n)) * Math.PI * 2 + t * orb.speed;
                var px = Math.cos(ang) * orb.rx;
                var py = Math.sin(ang) * orb.ry;
                pts.push(point(
                    cx + px * Math.cos(orb.tilt) - py * Math.sin(orb.tilt),
                    cy + px * Math.sin(orb.tilt) + py * Math.cos(orb.tilt),
                    Math.sin(ang),
                    'orbit',
                    1.16
                ));
            }
        }

        return fitPoints(pts, count);
    }

    function pairNearest(sources, targets) {
        var used = [];
        var order = [];
        var i;
        var j;
        for (i = 0; i < sources.length; i += 1) {
            used[i] = false;
        }
        for (i = 0; i < targets.length; i += 1) {
            order.push(i);
        }
        order.sort(function (a, b) {
            return targets[a].x - targets[b].x || targets[a].y - targets[b].y;
        });

        var map = [];
        for (i = 0; i < targets.length; i += 1) {
            map[i] = sources.length ? i % sources.length : 0;
        }

        for (i = 0; i < order.length; i += 1) {
            var ti = order[i];
            var best = -1;
            var bestD = Infinity;
            for (j = 0; j < sources.length; j += 1) {
                if (used[j]) {
                    continue;
                }
                var dx = sources[j].x - targets[ti].x;
                var dy = sources[j].y - targets[ti].y;
                var d = dx * dx + dy * dy;
                if (d < bestD) {
                    bestD = d;
                    best = j;
                }
            }
            if (best >= 0) {
                used[best] = true;
                map[ti] = best;
            }
        }

        return map;
    }

    function pairByAngle(sources, targets, cx, cy) {
        function rank(list) {
            return list.map(function (p, i) {
                return {
                    i: i,
                    a: Math.atan2(p.y - cy, p.x - cx),
                    r: (p.x - cx) * (p.x - cx) + (p.y - cy) * (p.y - cy),
                };
            }).sort(function (a, b) {
                return a.a - b.a || a.r - b.r;
            });
        }

        var s = rank(sources);
        var t = rank(targets);
        var map = [];
        var i;
        for (i = 0; i < targets.length; i += 1) {
            map[i] = i;
        }
        for (i = 0; i < t.length; i += 1) {
            map[t[i].i] = s.length ? s[i % s.length].i : 0;
        }
        return map;
    }

    function colorOf(kind, z) {
        if (kind === 'text') {
            return [255, 246, 226];
        }
        if (kind === 'dust') {
            return [232, 188, 132];
        }
        if (z > 0.28) {
            return [255, 220, 176];
        }
        return [186, 128, 82];
    }

    function startOn(stage) {
        var canvas = stage.querySelector('.jalen-login-particles');
        if (!canvas) {
            return;
        }

        var ctx = canvas.getContext('2d', { alpha: true });
        if (!ctx) {
            stage.classList.remove('has-particles');
            canvas.style.display = 'none';
            var fallback = stage.querySelector('.jalen-login-illust');
            if (fallback) {
                fallback.hidden = false;
                var src = stage.getAttribute('data-illust-src');
                if (src && fallback.tagName === 'IMG' && !fallback.getAttribute('src')) {
                    fallback.setAttribute('src', src);
                }
            }
            return;
        }

        var hero = stage.closest('[data-jalen-login-brand]');
        var text = brandText(
            canvas.getAttribute('data-brand')
                || (hero && hero.getAttribute('data-jalen-login-brand'))
                || 'Jalen'
        );

        stage.classList.add('has-particles');
        ctx.imageSmoothingEnabled = true;
        ctx.lineCap = 'round';
        ctx.lineJoin = 'round';

        var w = 0;
        var h = 0;
        var particles = [];
        var scatter = [];
        var textTargets = [];
        var reduced = prefersReduced();
        var running = true;
        var settled = false;
        var raf = 0;
        var startedAt = 0;
        var pausedAt = 0;
        var pausedTotal = 0;
        var gatherReady = false;
        var rimReady = false;
        var snapReady = false;
        var interactRunning = false;
        var mouseOn = false;
        var mouseX = 0;
        var mouseY = 0;
        var order = [];

        function resize() {
            var dpr = Math.max(1, Math.min(window.devicePixelRatio || 1, 2));
            var rect = canvas.getBoundingClientRect();
            if (rect.width < 8 || rect.height < 8) {
                rect = stage.getBoundingClientRect();
            }
            var nextW = Math.max(1, Math.floor(rect.width));
            var nextH = Math.max(1, Math.floor(rect.height));
            var bufW = Math.floor(nextW * dpr);
            var bufH = Math.floor(nextH * dpr);
            w = nextW;
            h = nextH;
            if (canvas.width !== bufW || canvas.height !== bufH) {
                canvas.width = bufW;
                canvas.height = bufH;
                canvas.style.width = w + 'px';
                canvas.style.height = h + 'px';
            }
            ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
            ctx.imageSmoothingEnabled = true;
            ctx.lineCap = 'round';
            textTargets = sampleText(text, w, h);
        }

        function spawn() {
            scatter = scatterPoints(w, h, textTargets.length);
            var sphere0 = spherePoints(w, h, textTargets.length, 0);
            var sphereMap = pairByAngle(scatter, sphere0, w * 0.5, h * 0.5);
            particles = [];
            order = [];
            var i;
            for (i = 0; i < textTargets.length; i += 1) {
                var start = reduced ? textTargets[i] : scatter[sphereMap[i]];
                var rgb = colorOf(reduced ? textTargets[i].kind : 'dust', start.z);
                particles.push({
                    x: start.x,
                    y: start.y,
                    px: start.x,
                    py: start.y,
                    sx: start.x,
                    sy: start.y,
                    sz: start.z || 0,
                    z: start.z || 0,
                    kind: reduced ? textTargets[i].kind : 'dust',
                    size: reduced ? textTargets[i].size : start.size,
                    ssize: reduced ? textTargets[i].size : start.size,
                    slot: i,
                    r: rgb[0],
                    g: rgb[1],
                    b: rgb[2],
                    delay: (i % 11) / 11 * 0.16,
                    spin: ((i % 9) - 4) * 0.08,
                    hx: textTargets[i].x,
                    hy: textTargets[i].y,
                    vx: 0,
                    vy: 0,
                    a: 1,
                    snap: 0,
                    flaking: false,
                    ox: start.x,
                    oy: start.y,
                    wx: 0,
                    wy: 0,
                });
                order.push(i);
            }
            gatherReady = false;
            rimReady = false;
            snapReady = false;
        }

        function drawGlow(pulse) {
            var g = ctx.createRadialGradient(w * 0.5, h * 0.48, 8, w * 0.5, h * 0.5, Math.min(w, h) * 0.5);
            g.addColorStop(0, 'rgba(168, 108, 58, ' + (0.26 + pulse * 0.14) + ')');
            g.addColorStop(0.55, 'rgba(110, 67, 36, 0.1)');
            g.addColorStop(1, 'rgba(23, 17, 13, 0)');
            ctx.fillStyle = g;
            ctx.fillRect(0, 0, w, h);
        }

        function drawOrbits(time, fade) {
            if (fade <= 0.02) {
                return;
            }
            var cx = w * 0.5;
            var cy = h * 0.5;
            var radius = Math.min(w, h) * 0.29;
            ctx.save();
            ctx.globalAlpha = fade;
            ctx.lineWidth = 1.2;
            ctx.strokeStyle = 'rgba(232, 196, 150, 0.32)';
            ctx.beginPath();
            ctx.ellipse(cx, cy, radius * 1.62, radius * 0.34, -0.52 + time * 0.08, 0, Math.PI * 2);
            ctx.stroke();
            ctx.beginPath();
            ctx.ellipse(cx, cy, radius * 1.88, radius * 0.44, 0.58 - time * 0.06, 0, Math.PI * 2);
            ctx.stroke();
            ctx.restore();
        }

        function drawParticles(glow, fadeIn, streaks) {
            order = [];
            var i;
            for (i = 0; i < particles.length; i += 1) {
                if (particles[i]) {
                    order.push(i);
                }
            }
            order.sort(function (a, b) {
                return particles[a].z - particles[b].z;
            });
            for (i = 0; i < order.length; i += 1) {
                var p = particles[order[i]];
                var depth = clamp((p.z + 1) * 0.5, 0.18, 1);
                var radius = Math.max(0.7, p.size * (0.84 + depth * 0.26));
                var alpha = fadeIn * (0.62 + depth * 0.38) * (p.a == null ? 1 : p.a);
                if (alpha < 0.02) {
                    continue;
                }
                ctx.fillStyle = 'rgb(' + (p.r | 0) + ',' + (p.g | 0) + ',' + (p.b | 0) + ')';

                if (streaks) {
                    var dx = p.x - p.px;
                    var dy = p.y - p.py;
                    if (dx * dx + dy * dy > 1.1) {
                        ctx.globalAlpha = alpha * 0.16;
                        ctx.strokeStyle = ctx.fillStyle;
                        ctx.lineWidth = Math.max(0.8, radius * 0.9);
                        ctx.beginPath();
                        ctx.moveTo(p.px, p.py);
                        ctx.lineTo(p.x, p.y);
                        ctx.stroke();
                    }
                }

                if (glow) {
                    ctx.globalAlpha = alpha * (p.kind === 'text' ? 0.16 : 0.1 + depth * 0.14);
                    ctx.beginPath();
                    ctx.arc(p.x, p.y, radius * (p.kind === 'text' ? 1.38 : 2.05), 0, Math.PI * 2);
                    ctx.fill();
                }

                ctx.globalAlpha = alpha;
                ctx.beginPath();
                ctx.arc(p.x, p.y, radius, 0, Math.PI * 2);
                ctx.fill();
            }
            ctx.globalAlpha = 1;
        }

        function paintStatic() {
            var i;
            for (i = 0; i < particles.length; i += 1) {
                var dest = textTargets[i];
                var rgb = colorOf(dest.kind, dest.z);
                particles[i].x = dest.x;
                particles[i].y = dest.y;
                particles[i].px = dest.x;
                particles[i].py = dest.y;
                particles[i].hx = dest.x;
                particles[i].hy = dest.y;
                particles[i].vx = 0;
                particles[i].vy = 0;
                particles[i].z = dest.z;
                particles[i].kind = dest.kind;
                particles[i].size = dest.size;
                particles[i].r = rgb[0];
                particles[i].g = rgb[1];
                particles[i].b = rgb[2];
                particles[i].a = 1;
                particles[i].flaking = false;
            }
            ctx.clearRect(0, 0, w, h);
            drawGlow(0.04);
            drawParticles(false, 1, false);
            settled = true;
            running = false;
            interactRunning = false;
            stage.classList.add('is-particles-settled');
        }

        function pointerPos(ev) {
            var rect = canvas.getBoundingClientRect();
            mouseX = ev.clientX - rect.left;
            mouseY = ev.clientY - rect.top;
        }

        function startInteract() {
            if (reduced || !settled || interactRunning) {
                return;
            }
            interactRunning = true;
            raf = window.requestAnimationFrame(interactTick);
        }

        function interactTick() {
            if (!settled || !interactRunning) {
                return;
            }

            var i;
            var restless = mouseOn;
            var radius = Math.max(46, Math.min(w, h) * 0.16);
            for (i = 0; i < particles.length; i += 1) {
                var p = particles[i];
                p.px = p.x;
                p.py = p.y;
                if (mouseOn) {
                    var dx = p.x - mouseX;
                    var dy = p.y - mouseY;
                    var dist = Math.sqrt(dx * dx + dy * dy) || 0.001;
                    if (dist < radius) {
                        var force = (1 - dist / radius) * 2.4;
                        p.vx += (dx / dist) * force;
                        p.vy += (dy / dist) * force;
                    }
                }
                p.vx += (p.hx - p.x) * 0.14;
                p.vy += (p.hy - p.y) * 0.14;
                p.vx *= 0.76;
                p.vy *= 0.76;
                p.x += p.vx;
                p.y += p.vy;
                if (Math.abs(p.vx) > 0.03 || Math.abs(p.vy) > 0.03 || Math.abs(p.x - p.hx) > 0.2 || Math.abs(p.y - p.hy) > 0.2) {
                    restless = true;
                }
            }

            ctx.clearRect(0, 0, w, h);
            drawGlow(mouseOn ? 0.1 : 0.04);
            drawParticles(mouseOn, 1, mouseOn);
            if (restless) {
                raf = window.requestAnimationFrame(interactTick);
                return;
            }
            paintStatic();
        }

        function onPointerMove(ev) {
            if (!settled || reduced) {
                return;
            }
            pointerPos(ev);
            mouseOn = true;
            startInteract();
        }

        function onPointerLeave() {
            mouseOn = false;
            startInteract();
        }

        function tint(p, kind, z, t) {
            var rgb = colorOf(kind, z);
            p.r = lerp(p.r, rgb[0], t);
            p.g = lerp(p.g, rgb[1], t);
            p.b = lerp(p.b, rgb[2], t);
            p.kind = kind;
        }

        function drawSnapFlash(snapT) {
            var flash = snapT < 0.1 ? 1 - snapT / 0.1 : 0;
            var ringT = clamp(snapT / 0.38, 0, 1);
            var cx = w * 0.5;
            var cy = h * 0.5;
            var radius = Math.min(w, h) * 0.29;
            if (flash > 0.02) {
                ctx.fillStyle = 'rgba(255, 236, 198, ' + (flash * 0.34) + ')';
                ctx.fillRect(0, 0, w, h);
            }
            if (ringT < 1) {
                ctx.save();
                ctx.globalAlpha = (1 - ringT) * 0.82;
                ctx.strokeStyle = 'rgba(255, 224, 176, 0.95)';
                ctx.lineWidth = 1.8 + (1 - ringT) * 2.6;
                ctx.beginPath();
                ctx.arc(cx, cy, radius * (0.18 + ringT * 1.72), 0, Math.PI * 2);
                ctx.stroke();
                ctx.beginPath();
                ctx.arc(cx, cy, radius * (0.08 + ringT * 1.18), 0, Math.PI * 2);
                ctx.stroke();
                ctx.restore();
            }
        }

        function beginSnap() {
            var i;
            for (i = 0; i < particles.length; i += 1) {
                var p = particles[i];
                var wave = clamp((p.x / Math.max(1, w) - 0.18) / 0.64, 0, 1);
                p.snap = clamp(wave * 0.78 + ((p.slot * 37) % 100) / 100 * 0.1, 0, 0.82);
                p.flaking = false;
                p.ox = p.x;
                p.oy = p.y;
                p.wx = 34 + (p.slot % 9) * 7;
                p.wy = -62 - (p.slot % 6) * 9;
                p.a = 1;
            }
            snapReady = true;
        }

        function beginRim() {
            var cx = w * 0.5;
            var cy = h * 0.5;
            var ranked = particles.map(function (p, i) {
                return { i: i, a: Math.atan2(p.y - cy, p.x - cx) };
            }).sort(function (a, b) {
                return a.a - b.a;
            });
            var i;
            for (i = 0; i < ranked.length; i += 1) {
                var p = particles[ranked[i].i];
                var ang = -Math.PI / 2 + (i / Math.max(1, ranked.length)) * Math.PI * 2;
                var band = 0.52 + ((p.slot * 17) % 13) / 13 * 0.46;
                var corner = (p.slot % 5 === 0) ? 1.08 : 1;
                p.sx = p.x;
                p.sy = p.y;
                p.ssize = p.size;
                p.sa = p.a == null ? 0.42 : p.a;
                p.rx = clamp(cx + Math.cos(ang) * w * 0.48 * band * corner, 6, w - 6);
                p.ry = clamp(cy + Math.sin(ang) * h * 0.46 * band * corner, 6, h - 6);
            }
            rimReady = true;
            gatherReady = false;
        }

        function beginGather() {
            if (!particles.length || !textTargets.length) {
                return;
            }
            var sources = particles.map(function (p) {
                return { x: p.x, y: p.y, z: p.z, size: p.size, r: p.r, g: p.g, b: p.b };
            });
            var map = pairNearest(sources, textTargets);
            var next = [];
            var i;
            for (i = 0; i < textTargets.length; i += 1) {
                var src = sources[map[i]];
                next.push({
                    x: src.x,
                    y: src.y,
                    px: src.x,
                    py: src.y,
                    sx: src.x,
                    sy: src.y,
                    sz: src.z,
                    z: src.z,
                    kind: particles[map[i]].kind,
                    size: src.size,
                    slot: i,
                    r: src.r,
                    g: src.g,
                    b: src.b,
                    delay: ((i * 17) % 11) / 11 * 0.06,
                    spin: particles[map[i]].spin,
                    hx: textTargets[i].x,
                    hy: textTargets[i].y,
                    vx: 0,
                    vy: 0,
                    a: particles[map[i]].a == null ? 0 : particles[map[i]].a,
                    sa: particles[map[i]].a == null ? 0 : particles[map[i]].a,
                    ssize: src.size,
                    snap: 0,
                    flaking: false,
                    ox: src.x,
                    oy: src.y,
                    wx: 0,
                    wy: 0,
                });
            }
            particles = next;
            order = [];
            for (i = 0; i < particles.length; i += 1) {
                order.push(i);
            }
            gatherReady = true;
        }

        function tick(now) {
            if (!running) {
                return;
            }

            if (!startedAt) {
                startedAt = now;
            }

            var elapsed = now - startedAt - pausedTotal;
            var progress = clamp(elapsed / INTRO_MS, 0, 1);
            var time = elapsed / 1000;
            var fadeIn = 0.42 + 0.58 * smootherstep(clamp(elapsed / 280, 0, 1));
            var i;

            if (progress >= 1) {
                paintStatic();
                return;
            }

            for (i = 0; i < particles.length; i += 1) {
                particles[i].px = particles[i].x;
                particles[i].py = particles[i].y;
            }

            if (progress < SPHERE_UNTIL) {
                var formT = smootherstep(clamp(progress / FORM_UNTIL, 0, 1));
                var holdT = progress < FORM_UNTIL ? time * formT : time;
                var sphere = spherePoints(w, h, particles.length, holdT);
                for (i = 0; i < particles.length; i += 1) {
                    var slot = sphere[particles[i].slot] || sphere[i];
                    particles[i].x = lerp(particles[i].sx, slot.x, formT);
                    particles[i].y = lerp(particles[i].sy, slot.y, formT);
                    particles[i].z = lerp(particles[i].sz, slot.z, formT);
                    particles[i].size = lerp(particles[i].ssize, slot.size, formT);
                    particles[i].a = 1;
                    tint(particles[i], formT > 0.55 ? slot.kind : 'dust', particles[i].z, 0.16 + formT * 0.2);
                }
            } else if (progress < SNAP_UNTIL) {
                if (!snapReady) {
                    beginSnap();
                }
                var snapT = clamp((progress - SPHERE_UNTIL) / (SNAP_UNTIL - SPHERE_UNTIL), 0, 1);
                var snapSphere = spherePoints(w, h, particles.length, time);
                for (i = 0; i < particles.length; i += 1) {
                    var sp = particles[i];
                    var holdSlot = snapSphere[sp.slot] || snapSphere[i];
                    if (snapT < sp.snap) {
                        sp.x = holdSlot.x;
                        sp.y = holdSlot.y;
                        sp.z = holdSlot.z;
                        sp.size = holdSlot.size;
                        sp.a = 1;
                        tint(sp, holdSlot.kind, sp.z, 0.2);
                        continue;
                    }
                    if (!sp.flaking) {
                        sp.flaking = true;
                        sp.ox = sp.x;
                        sp.oy = sp.y;
                    }
                    var flake = clamp((snapT - sp.snap) / Math.max(0.16, 0.92 - sp.snap), 0, 1);
                    var drift = smootherstep(flake);
                    sp.x = clamp(sp.ox + sp.wx * drift + Math.sin(flake * 11 + sp.slot) * 7, 3, w - 3);
                    sp.y = clamp(sp.oy + sp.wy * drift + flake * flake * 22, 3, h - 3);
                    sp.z = lerp(sp.z, 0.15, 0.14);
                    sp.size = lerp(sp.size, 0.52, 0.12 + flake * 0.18);
                    sp.a = Math.max(0.46, 1 - smootherstep(flake) * 0.7);
                    sp.r = lerp(sp.r, 176, 0.2);
                    sp.g = lerp(sp.g, 150, 0.2);
                    sp.b = lerp(sp.b, 122, 0.2);
                    sp.kind = 'dust';
                }
            } else if (progress < RIM_UNTIL) {
                if (!rimReady) {
                    beginRim();
                }
                var rimRaw = clamp((progress - SNAP_UNTIL) / (RIM_UNTIL - SNAP_UNTIL), 0, 1);
                var rimT = smootherstep(rimRaw);
                var rimLit = 1 - Math.pow(1 - rimRaw, 2);
                for (i = 0; i < particles.length; i += 1) {
                    var rim = particles[i];
                    rim.x = lerp(rim.sx, rim.rx, rimT);
                    rim.y = lerp(rim.sy, rim.ry, rimT);
                    rim.size = lerp(rim.ssize, 0.82, rimLit);
                    rim.a = lerp(Math.max(0.46, rim.sa), 0.9, rimLit);
                    rim.kind = 'dust';
                    rim.r = lerp(rim.r, 214, 0.12);
                    rim.g = lerp(rim.g, 182, 0.12);
                    rim.b = lerp(rim.b, 146, 0.12);
                }
            } else {
                var skippedRim = !rimReady;
                if (!rimReady) {
                    beginRim();
                }
                if (!gatherReady) {
                    if (skippedRim) {
                        for (i = 0; i < particles.length; i += 1) {
                            particles[i].x = particles[i].rx;
                            particles[i].y = particles[i].ry;
                            particles[i].size = 0.82;
                            particles[i].a = 0.9;
                        }
                    }
                    beginGather();
                }
                var gatherT = progress >= GATHER_DONE ? 1 : clamp((progress - RIM_UNTIL) / (GATHER_DONE - RIM_UNTIL), 0, 1);
                for (i = 0; i < particles.length; i += 1) {
                    var dest = textTargets[i];
                    var local = clamp((gatherT - particles[i].delay) / (1 - particles[i].delay), 0, 1);
                    var t = easeGather(local);
                    var dx = dest.x - particles[i].sx;
                    var dy = dest.y - particles[i].sy;
                    var dist = Math.sqrt(dx * dx + dy * dy) || 1;
                    var nx = -dy / dist;
                    var ny = dx / dist;
                    var arc = Math.sin(t * Math.PI) * Math.min(12, 2 + dist * 0.02) * (1 - t) * (particles[i].spin >= 0 ? 1 : -1);
                    particles[i].x = lerp(particles[i].sx, dest.x, t) + nx * arc;
                    particles[i].y = lerp(particles[i].sy, dest.y, t) + ny * arc;
                    particles[i].z = lerp(particles[i].sz, dest.z, t);
                    particles[i].size = lerp(particles[i].ssize, dest.size, t);
                    particles[i].a = lerp(Math.max(0.78, particles[i].sa), 1, clamp(t / 0.45, 0, 1));
                    tint(particles[i], t > 0.42 ? dest.kind : 'dust', particles[i].z, 0.1 + t * 0.22);
                }
            }

            ctx.clearRect(0, 0, w, h);
            drawGlow(progress < SPHERE_UNTIL ? 0.18 : (progress < RIM_UNTIL ? 0.06 : 0.1));
            drawOrbits(time, progress < FORM_UNTIL ? progress / FORM_UNTIL : (progress < SPHERE_UNTIL ? 1 : (progress < SNAP_UNTIL ? 1 - clamp((progress - SPHERE_UNTIL) / 0.04, 0, 1) : 0)));
            if (progress >= SPHERE_UNTIL && progress < SNAP_UNTIL) {
                drawSnapFlash(clamp((progress - SPHERE_UNTIL) / (SNAP_UNTIL - SPHERE_UNTIL), 0, 1));
            }
            drawParticles(progress < GATHER_DONE, fadeIn, (progress >= SPHERE_UNTIL && progress < SNAP_UNTIL) || (progress >= RIM_UNTIL && progress < GATHER_DONE));
            raf = window.requestAnimationFrame(tick);
        }

        function onVisibility() {
            if (settled) {
                return;
            }
            if (document.hidden) {
                running = false;
                pausedAt = performance.now();
                window.cancelAnimationFrame(raf);
            } else if (!running) {
                if (pausedAt) {
                    pausedTotal += performance.now() - pausedAt;
                    pausedAt = 0;
                }
                running = true;
                raf = window.requestAnimationFrame(tick);
            }
        }

        function scaleScene(prevW, prevH) {
            if (prevW < 8 || prevH < 8) {
                return;
            }
            var sx = w / prevW;
            var sy = h / prevH;
            var i;
            for (i = 0; i < particles.length; i += 1) {
                particles[i].x *= sx;
                particles[i].y *= sy;
                particles[i].px *= sx;
                particles[i].py *= sy;
                particles[i].sx *= sx;
                particles[i].sy *= sy;
                particles[i].ox *= sx;
                particles[i].oy *= sy;
                particles[i].wx *= sx;
                particles[i].wy *= sy;
                if (particles[i].rx != null) {
                    particles[i].rx *= sx;
                    particles[i].ry *= sy;
                }
            }
        }

        function onResize() {
            var prevW = w;
            var prevH = h;
            resize();
            if (w === prevW && h === prevH) {
                return;
            }
            if (settled || reduced) {
                spawn();
                paintStatic();
                return;
            }
            if (textTargets.length !== particles.length) {
                spawn();
                return;
            }
            scaleScene(prevW, prevH);
        }

        function kickoff() {
            resize();
            if (w < 16 || h < 16) {
                raf = window.requestAnimationFrame(kickoff);
                return;
            }
            spawn();
            if (!reduced) {
                canvas.addEventListener('pointermove', onPointerMove);
                canvas.addEventListener('pointerleave', onPointerLeave);
                canvas.addEventListener('pointercancel', onPointerLeave);
            }
            if (reduced) {
                paintStatic();
                return;
            }
            document.addEventListener('visibilitychange', onVisibility);
            raf = window.requestAnimationFrame(tick);
        }

        if (window.ResizeObserver) {
            new ResizeObserver(onResize).observe(stage);
        } else {
            window.addEventListener('resize', onResize);
        }

        kickoff();
    }

    function boot() {
        if (!document.querySelector('.jalen-login-particles')) {
            return;
        }
        var stages = document.querySelectorAll('.jalen-login-illust-stage');
        var i;
        for (i = 0; i < stages.length; i += 1) {
            if (!stages[i].getAttribute('data-particles-ready')) {
                stages[i].setAttribute('data-particles-ready', '1');
                startOn(stages[i]);
            }
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', boot);
    } else {
        boot();
    }

    document.addEventListener('livewire:navigated', boot);
})();
