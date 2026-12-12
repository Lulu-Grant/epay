/* 脚本出错提示：由 admin/head.php、user/head.php 内联输出到 <head> 最前面（不能作为外部文件加载，它本身不能依赖网络）。
 * 本站脚本加载失败（404、CDN 返回验证页面等）或执行出错（比如 CDN/浏览器缓存了不完整的文件）时，
 * 在页面底部写出是哪个文件、什么原因，列表不再一直停在"正在查询列表…"。只用 ES5，老浏览器也能执行。 */
(function (window, document) {
    'use strict';
    var origin = location.protocol + '//' + location.host;
    var box = null;
    var seen = {};
    var failed = false;
    var tipNode = null;

    function put(text) {
        if (!box) {
            box = document.createElement('div');
            box.className = 'script-error';
            box.setAttribute('role', 'alert');
            tipNode = document.createElement('div');
            tipNode.className = 'script-error-tip';
            tipNode.textContent = '请刷新页面；仍不行请清除浏览器缓存后再试，并把这条提示截图发给管理员。';
            box.appendChild(tipNode);
            document.body.appendChild(box);
        }
        var line = document.createElement('div');
        line.textContent = text;
        box.insertBefore(line, tipNode);
    }
    function show(text) {
        if (seen[text]) return;
        seen[text] = true;
        failed = true;
        if (document.body) put(text);
        else document.addEventListener('DOMContentLoaded', function () { put(text); });
    }
    function local(url) {
        return typeof url === 'string' && url.indexOf(origin + '/') === 0 ? url.slice(origin.length) : '';
    }

    window.addEventListener('error', function (e) {
        var el = e.target;
        if (el && el !== window && (el.tagName === 'SCRIPT' || el.tagName === 'LINK')) {
            var url = el.src || el.href || '';
            var name = local(url);
            if (!name) return;
            show('页面文件加载失败：' + name);
            // 再取一次（跳过浏览器缓存），看服务器/CDN 实际返回的是什么
            if (window.fetch) {
                window.fetch(url, { cache: 'reload', credentials: 'same-origin' }).then(function (r) {
                    show(name + ' 现在返回 HTTP ' + r.status + '，类型 ' + (r.headers.get('content-type') || '未知'));
                })['catch'](function () {
                    show(name + ' 现在仍无法访问（网络错误）');
                });
            }
            return;
        }
        // 只报本站 /assets/ 下脚本里的错误（jQuery 会把 ready 回调里的错误转抛到 jquery.min.js，也会被报出）；
        // 极验验证码连不上自家服务器时 gt.js 会抛"网络错误"，验证码自己有提示，这里不重复
        var file = local(e.filename);
        if (file.indexOf('/assets/') === 0 && file.indexOf('/assets/cdn/geetest/') !== 0) {
            show('页面脚本出错：' + (e.message || '未知错误') + '（' + file + ':' + (e.lineno || 0) + '）');
        }
    }, true);

    // 页面加载完还停在"正在查询列表…"的状态行，改成指向底部提示（表格已建好说明列表能显示，只是部分功能缺失）
    // jQuery 3 的 ready 回调是异步执行的，load 之后稍等再看表格有没有建好
    window.addEventListener('load', function () { window.setTimeout(markStatusRows, 500); });
    function markStatusRows() {
        if (!failed) return;
        var rows = document.querySelectorAll('.list-read-status[data-list-status]');
        for (var i = 0; i < rows.length; i++) {
            var span = rows[i].querySelector('span');
            if (!span || span.textContent !== '正在查询列表…') continue;
            var table = document.querySelector(rows[i].getAttribute('data-list-status'));
            var built = table && table.parentNode && table.parentNode.closest && table.parentNode.closest('.bootstrap-table');
            span.textContent = built ? '部分页面功能未加载，原因见页面底部提示。' : '列表未能加载，原因见页面底部提示。';
            rows[i].className += ' text-danger';
        }
    }
})(window, document);
