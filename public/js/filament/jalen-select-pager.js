/**
 * 后台可搜索 Select：选项按页展示。
 * 静态选项在浏览器里分页；关系选项走 getPagedSearchResultsForJs。
 * 短枚举不带搜索，本脚本会跳过。
 */
(function () {
    'use strict';

    if (window.__jalenSelectPager) {
        return;
    }
    window.__jalenSelectPager = true;

    var script = document.currentScript || document.querySelector('script[data-jalen-style="select-pager"]');
    var labelPrev = (script && script.getAttribute('data-label-prev')) || 'Prev';
    var labelNext = (script && script.getAttribute('data-label-next')) || 'Next';
    var labelPage = (script && script.getAttribute('data-label-page')) || ':page / :last';

    function pageSizeOf(select) {
        var limit = Number(select.optionsLimit);
        return limit > 0 ? limit : 20;
    }

    function selectedSet(select) {
        if (!select.isMultiple || !Array.isArray(select.state)) {
            return null;
        }
        var set = {};
        select.state.forEach(function (value) {
            set[String(value)] = true;
        });
        return set;
    }

    function collectLeaves(options, selected) {
        var leaves = [];
        (options || []).forEach(function (option) {
            if (option && Array.isArray(option.options)) {
                option.options.forEach(function (groupOption) {
                    if (!groupOption || groupOption.isLabelMissing) {
                        return;
                    }
                    if (selected && selected[String(groupOption.value)]) {
                        return;
                    }
                    leaves.push({ group: option.label, option: groupOption });
                });
                return;
            }
            if (!option || option.isLabelMissing) {
                return;
            }
            if (selected && selected[String(option.value)]) {
                return;
            }
            leaves.push({ group: null, option: option });
        });
        return leaves;
    }

    function sliceLeaves(leaves, page, perPage) {
        var start = (page - 1) * perPage;
        var slice = leaves.slice(start, start + perPage);
        var grouped = [];
        var current = null;
        slice.forEach(function (leaf) {
            if (leaf.group === null) {
                current = null;
                grouped.push(leaf.option);
                return;
            }
            if (!current || current.label !== leaf.group) {
                current = { label: leaf.group, options: [] };
                grouped.push(current);
            }
            current.options.push(leaf.option);
        });
        return grouped;
    }

    function formatPage(page, lastPage) {
        return String(labelPage).replace(':page', String(page)).replace(':last', String(lastPage));
    }

    function ensurePager(select) {
        if (select.__jalenPager && select.__jalenPager.parentNode === select.dropdown) {
            return select.__jalenPager;
        }
        var bar = document.createElement('div');
        bar.className = 'jalen-select-pager';
        bar.setAttribute('data-jalen-select-pager', '1');

        var prev = document.createElement('button');
        prev.type = 'button';
        prev.className = 'jalen-select-pager__btn';
        prev.setAttribute('data-dir', 'prev');
        prev.textContent = labelPrev;

        var status = document.createElement('span');
        status.className = 'jalen-select-pager__status';

        var next = document.createElement('button');
        next.type = 'button';
        next.className = 'jalen-select-pager__btn';
        next.setAttribute('data-dir', 'next');
        next.textContent = labelNext;

        bar.appendChild(prev);
        bar.appendChild(status);
        bar.appendChild(next);

        bar.addEventListener('mousedown', function (event) {
            event.preventDefault();
            event.stopPropagation();
        });
        bar.addEventListener('click', function (event) {
            var btn = event.target.closest('button[data-dir]');
            if (!btn || btn.disabled) {
                return;
            }
            event.preventDefault();
            event.stopPropagation();
            var dir = btn.getAttribute('data-dir');
            var nextPage = (select.__jalenPage || 1) + (dir === 'next' ? 1 : -1);
            goToPage(select, nextPage);
        });

        select.__jalenPager = bar;
        return bar;
    }

    function paintPager(select, page, lastPage, total) {
        var bar = ensurePager(select);
        var show = lastPage > 1 && total > 0;
        bar.hidden = !show;
        if (!show) {
            if (bar.parentNode) {
                bar.parentNode.removeChild(bar);
            }
            return;
        }
        var prev = bar.querySelector('[data-dir="prev"]');
        var next = bar.querySelector('[data-dir="next"]');
        var status = bar.querySelector('.jalen-select-pager__status');
        prev.disabled = page <= 1;
        next.disabled = page >= lastPage;
        status.textContent = formatPage(page, lastPage);
        if (bar.parentNode !== select.dropdown) {
            select.dropdown.appendChild(bar);
        } else if (select.dropdown.lastElementChild !== bar) {
            select.dropdown.appendChild(bar);
        }
    }

    function renderLocalPage(select) {
        var orig = select.__jalenOrigRender;
        var source = select.options || [];
        var leaves = collectLeaves(source, selectedSet(select));
        var perPage = pageSizeOf(select);
        var lastPage = Math.max(1, Math.ceil(leaves.length / perPage) || 1);
        var page = Math.min(Math.max(1, select.__jalenPage || 1), lastPage);
        select.__jalenPage = page;
        select.__jalenLastPage = lastPage;
        select.__jalenTotal = leaves.length;

        var prevLimit = select.optionsLimit;
        select.options = sliceLeaves(leaves, page, perPage);
        select.optionsLimit = 0;
        select.__jalenRendering = true;
        try {
            orig();
        } finally {
            select.__jalenRendering = false;
            select.options = source;
            select.optionsLimit = prevLimit;
        }
        paintPager(select, page, lastPage, leaves.length);
        if (select.isOpen && typeof select.positionDropdown === 'function') {
            select.positionDropdown();
        }
    }

    function renderServerPage(select) {
        var orig = select.__jalenOrigRender;
        var prevLimit = select.optionsLimit;
        select.optionsLimit = 0;
        select.__jalenRendering = true;
        try {
            orig();
        } finally {
            select.__jalenRendering = false;
            select.optionsLimit = prevLimit;
        }
        paintPager(
            select,
            select.__jalenPage || 1,
            select.__jalenLastPage || 1,
            select.__jalenTotal || 0
        );
        if (select.isOpen && typeof select.positionDropdown === 'function') {
            select.positionDropdown();
        }
    }

    function goToPage(select, page) {
        var lastPage = select.__jalenLastPage || 1;
        page = Math.min(Math.max(1, page), lastPage);
        select.__jalenPage = page;
        if (select.__jalenServer) {
            loadServerPage(select, page);
            return;
        }
        select.renderOptions();
    }

    function loadServerPage(select, page) {
        var alpine = select.__jalenAlpine;
        if (!alpine || typeof alpine.$callSchemaComponentMethod !== 'function') {
            select.renderOptions();
            return;
        }
        var requestId = (select.__jalenRequestId || 0) + 1;
        select.__jalenRequestId = requestId;
        select.isSearching = true;
        if (typeof select.showLoadingState === 'function') {
            select.showLoadingState(true);
        }
        Promise.resolve(
            alpine.$callSchemaComponentMethod(
                'getPagedSearchResultsForJs',
                { search: select.searchQuery || '', page: page },
                { async: true }
            )
        ).then(function (result) {
            if (select.isDestroyed || requestId !== select.__jalenRequestId || !select.isOpen) {
                return;
            }
            var payload = result && typeof result === 'object' ? result : {};
            var options = Array.isArray(payload.options) ? payload.options : [];
            select.options = options;
            if (!select.searchQuery) {
                select.originalOptions = JSON.parse(JSON.stringify(options));
            }
            if (typeof select.populateLabelRepositoryFromOptions === 'function') {
                select.populateLabelRepositoryFromOptions(options);
            }
            select.__jalenPage = Number(payload.page) || page;
            select.__jalenLastPage = Number(payload.lastPage) || 1;
            select.__jalenTotal = Number(payload.total) || 0;
            select.isSearching = false;
            if (typeof select.hideLoadingState === 'function') {
                select.hideLoadingState();
            }
            select.renderOptions();
            if (options.length === 0 && typeof select.showNoResultsMessage === 'function' && select.searchQuery) {
                select.showNoResultsMessage();
            }
        }).catch(function () {
            if (select.isDestroyed || requestId !== select.__jalenRequestId) {
                return;
            }
            select.isSearching = false;
            if (typeof select.hideLoadingState === 'function') {
                select.hideLoadingState();
            }
            if (typeof select.showOptionsError === 'function') {
                select.showOptionsError();
            }
        });
    }

    function enhance(root) {
        if (!window.Alpine || typeof window.Alpine.$data !== 'function') {
            return;
        }
        var alpine;
        try {
            alpine = window.Alpine.$data(root);
        } catch (error) {
            return;
        }
        var select = alpine && alpine.select;
        if (!select) {
            root.__jalenSelectRetry = (root.__jalenSelectRetry || 0) + 1;
            if (root.__jalenSelectRetry < 25) {
                setTimeout(function () {
                    enhance(root);
                }, 40);
            }
            return;
        }
        if (select.__jalenPaged || !select.isSearchable) {
            return;
        }
        select.__jalenPaged = true;
        select.__jalenAlpine = alpine;
        select.__jalenServer = !!select.hasDynamicSearchResults;
        select.__jalenPage = 1;
        select.__jalenOrigRender = select.renderOptions.bind(select);

        select.renderOptions = function () {
            if (select.__jalenRendering) {
                return select.__jalenOrigRender();
            }
            if (select.isSearching || select.hasOptionsError || (select.isLoadingOptions && (!select.searchQuery || !select.hasDynamicSearchResults))) {
                return select.__jalenOrigRender();
            }
            if (select.__jalenServer) {
                renderServerPage(select);
                return;
            }
            renderLocalPage(select);
        };

        var origHandle = select.handleSearch.bind(select);
        select.handleSearch = function (event) {
            if (select.isDestroyed || !select.isOpen) {
                return;
            }
            select.__jalenPage = 1;
            if (!select.__jalenServer) {
                origHandle(event);
                return;
            }
            var query = String(event.target.value || '').trim();
            select.searchQuery = query;
            select.hasOptionsError = false;
            select.activeSearchId = (select.activeSearchId || 0) + 1;
            if (typeof select.setActiveOption === 'function') {
                select.setActiveOption(null);
            }
            if (select.searchTimeout) {
                clearTimeout(select.searchTimeout);
            }
            var debounce = Number(select.searchDebounce);
            if (!isFinite(debounce) || debounce < 0) {
                debounce = 300;
            }
            select.isSearching = true;
            if (typeof select.showLoadingState === 'function') {
                select.showLoadingState(true);
            }
            select.searchTimeout = setTimeout(function () {
                select.searchTimeout = null;
                loadServerPage(select, 1);
            }, debounce);
        };

        var origOpen = select.openDropdown.bind(select);
        select.openDropdown = async function () {
            select.__jalenPage = 1;
            await origOpen();
            if (!select.isOpen) {
                return;
            }
            if (select.__jalenServer) {
                loadServerPage(select, 1);
                return;
            }
            select.renderOptions();
        };
    }

    function scan() {
        document.querySelectorAll('.fi-select-input').forEach(enhance);
    }

    var queued = false;
    function queueScan() {
        if (queued) {
            return;
        }
        queued = true;
        requestAnimationFrame(function () {
            queued = false;
            scan();
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', scan);
    } else {
        scan();
    }

    var observer = new MutationObserver(queueScan);
    observer.observe(document.documentElement, { childList: true, subtree: true });
    document.addEventListener('livewire:navigated', scan);
})();
