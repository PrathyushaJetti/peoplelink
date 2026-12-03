<?php
/* One-time data changes. They run once, automatically, the first time the site loads after a deploy
   (pl_ensure_schema runs again whenever PL_MIGRATIONS_VERSION changes). Every step is safe to run twice. */
if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) { http_response_code(404); exit; }

const PL_MIGRATIONS_VERSION = 5;
// community icons (Issue 6): the icon the admin picked and an optional uploaded icon image; empty = the default icon
pl_need_column('communities', 'icon', 'VARCHAR(40) NULL');
pl_need_column('communities', 'icon_image', 'VARCHAR(500) NULL');
// Issue 12: each community's own identity - culture, festivals, activities, more images and a photo gallery (Admin -> Communities)
pl_need_column('communities', 'culture', 'TEXT NULL');
pl_need_column('communities', 'festivals', 'TEXT NULL');
pl_need_column('communities', 'activities', 'TEXT NULL');
pl_need_column('communities', 'history_image', 'VARCHAR(500) NULL');
pl_need_column('communities', 'culture_image', 'VARCHAR(500) NULL');
pl_need_column('communities', 'gallery', 'TEXT NULL');
/* old community links that now open another community (?c=rajaka -> Chakali/Rajaka) */
const PL_COMMUNITY_ALIASES = ['rajaka' => 'chakali'];

function pl_run_migrations(): void {
    $done = (string)(rows("SELECT v FROM settings WHERE k='migrations_done'")[0]['v'] ?? '');
    $done = $done === '' ? [] : explode(',', $done);
    foreach (['2026_11_communities' => 'pl_migrate_2026_11_communities', '2026_12_job_codes' => 'pl_migrate_2026_12_job_codes', '2026_12_master_prefill' => 'pl_migrate_2026_12_master_prefill', '2026_12_filter_lists' => 'pl_migrate_2026_12_filter_lists'] as $key => $fn) {
        if (in_array($key, $done, true)) continue;
        try { $fn(); $done[] = $key; }
        catch (Throwable $e) { error_log('PL migration ' . $key . ': ' . $e->getMessage()); continue; }
        db()->prepare("INSERT INTO settings (k, v) VALUES ('migrations_done', ?) ON DUPLICATE KEY UPDATE v=VALUES(v)")->execute([implode(',', $done)]);
    }
}

/* Issue 5: Chakali and Rajaka become one community "Chakali/Rajaka"; add Koya, Christian and Muslim. */
function pl_migrate_2026_11_communities(): void {
    $chakali = rows("SELECT * FROM communities WHERE slug='chakali' LIMIT 1")[0] ?? null;
    $rajaka = rows("SELECT * FROM communities WHERE slug='rajaka' LIMIT 1")[0] ?? null;
    if (!$chakali && $rajaka) { // only Rajaka exists: it becomes the merged community
        db()->prepare("UPDATE communities SET slug='chakali' WHERE id=?")->execute([$rajaka['id']]);
        $chakali = $rajaka; $rajaka = null;
    }
    if ($chakali) {
        $seed = array_values(array_filter(json_decode((string)@file_get_contents(__DIR__ . '/communities-seed.json'), true) ?: [], fn($i) => $i['title'] === 'Chakali/Rajaka'))[0] ?? [];
        db()->prepare("UPDATE communities SET name='Chakali/Rajaka', is_active=1, about=?, intro=?, history=? WHERE id=?")
            ->execute([$seed['about'] ?? $chakali['about'], $seed['intro'] ?? $chakali['intro'], $seed['history'] ?? $chakali['history'], $chakali['id']]);
    }
    if ($chakali && $rajaka && (int)$rajaka['id'] !== (int)$chakali['id']) {
        // everything that belonged to Rajaka (members, families, matrimony, jobs, listings, packages ...) moves to Chakali/Rajaka
        $from = (int)$rajaka['id']; $to = (int)$chakali['id'];
        foreach (array_column(rows("SELECT table_name t FROM information_schema.columns WHERE table_schema=DATABASE() AND column_name='community_id'"), 't') as $t) {
            if ($t === 'communities') continue;
            try { db()->prepare("UPDATE `$t` SET community_id=? WHERE community_id=?")->execute([$to, $from]); }
            catch (Throwable $e) { db()->prepare("UPDATE IGNORE `$t` SET community_id=? WHERE community_id=?")->execute([$to, $from]); } // a unique key clash keeps the Chakali row
        }
        try { db()->prepare("UPDATE IGNORE master_values SET parent_id=? WHERE field_key='sub_community' AND parent_id=?")->execute([$to, $from]); } catch (Throwable $e) {}
        db()->prepare('UPDATE communities SET is_active=0 WHERE id=?')->execute([$from]);
        pl_audit('community:merged', 'communities', $to, 'Rajaka merged into Chakali/Rajaka', $to);
    }
    pl_seed_communities(); // adds Koya, Christian and Muslim (with their introduction text)
}

/* Jobs specification: every existing job gets its public Job ID (PLJ1005 ...), like new jobs do */
function pl_migrate_2026_12_job_codes(): void {
    db()->exec("UPDATE jobs SET job_code=CONCAT('PLJ', 1000 + id) WHERE job_code IS NULL OR job_code=''");
}

/* Issue 10: dropdown lists start filled with the values members already saved (sub-caste, gothram, degree, designation, company ...) */
function pl_migrate_2026_12_master_prefill(): void {
    if (function_exists('pl_master_import')) pl_master_import();
}

/* Issue 16: the new filter lists (Country, Industry) start with common values */
function pl_migrate_2026_12_filter_lists(): void {
    if (function_exists('pl_master_start_values')) pl_master_start_values();
}
