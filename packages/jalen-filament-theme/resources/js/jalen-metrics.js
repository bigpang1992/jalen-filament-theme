/**
 * Jalen Style 统计卡片：ApexCharts + Alpine 工厂。
 * 脚本仅走同源（CSP script-src 'self'）。
 */
(function () {
    'use strict';

    var APEX_SRC =
        (document.currentScript && document.currentScript.getAttribute('data-jalen-apex')) ||
        '/js/filament/apexcharts.min.js';
    var loading = null;
    var alpineRegistered = false;

    function loadApex() {
        if (window.ApexCharts) {
            return Promise.resolve(window.ApexCharts);
        }

        if (loading) {
            return loading;
        }

        loading = new Promise(function (resolve, reject) {
            var existing = document.querySelector('script[data-jalen-apex-lib]');
            if (existing) {
                existing.addEventListener('load', function () {
                    window.ApexCharts
                        ? resolve(window.ApexCharts)
                        : reject(new Error('ApexCharts global missing'));
                });
                existing.addEventListener('error', function () {
                    loading = null;
                    reject(new Error('Failed to load ApexCharts'));
                });
                return;
            }

            var script = document.createElement('script');
            script.src = APEX_SRC;
            script.async = true;
            script.setAttribute('data-jalen-apex-lib', '1');
            script.onload = function () {
                if (window.ApexCharts) {
                    resolve(window.ApexCharts);
                    return;
                }
                loading = null;
                reject(new Error('ApexCharts global missing'));
            };
            script.onerror = function () {
                loading = null;
                reject(new Error('Failed to load ApexCharts'));
            };
            document.head.appendChild(script);
        });

        return loading;
    }

    function themeColors() {
        var root = document.documentElement;
        var styles = getComputedStyle(root);
        var isDark = root.classList.contains('dark');

        return {
            isDark: isDark,
            teal: styles.getPropertyValue('--jalen-teal-500').trim() || '#5c6bc6',
            text: isDark
                ? (styles.getPropertyValue('--jalen-dark-text').trim() || '#E8EAF6')
                : (styles.getPropertyValue('--jalen-graphite').trim() || '#1A2332'),
            muted: isDark
                ? (styles.getPropertyValue('--jalen-dark-muted').trim() || '#A8A9BB')
                : (styles.getPropertyValue('--jalen-muted').trim() || '#5A6B7D'),
            track: isDark ? 'rgba(255,255,255,0.08)' : 'rgba(11,31,51,0.08)',
            // 提示框始终高对比：深底浅字 / 浅底深字，避免系列色当背景洗白文字
            tipBg: isDark ? '#1e1e2d' : '#ffffff',
            tipBorder: isDark ? '#3a3c52' : '#d9dee7',
            tipText: isDark ? '#E8EAF6' : '#252d37',
        };
    }

    function stripNulls(value) {
        if (Array.isArray(value)) {
            return value.map(stripNulls);
        }
        if (value && typeof value === 'object') {
            var out = {};
            Object.keys(value).forEach(function (key) {
                if (value[key] === null) {
                    return;
                }
                out[key] = stripNulls(value[key]);
            });
            return out;
        }
        return value;
    }

    function decorateOptions(options) {
        var theme = themeColors();
        var next = stripNulls(JSON.parse(JSON.stringify(options || {})));

        next.colors = next.colors && next.colors.length ? next.colors : [theme.teal];
        next.chart = next.chart || {};
        next.chart.foreColor = theme.text;
        next.chart.background = 'transparent';
        next.chart.animations = Object.assign({ enabled: true, speed: 400 }, next.chart.animations || {});

        // 统一 tooltip 高对比，覆盖 Apex 默认「系列色底 + 浅字」
        if (next.tooltip !== false) {
            next.tooltip = Object.assign({}, next.tooltip || {});
            if (next.tooltip.enabled !== false) {
                next.tooltip.theme = theme.isDark ? 'dark' : 'light';
                next.tooltip.style = Object.assign(
                    { fontSize: '12px', fontFamily: 'inherit' },
                    next.tooltip.style || {}
                );
                next.tooltip.cssClass = 'jalen-apex-tooltip';
            }
        }

        if (next.chart.type === 'radialBar') {
            next.plotOptions = next.plotOptions || {};
            next.plotOptions.radialBar = next.plotOptions.radialBar || {};
            next.plotOptions.radialBar.track = Object.assign(
                { background: theme.track },
                next.plotOptions.radialBar.track || {}
            );

            var dataLabels = next.plotOptions.radialBar.dataLabels || {};
            var valueLabel = dataLabels.value || {};
            if (valueLabel.show !== false) {
                valueLabel.color = theme.text;
                dataLabels.value = valueLabel;
            }

            var nameLabel = dataLabels.name || {};
            if (nameLabel.show) {
                nameLabel.color = theme.muted;
                dataLabels.name = nameLabel;
            }

            next.plotOptions.radialBar.dataLabels = dataLabels;

            if (!next.labels || !next.labels.length) {
                next.labels = [''];
            }
        }

        return next;
    }

    function showFallback(el, err) {
        if (typeof console !== 'undefined' && console.warn) {
            console.warn('[jalen-metrics]', err);
        }
        el.innerHTML = '<div class="jalen-metric-chart-fallback">图表加载失败</div>';
    }

    function registerAlpineData() {
        if (alpineRegistered) {
            return;
        }
        if (!window.Alpine || typeof window.Alpine.data !== 'function') {
            return;
        }

        alpineRegistered = true;

        window.Alpine.data('jalenApexChart', function (options) {
            return {
                chart: null,
                options: options || {},
                initChart: function (el) {
                    var self = this;
                    if (!el) {
                        return;
                    }

                    loadApex()
                        .then(function (ApexCharts) {
                            if (self.chart) {
                                try {
                                    self.chart.destroy();
                                } catch (e) {}
                                self.chart = null;
                            }

                            el.innerHTML = '';
                            self.chart = new ApexCharts(el, decorateOptions(self.options));
                            return self.chart.render();
                        })
                        .catch(function (err) {
                            showFallback(el, err);
                        });
                },
                destroy: function () {
                    if (this.chart) {
                        try {
                            this.chart.destroy();
                        } catch (e) {}
                        this.chart = null;
                    }
                },
            };
        });
    }

    document.addEventListener('alpine:init', registerAlpineData);

    if (window.Alpine) {
        registerAlpineData();
    }

    // 预热只在页面确实有图表时做；本脚本全局加载，无条件预热会让每个后台页都拉 ~500KB 的 ApexCharts
    function warmUpIfCharts() {
        if (document.querySelector('[x-data*="jalenApexChart"]')) {
            loadApex().catch(function () {});
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', warmUpIfCharts);
    } else {
        warmUpIfCharts();
    }
})();
