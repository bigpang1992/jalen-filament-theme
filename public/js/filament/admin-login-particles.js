/**
 * 登录页左侧粒子：刷新后聚成品牌字，成形后静止。
 * 自研 Canvas，不依赖外链。尊重 prefers-reduced-motion。
 */
(function () {
    'use strict';

    var INTRO_MS = 5400;
    var FORM_UNTIL = 0.2;
    var SPHERE_UNTIL = 0.4;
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

    function sampleText(text, w, h) {
        var off = document.createElement('canvas');
        off.width = Math.max(1, Math.floor(w));
        off.height = Math.max(1, Math.floor(h));
        var ctx = off.getContext('2d', { willReadFrequently: true });
        if (!ctx) {
            return [];
        }

        var size = Math.min(w * 0.3, h * 0.34, 104);
        ctx.textAlign = 'center';
        ctx.textBaseline = 'middle';
        ctx.fillStyle = '#ffffff';
        ctx.strokeStyle = '#ffffff';
        ctx.lineJoin = 'round';
        do {
            ctx.font = '800 ' + size + 'px ' + FONT_STACK;
            ctx.lineWidth = Math.max(1.1, size * 0.022);
            size -= 2;
        } while (size > 24 && ctx.measureText(text).width > w * 0.72);

        ctx.strokeText(text, w * 0.5, h * 0.5);
        ctx.fillText(text, w * 0.5, h * 0.5);

        var img = ctx.getImageData(0, 0, off.width, off.height).data;
        var gap = Math.max(3.6, Math.min(w, h) / 126);
        var hits = [];
        var y;
        var x;
        for (y = gap; y < off.height - gap; y += gap) {
            for (x = gap; x < off.width - gap; x += gap) {
                if (
                    sampleAlpha(img, off.width, off.height, x, y) > 90
                    || sampleAlpha(img, off.width, off.height, x + 1, y) > 140
                    || sampleAlpha(img, off.width, off.height, x, y + 1) > 140
                ) {
                    hits.push(point(x, y, 0.72, 'text', 1.3));
                }
            }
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
                });
                order.push(i);
            }
            gatherReady = false;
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
                var alpha = fadeIn * (0.62 + depth * 0.38);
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
                    ctx.arc(p.x, p.y, radius * (p.kind === 'text' ? 1.7 : 2.05), 0, Math.PI * 2);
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
                    delay: particles[map[i]].delay,
                    spin: particles[map[i]].spin,
                    hx: textTargets[i].x,
                    hy: textTargets[i].y,
                    vx: 0,
                    vy: 0,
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
                    tint(particles[i], formT > 0.55 ? slot.kind : 'dust', particles[i].z, 0.16 + formT * 0.2);
                }
            } else {
                if (!gatherReady) {
                    beginGather();
                }
                var gatherT = clamp((progress - SPHERE_UNTIL) / (1 - SPHERE_UNTIL), 0, 1);
                for (i = 0; i < particles.length; i += 1) {
                    var dest = textTargets[i];
                    var local = clamp((gatherT - particles[i].delay) / (1 - particles[i].delay), 0, 1);
                    var t = smootherstep(local);
                    var dx = dest.x - particles[i].sx;
                    var dy = dest.y - particles[i].sy;
                    var dist = Math.sqrt(dx * dx + dy * dy) || 1;
                    var nx = -dy / dist;
                    var ny = dx / dist;
                    var arc = Math.sin(t * Math.PI) * (3.5 + dist * 0.025) * (particles[i].spin >= 0 ? 1 : -1);
                    particles[i].x = lerp(particles[i].sx, dest.x, t) + nx * arc;
                    particles[i].y = lerp(particles[i].sy, dest.y, t) + ny * arc;
                    particles[i].z = lerp(particles[i].sz, dest.z, t);
                    particles[i].size = lerp(particles[i].size, dest.size, t);
                    tint(particles[i], t > 0.62 ? dest.kind : particles[i].kind, particles[i].z, 0.18 + t * 0.22);
                }
            }

            ctx.clearRect(0, 0, w, h);
            drawGlow(progress < SPHERE_UNTIL ? 0.18 : 0.08);
            drawOrbits(time, progress < FORM_UNTIL ? progress / FORM_UNTIL : (progress < SPHERE_UNTIL ? 1 : 1 - (progress - SPHERE_UNTIL) / (1 - SPHERE_UNTIL)));
            drawParticles(progress < 0.9, fadeIn, progress < 0.96);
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
