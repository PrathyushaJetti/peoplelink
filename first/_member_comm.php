<?php
// The logged-in member's own community (members are locked to one community; admins and visitors are not).
// Returns the community row, or null for visitors, admins and members who have not chosen yet.
if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) { http_response_code(404); exit; }
require_once dirname(__DIR__) . '/matrimoney/includes/community_icons.php'; // pl_comm_icon() for the menus and header button
if (!function_exists('pl_member_comm')) {
    function pl_member_comm(): ?array {
        static $done = false, $comm = null;
        if ($done) return $comm;
        $done = true;
        if (session_status() === PHP_SESSION_NONE) @session_start();
        $uid = (int)($_SESSION['uid'] ?? 0);
        if (!$uid || !function_exists('db')) return null;
        try {
            $st = db()->prepare("SELECT c.* FROM users u JOIN communities c ON c.id=u.community_id WHERE u.id=? AND u.role<>'admin'");
            $st->execute([$uid]);
            $comm = $st->fetch(PDO::FETCH_ASSOC) ?: null;
        } catch (Throwable $e) { $comm = null; }
        return $comm;
    }
}
