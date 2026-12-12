/* 管理后台 / 商户中心外壳：窄屏侧边菜单、手机筛选栏折叠。不依赖 jQuery。 */
(function (window, document) {
    'use strict';
    var body = document.body;

    // 窄屏侧边菜单：[data-lp-aside] 为开关（顶栏按钮和遮罩）
    var asideToggles = document.querySelectorAll('[data-lp-aside]');
    function setAside(open) {
        body.classList.toggle('lp-aside-open', open);
        for (var i = 0; i < asideToggles.length; i++) {
            if (asideToggles[i].hasAttribute('aria-expanded')) asideToggles[i].setAttribute('aria-expanded', open ? 'true' : 'false');
        }
    }
    for (var i = 0; i < asideToggles.length; i++) {
        asideToggles[i].addEventListener('click', function () { setAside(!body.classList.contains('lp-aside-open')); });
    }
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && body.classList.contains('lp-aside-open')) setAside(false);
    });

    // 手机筛选栏：.filter-more 里的筛选项默认收起，[data-filter-toggle] 展开；按钮上显示已改动的筛选项数
    function changedFilters(bar) {
        var n = 0;
        var fields = bar.querySelectorAll('.filter-more input:not([type=hidden]), .filter-more select');
        for (var i = 0; i < fields.length; i++) {
            var el = fields[i];
            if (el.tagName === 'SELECT') {
                var hasDefault = false;
                for (var j = 0; j < el.options.length; j++) if (el.options[j].defaultSelected) hasDefault = true;
                var opt = el.options[el.selectedIndex];
                if (opt && (hasDefault ? !opt.defaultSelected : el.selectedIndex !== 0)) n++;
            } else if (el.value !== el.defaultValue) {
                n++;
            }
        }
        return n;
    }
    function updateCount(bar) {
        var count = bar.querySelector('[data-filter-toggle] .list-filter-count');
        if (!count) return;
        var n = changedFilters(bar);
        count.textContent = n ? String(n) : '';
        count.hidden = !n;
    }
    function closestBar(node) {
        return node && node.closest ? node.closest('.list-toolbar') : null;
    }
    document.addEventListener('click', function (e) {
        var btn = e.target.closest ? e.target.closest('[data-filter-toggle]') : null;
        var bar = closestBar(btn || e.target);
        if (btn && bar) {
            var open = bar.classList.toggle('filters-open');
            btn.setAttribute('aria-expanded', open ? 'true' : 'false');
        }
        // 重置等按钮直接改值、不触发 change，点击后稍后重算
        if (bar) window.setTimeout(function () { updateCount(bar); }, 50);
    });
    document.addEventListener('change', function (e) { var bar = closestBar(e.target); if (bar) updateCount(bar); });
    document.addEventListener('input', function (e) { var bar = closestBar(e.target); if (bar) updateCount(bar); });
    // 页面脚本会按地址栏参数回填筛选项，等它们执行完再算
    window.addEventListener('load', function () {
        var bars = document.querySelectorAll('.list-toolbar');
        for (var i = 0; i < bars.length; i++) updateCount(bars[i]);
    });
})(window, document);
