<?php
// The two store buttons. The links are set in Admin -> Settings; until then they open the app page.
if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) { http_response_code(404); exit; }
require_once dirname(__DIR__) . '/matrimoney/includes/bridge.php';
if (!function_exists('pl_app_button')) {
    function pl_app_css(): string {
        static $done = false; if ($done) return ''; $done = true;
        return '<link rel="stylesheet" href="/peoplelink/first/css/app-download.css?v=' . @filemtime(__DIR__ . '/css/app-download.css') . '">';
    }
    function pl_app_button(string $store, bool $big = false): string {
        $url = pl_app_links()[$store];
        [$name, $get, $svg] = $store === 'android'
            ? ['Google Play', 'Get it on', '<svg viewBox="0 0 24 24" aria-hidden="true"><path fill="#4285F4" d="M3.6 1.9 13.4 12 3.6 22.1c-.4-.2-.6-.6-.6-1.1V3c0-.5.2-.9.6-1.1z"/><path fill="#EA4335" d="M3.6 1.9c.3-.2.8-.2 1.2 0L16.9 8.6 13.4 12z"/><path fill="#FBBC04" d="m16.9 8.6 4 2.3c.8.5.8 1.7 0 2.2l-4 2.3-3.5-3.4z"/><path fill="#34A853" d="m13.4 12 3.5 3.4-12.1 6.7c-.4.2-.9.2-1.2 0z"/></svg>']
            : ['App Store', 'Download on the', '<svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12.152 6.896c-.948 0-2.415-1.078-3.96-1.04-2.04.027-3.91 1.183-4.961 3.014-2.117 3.675-.546 9.103 1.519 12.09 1.013 1.454 2.208 3.09 3.792 3.039 1.52-.065 2.09-.987 3.935-.987 1.831 0 2.35.987 3.96.948 1.637-.026 2.676-1.48 3.676-2.948 1.156-1.688 1.636-3.325 1.662-3.415-.039-.013-3.182-1.221-3.22-4.857-.026-3.04 2.48-4.494 2.597-4.559-1.429-2.09-3.623-2.324-4.39-2.376-2-.156-3.675 1.09-4.61 1.09zM15.53 3.83c.843-1.012 1.4-2.427 1.245-3.83-1.207.052-2.662.805-3.532 1.818-.78.896-1.454 2.338-1.273 3.714 1.338.104 2.715-.688 3.559-1.701"/></svg>'];
        $say = $url !== '' ? $get : 'Coming soon on';
        return '<a class="pl-app-btn" href="' . htmlspecialchars($url !== '' ? $url : '/peoplelink/first/coming-soon.php#app', ENT_QUOTES, 'UTF-8') . '"' . ($url !== '' ? ' target="_blank" rel="noopener"' : '')
            . ($big ? '>' . $svg . '<span><small>' . $say . '</small><strong>' . $name . '</strong></span>' : ' title="' . $say . ' ' . $name . '" aria-label="' . $say . ' ' . $name . '">' . $svg . '<span>' . $name . '</span>') . '</a>';
    }
}
