/**
 * Jalen Visual Edit
 *
 * DOM 契约：
 * - data-ve-edit="path"  可编辑节点（path 写入 patches）
 * - data-ve-label="文案" 悬停提示
 * - data-ve-html="1"     HTML 段落，弹窗编辑
 *
 * 启动：window.JalenVisualEdit.init({ saveUrl, csrf, seo? })
 */
(function (global) {
  'use strict';

  function init(options) {
    const SAVE_URL = options.saveUrl;
    const CSRF_TOKEN = options.csrf || '';
    const seoConfig = options.seo || null;

    const exitBtn = document.getElementById('jalen-ve-exit');
    const saveBtn = document.getElementById('jalen-ve-save');
    const revertBtn = document.getElementById('jalen-ve-revert');
    const countEl = document.getElementById('jalen-ve-count');
    const tooltip = document.getElementById('jalen-ve-tooltip');
    const toastEl = document.getElementById('jalen-ve-toast');

    const htmlModal = document.getElementById('jalen-ve-html-modal');
    const htmlTitle = document.getElementById('jalen-ve-html-title');
    const htmlInput = document.getElementById('jalen-ve-html-input');
    const htmlCancel = document.getElementById('jalen-ve-html-cancel');
    const htmlApply = document.getElementById('jalen-ve-html-apply');

    const seoBtn = document.getElementById('jalen-ve-seo-btn');
    const seoModal = document.getElementById('jalen-ve-seo-modal');
    const seoTitleInput = document.getElementById('jalen-ve-seo-title');
    const seoDescriptionInput = document.getElementById('jalen-ve-seo-desc');
    const seoKeywordsInput = document.getElementById('jalen-ve-seo-keywords');
    const seoCancel = document.getElementById('jalen-ve-seo-cancel');
    const seoApply = document.getElementById('jalen-ve-seo-apply');

    let isEditing = false;
    let activeHtmlEl = null;
    const originals = new Map();
    const patches = new Map();

    const seoOriginals = seoConfig
      ? {
          [seoConfig.titleKey || 'seo_title']: seoTitleInput ? seoTitleInput.value : '',
          [seoConfig.descriptionKey || 'seo_description']: seoDescriptionInput ? seoDescriptionInput.value : '',
          [seoConfig.keywordsKey || 'seo_keywords']: seoKeywordsInput ? seoKeywordsInput.value : '',
        }
      : {};

    function showToast(msg, type) {
      toastEl.textContent = msg;
      toastEl.className = 'jalen-ve-toast is-' + (type || 'success');
      toastEl.style.display = 'block';
      clearTimeout(showToast._t);
      showToast._t = setTimeout(function () {
        toastEl.style.display = 'none';
      }, 2800);
    }

    function updateStatus() {
      const n = patches.size;
      if (n > 0) {
        countEl.textContent = '已修改 ' + n + ' 项（记得点保存）';
        countEl.classList.add('has-dirty');
        saveBtn.disabled = false;
        revertBtn.disabled = false;
      } else {
        countEl.textContent = '未修改（点击页面任意虚线文字即可直接改）';
        countEl.classList.remove('has-dirty');
        saveBtn.disabled = true;
        revertBtn.disabled = true;
      }
    }

    function getEditableNodes() {
      return Array.from(document.querySelectorAll('[data-ve-edit]'));
    }

    function readValue(el) {
      return el.dataset.veHtml === '1'
        ? el.innerHTML.trim()
        : (el.innerText || '').replace(/\r\n/g, '\n').trim();
    }

    function markChanged(el) {
      const key = el.dataset.veEdit;
      const orig = originals.get(key) ?? '';
      const curr = readValue(el);
      if (curr !== orig) {
        patches.set(key, curr);
        el.classList.add('jalen-ve-dirty');
      } else {
        patches.delete(key);
        el.classList.remove('jalen-ve-dirty');
      }
      updateStatus();
    }

    function enableEdit() {
      isEditing = true;
      document.body.classList.add('jalen-ve-active');
      getEditableNodes().forEach(function (el) {
        const key = el.dataset.veEdit;
        if (!originals.has(key)) {
          originals.set(key, readValue(el));
        }
        if (el.dataset.veHtml !== '1') {
          el.setAttribute('contenteditable', 'true');
          el.setAttribute('spellcheck', 'false');
        }
      });
      updateStatus();
    }

    function leaveEditPage() {
      if (patches.size > 0 && !window.confirm('有未保存修改，确定退出可视化编辑？')) {
        return;
      }
      const url = new URL(window.location.href);
      url.searchParams.delete('ve');
      window.location.href = url.pathname + (url.search ? url.search : '') + url.hash;
    }

    document.addEventListener(
      'click',
      function (e) {
        if (!isEditing) return;
        const target = e.target.closest('[data-ve-edit]');
        if (!target) return;

        if (target.closest('a, button, summary')) {
          e.preventDefault();
          e.stopPropagation();
        }

        if (target.dataset.veHtml === '1') {
          e.preventDefault();
          activeHtmlEl = target;
          htmlTitle.textContent = '编辑：' + (target.dataset.veLabel || target.dataset.veEdit);
          htmlInput.value = target.innerHTML.trim();
          htmlModal.classList.add('is-open');
          setTimeout(function () {
            htmlInput.focus();
          }, 30);
        }
      },
      true
    );

    document.addEventListener('input', function (e) {
      if (!isEditing) return;
      const target = e.target.closest('[data-ve-edit]');
      if (!target || target.dataset.veHtml === '1') return;
      markChanged(target);
    });

    document.addEventListener('mouseover', function (e) {
      if (!isEditing) return;
      const target = e.target.closest('[data-ve-edit]');
      if (!target) {
        tooltip.style.display = 'none';
        return;
      }
      const label = target.dataset.veLabel || target.dataset.veEdit;
      tooltip.textContent = target.dataset.veHtml === '1' ? label + '（点击弹窗编辑）' : label;
      const rect = target.getBoundingClientRect();
      tooltip.style.display = 'block';
      tooltip.style.left =
        Math.max(8, Math.min(window.innerWidth - tooltip.offsetWidth - 8, rect.left)) + 'px';
      tooltip.style.top = Math.max(60, rect.top - 26) + 'px';
    });

    if (htmlCancel) {
      htmlCancel.addEventListener('click', function () {
        htmlModal.classList.remove('is-open');
        activeHtmlEl = null;
      });
    }
    if (htmlApply) {
      htmlApply.addEventListener('click', function () {
        if (!activeHtmlEl) return;
        activeHtmlEl.innerHTML = htmlInput.value.trim();
        markChanged(activeHtmlEl);
        htmlModal.classList.remove('is-open');
        activeHtmlEl = null;
      });
    }

    if (seoBtn && seoModal) {
      seoBtn.addEventListener('click', function () {
        seoModal.classList.add('is-open');
      });
      seoCancel.addEventListener('click', function () {
        seoModal.classList.remove('is-open');
      });
      seoApply.addEventListener('click', function () {
        const pairs = [
          [seoConfig.titleKey || 'seo_title', seoTitleInput.value.trim()],
          [seoConfig.descriptionKey || 'seo_description', seoDescriptionInput.value.trim()],
          [seoConfig.keywordsKey || 'seo_keywords', seoKeywordsInput.value.trim()],
        ];
        pairs.forEach(function (pair) {
          const key = pair[0];
          const val = pair[1];
          if (val !== seoOriginals[key]) {
            patches.set(key, val);
          } else {
            patches.delete(key);
          }
        });
        updateStatus();
        seoModal.classList.remove('is-open');
        showToast('SEO 修改已暂存，点击顶部「保存修改」生效');
      });
    }

    revertBtn.addEventListener('click', function () {
      getEditableNodes().forEach(function (el) {
        const key = el.dataset.veEdit;
        if (!originals.has(key)) return;
        const orig = originals.get(key);
        if (el.dataset.veHtml === '1') {
          el.innerHTML = orig;
        } else {
          el.innerText = orig;
        }
        el.classList.remove('jalen-ve-dirty');
      });
      if (seoConfig && seoTitleInput) {
        seoTitleInput.value = seoOriginals[seoConfig.titleKey || 'seo_title'] || '';
        seoDescriptionInput.value = seoOriginals[seoConfig.descriptionKey || 'seo_description'] || '';
        seoKeywordsInput.value = seoOriginals[seoConfig.keywordsKey || 'seo_keywords'] || '';
      }
      patches.clear();
      updateStatus();
      showToast('已撤销全部未保存修改');
    });

    async function saveAll() {
      if (patches.size === 0) return;
      saveBtn.disabled = true;
      saveBtn.textContent = '保存中…';

      try {
        const res = await fetch(SAVE_URL, {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            Accept: 'application/json',
            'X-CSRF-TOKEN': CSRF_TOKEN,
          },
          body: JSON.stringify({
            patches: Object.fromEntries(patches),
            html: getEditableNodes()
              .filter(function (el) { return el.dataset.veHtml === '1' && patches.has(el.dataset.veEdit); })
              .map(function (el) { return el.dataset.veEdit; }),
          }),
        });
        const json = await res.json();
        if (!res.ok || json.code !== 200) {
          throw new Error(json.message || '保存失败');
        }

        getEditableNodes().forEach(function (el) {
          const key = el.dataset.veEdit;
          if (patches.has(key)) {
            originals.set(key, readValue(el));
            el.classList.remove('jalen-ve-dirty');
          }
        });
        Object.keys(seoOriginals).forEach(function (k) {
          if (patches.has(k)) seoOriginals[k] = patches.get(k);
        });
        patches.clear();
        updateStatus();
        showToast(json.message || '保存成功', 'success');
      } catch (err) {
        showToast(err.message || '保存失败，请重试', 'error');
        saveBtn.disabled = false;
      } finally {
        saveBtn.textContent = '保存修改';
      }
    }

    saveBtn.addEventListener('click', saveAll);
    exitBtn.addEventListener('click', leaveEditPage);

    document.addEventListener('keydown', function (e) {
      if (!isEditing) return;
      if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 's') {
        e.preventDefault();
        saveAll();
      }
    });

    window.addEventListener('beforeunload', function (e) {
      if (patches.size > 0) {
        e.preventDefault();
        e.returnValue = '';
      }
    });

    enableEdit();
  }

  global.JalenVisualEdit = { init: init };
})(window);
