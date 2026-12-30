<?php
// The bell in every header opens this panel with the latest notifications. Included once by _services_menu.php for logged-in members.
// Without JavaScript the bell is still a normal link to the Notifications page.
if (empty($_SESSION['uid'])) return;
?>
<style>
.pl-bp { position: fixed; z-index: 100000; width: 390px; max-width: calc(100vw - 20px); max-height: min(560px, calc(100vh - 90px)); display: flex; flex-direction: column; background: #fff; border: 1px solid #dfe9ef; border-radius: 16px; box-shadow: 0 18px 50px rgba(9, 43, 76, .22); font-family: Inter, system-ui, sans-serif; color: #092B4C; overflow: hidden; text-align: left; }
.pl-bp[hidden] { display: none; }
.pl-bp-top { display: flex; align-items: center; justify-content: space-between; gap: 10px; padding: 14px 16px; border-bottom: 1px solid #e8eff4; }
.pl-bp-top strong { font: 700 16px/1.3 Manrope, Inter, sans-serif; }
.pl-bp button { border: 0; background: none; padding: 4px 6px; border-radius: 6px; color: #07579D; font: 600 13px/1.3 Inter, sans-serif; cursor: pointer; }
.pl-bp button:hover { background: #edf7fc; }
.pl-bp-list { overflow-y: auto; overscroll-behavior: contain; }
.pl-bp-item { display: flex; gap: 12px; padding: 12px 16px; border-bottom: 1px solid #eef3f6; color: inherit; text-decoration: none; }
.pl-bp-item:last-child { border-bottom: 0; }
.pl-bp-item:hover { background: #f5fafd; }
.pl-bp-item.new { background: #eff7fd; }
.pl-bp-item > i { flex: none; width: 38px; height: 38px; display: grid; place-items: center; border-radius: 50%; background: #e3f0fa; color: #07579D; font-size: 16px; }
.pl-bp-item span { min-width: 0; flex: 1; display: block; }
.pl-bp-item b { display: block; font-size: 14px; font-weight: 600; line-height: 1.35; }
.pl-bp-item.new b { font-weight: 700; }
.pl-bp-item em { display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; margin-top: 2px; font-style: normal; font-size: 13px; line-height: 1.45; color: #425d70; overflow-wrap: anywhere; }
.pl-bp-item small { display: block; margin-top: 3px; font-size: 12px; color: #5c7183; }
.pl-bp-item.new::after { content: ""; flex: none; align-self: center; width: 9px; height: 9px; border-radius: 50%; background: #1689CF; }
.pl-bp-empty { padding: 34px 20px; text-align: center; color: #5c7183; font-size: 14px; line-height: 1.5; }
.pl-bp-foot { display: flex; justify-content: space-between; gap: 10px; padding: 12px 16px; border-top: 1px solid #e8eff4; }
.pl-bp-foot a { color: #07579D; font-size: 13.5px; font-weight: 600; text-decoration: none; }
.pl-bp-foot a:hover { text-decoration: underline; }
.pl-bp a:focus-visible, .pl-bp button:focus-visible { outline: 3px solid #92c5ee; outline-offset: -3px; }
/* phones: the header buttons are inside the slide-in menu, so the bell gets its own place beside the menu button */
.pl-bell-m { display: none !important; }
@media (max-width: 950px) {
    .pl-has-bell { gap: 0 !important; }
    .pl-bell-m { display: inline-flex !important; flex: none; position: relative; align-items: center; justify-content: center; width: 36px; min-width: 0; height: 42px; margin: 0 0 0 auto; color: #07579D; font-size: 21px; text-decoration: none; }
    .pl-bell-m .pl-bell-count { top: 1px; right: -1px; }
    .pl-bell-m + .pl-mobile-toggle { margin-left: 0; flex: none; }
}
@media (min-width: 420px) and (max-width: 950px) { .pl-bell-m { margin-right: 8px; } }
@media (max-width: 345px) { .pl-has-bell > .pl-logo { zoom: .84; } }
</style>
<script>
(function () {
    var url = '/peoplelink/first/profile/notifications.php', panel, bell;

    function setCount(n) {
        document.querySelectorAll('.pl-bell').forEach(function (b) {
            var c = b.querySelector('.pl-bell-count');
            if (n > 0) {
                if (!c) { c = document.createElement('span'); c.className = 'pl-bell-count'; b.appendChild(c); }
                c.textContent = n > 99 ? '99+' : n;
            } else if (c) c.remove();
            b.setAttribute('aria-label', 'Notifications' + (n > 0 ? ' (' + n + ' unread)' : ''));
        });
    }
    function place() {
        var r = bell.getBoundingClientRect(), w = panel.offsetWidth;
        panel.style.top = Math.round(r.bottom + 10) + 'px';
        panel.style.maxHeight = 'min(560px, calc(100vh - ' + Math.round(r.bottom + 22) + 'px))';
        panel.style.left = Math.round(Math.max(10, Math.min(r.right - w + 20, document.documentElement.clientWidth - w - 10))) + 'px';
    }
    function close(back) {
        if (!panel || panel.hidden) return;
        panel.hidden = true; bell.setAttribute('aria-expanded', 'false');
        if (back) bell.focus();
    }
    function fill(html) {
        panel.innerHTML = html;
        var d = panel.querySelector('[data-unread]');
        if (d) setCount(+d.dataset.unread);
    }
    function load(options) {
        return fetch(url + '?panel=1', Object.assign({ credentials: 'same-origin' }, options || {})).then(function (r) {
            if (!r.ok || r.headers.get('X-PL-Panel') !== '1') throw new Error('panel');
            return r.text();
        });
    }
    function open(b) {
        if (!document.querySelector('link[href*="bootstrap-icons"]')) {
            var l = document.createElement('link'); l.rel = 'stylesheet'; l.href = 'https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css';
            document.head.appendChild(l);
        }
        if (!panel) {
            panel = document.createElement('div'); panel.className = 'pl-bp'; panel.id = 'plBellPanel'; panel.tabIndex = -1;
            panel.setAttribute('role', 'dialog'); panel.setAttribute('aria-label', 'Notifications');
            document.body.appendChild(panel);
        }
        bell = b; bell.setAttribute('aria-expanded', 'true');
        panel.innerHTML = '<div class="pl-bp-empty">Loading your notifications…</div>';
        panel.hidden = false; place(); panel.focus({ preventScroll: true });
        load().then(function (h) { fill(h); place(); }).catch(function () { location.href = url; }); // logged out or offline: open the page
    }
    document.addEventListener('click', function (e) {
        var b = e.target.closest('.pl-bell');
        if (b && !e.ctrlKey && !e.metaKey && !e.shiftKey) {
            e.preventDefault();
            if (panel && !panel.hidden) close(); else open(b);
            return;
        }
        var all = e.target.closest('.pl-bp [data-read-all]');
        if (all) {
            all.disabled = true;
            load({ method: 'POST', body: new URLSearchParams({ op: 'all', csrf: all.dataset.readAll }) }).then(fill).catch(function () { location.href = url; });
            return;
        }
        if (panel && !panel.contains(e.target)) close();
    });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') close(true); });
    window.addEventListener('resize', function () { if (panel && !panel.hidden) place(); });
    window.addEventListener('scroll', function () { if (panel && !panel.hidden) place(); }, { passive: true });

    function phoneBell() {
        var t = document.querySelector('.pl-mobile-toggle'), top = document.querySelector('.pl-bell');
        if (!t || !top || document.querySelector('.pl-bell-m')) return;
        var a = document.createElement('a'), c = top.querySelector('.pl-bell-count');
        a.className = 'pl-bell pl-bell-m'; a.href = url;
        a.innerHTML = '<i class="fa-regular fa-bell" aria-hidden="true"></i>';
        t.parentNode.insertBefore(a, t); t.parentNode.classList.add('pl-has-bell');
        setCount(c ? parseInt(c.textContent, 10) || 0 : 0);
    }
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', phoneBell); else phoneBell();

    // new notifications show on the bell without reloading the page
    var last = Date.now();
    function count() {
        if (document.hidden || Date.now() - last < 60000) return;
        last = Date.now();
        fetch(url + '?count=1', { credentials: 'same-origin' }).then(function (r) { return r.headers.get('X-PL-Panel') === '1' ? r.json() : null; }).then(function (d) { if (d) setCount(d.unread); }).catch(function () {});
    }
    setInterval(count, 90000);
    document.addEventListener('visibilitychange', count);
})();
</script>
