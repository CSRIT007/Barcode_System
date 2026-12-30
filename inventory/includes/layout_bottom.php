</main>
</div>
<script>
    (function () {
        var form = document.getElementById('top-search-form');
        var input = document.getElementById('top-search-q');
        var box = document.getElementById('top-search-suggest');
        if (!form || !input || !box) return;
        var timer = null;
        var items = [];
        var active = -1;

        function hide() {
            box.classList.remove('open');
            box.hidden = true;
            items = [];
            active = -1;
        }
        function showHtml(html) {
            box.innerHTML = html;
            box.hidden = false;
            box.classList.add('open');
            items = Array.prototype.slice.call(box.querySelectorAll('a'));
            active = -1;
        }
        function paint() {
            items.forEach(function (el, i) {
                el.classList.toggle('active', i === active);
            });
            if (active >= 0 && items[active]) {
                items[active].scrollIntoView({ block: 'nearest' });
            }
        }
        function render(results, q) {
            if (!results.length) {
                showHtml('<div class="sg-empty">No match for “' + q.replace(/[<>&]/g, '') + '”</div>');
                return;
            }
            var html = results.map(function (row) {
                return '<a href="' + row.href + '"><div class="sg-group">' + row.group + '</div><div class="sg-title">' +
                    row.title.replace(/[<>&]/g, '') + '</div><div class="sg-hint">' +
                    (row.hint || '').replace(/[<>&]/g, '') + '</div></a>';
            }).join('');
            showHtml(html);
        }
        function lookup() {
            var q = (input.value || '').trim();
            if (q.length < 1) {
                hide();
                return;
            }
            fetch('search.php?ajax=1&q=' + encodeURIComponent(q), { credentials: 'same-origin' })
                .then(function (res) { return res.json(); })
                .then(function (data) {
                    if ((input.value || '').trim() !== q) return;
                    render(data.results || [], q);
                })
                .catch(function () {});
        }
        input.addEventListener('input', function () {
            clearTimeout(timer);
            timer = setTimeout(lookup, 180);
        });
        input.addEventListener('focus', function () {
            if ((input.value || '').trim()) lookup();
        });
        input.addEventListener('keydown', function (event) {
            if (!box.classList.contains('open') || !items.length) return;
            if (event.key === 'ArrowDown') {
                event.preventDefault();
                active = (active + 1) % items.length;
                paint();
            } else if (event.key === 'ArrowUp') {
                event.preventDefault();
                active = (active - 1 + items.length) % items.length;
                paint();
            } else if (event.key === 'Enter' && active >= 0 && items[active]) {
                event.preventDefault();
                window.location.href = items[active].href;
            } else if (event.key === 'Escape') {
                hide();
            }
        });
        document.addEventListener('click', function (event) {
            if (!form.contains(event.target) && !box.contains(event.target)) hide();
        });
    })();
    (function () {
        var root = document.documentElement;
        var toggle = document.getElementById('theme-toggle');
        var icon = document.getElementById('theme-icon');
        var navToggle = document.getElementById('nav-toggle');

        function isMobileNav() {
            return window.matchMedia('(max-width: 760px)').matches;
        }
        function setNavCollapsed(collapsed) {
            root.classList.toggle('nav-collapsed', collapsed);
            if (!isMobileNav()) {
                try { localStorage.setItem('navCollapsed', collapsed ? '1' : '0'); } catch (e) {}
            }
        }
        if (navToggle) {
            navToggle.addEventListener('click', function () {
                setNavCollapsed(!root.classList.contains('nav-collapsed'));
            });
        }
        var backdrop = document.getElementById('nav-backdrop');
        if (backdrop) {
            backdrop.addEventListener('click', function () { setNavCollapsed(true); });
        }

        if (!toggle || !icon) return;

        var SUN = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M4.93 19.07l1.41-1.41M17.66 6.34l1.41-1.41"/></svg>';
        var MOON = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79Z"/></svg>';

        function reflectIcon() {
            var isDark = root.getAttribute('data-theme') === 'dark';
            icon.innerHTML = isDark ? SUN : MOON;
        }
        reflectIcon();

        toggle.addEventListener('click', function () {
            var next = root.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
            root.setAttribute('data-theme', next);
            try { localStorage.setItem('theme', next); } catch (e) {}
            reflectIcon();
        });
    })();
</script>
<script>
    (function () {
        document.querySelectorAll('.expense-type-wrap').forEach(function (wrap) {
            var select = wrap.querySelector('select[name="category"]');
            var extra = wrap.querySelector('input[name="category_new"]');
            if (!select || !extra) return;
            function sync() {
                var isNew = select.value === '__new__';
                extra.hidden = !isNew;
                extra.required = isNew;
                if (isNew) extra.focus();
            }
            select.addEventListener('change', sync);
            sync();
        });
    })();
</script>
<?= csrfFormScript() ?>
<footer class="site-footer">&copy; <?= date('Y') ?> All rights reserved. Designed by Mr. Chea Saroeurn | Tel: +855 98 944 686</footer>
</body>
</html>
