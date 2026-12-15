</main>
</div>
<script>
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
<footer class="site-footer">&copy; <?= date('Y') ?> All rights reserved. Designed by Mr. Chea Saroeurn | Tel: +855 98 944 686</footer>
</body>
</html>
