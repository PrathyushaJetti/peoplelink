<?php
/* One-time data changes. They run once, automatically, the first time the site loads after a deploy
   (pl_ensure_schema runs again whenever PL_MIGRATIONS_VERSION changes). Every step is safe to run twice. */
if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) { http_response_code(404); exit; }

const PL_MIGRATIONS_VERSION = 15;
// sign-up: surname and district are saved with the account
pl_need_column('users', 'surname', 'VARCHAR(80) NULL');
pl_need_column('users', 'district', 'VARCHAR(80) NULL');
// leader level (State / District / Mandal / Local) for the Leadership page cards
pl_need_column('leaders', 'leader_level', 'VARCHAR(30) NULL');
pl_need_column('leaders', 'rejection_reason', 'VARCHAR(500) NULL');
// community icons: the icon the admin picked and an optional uploaded icon image; empty = the default icon
pl_need_column('communities', 'icon', 'VARCHAR(40) NULL');
pl_need_column('communities', 'icon_image', 'VARCHAR(500) NULL');
// Each community's own identity - culture, festivals, activities, more images and a photo gallery (Admin -> Communities)
pl_need_column('communities', 'culture', 'TEXT NULL');
pl_need_column('communities', 'festivals', 'TEXT NULL');
pl_need_column('communities', 'activities', 'TEXT NULL');
pl_need_column('communities', 'history_image', 'VARCHAR(500) NULL');
pl_need_column('communities', 'culture_image', 'VARCHAR(500) NULL');
pl_need_column('communities', 'gallery', 'TEXT NULL');
/* old community links that now open another community (?c=rajaka -> Chakali/Rajaka) */
const PL_COMMUNITY_ALIASES = ['rajaka' => 'chakali'];

function pl_run_migrations(): void {
    if (!scalar("SELECT GET_LOCK('pl_migrations', 90)")) return; // two visitors at once: the second one waits
    $done = (string)(rows("SELECT v FROM settings WHERE k='migrations_done'")[0]['v'] ?? '');
    $done = $done === '' ? [] : explode(',', $done);
    foreach (['2026_11_communities' => 'pl_migrate_2026_11_communities', '2026_12_job_codes' => 'pl_migrate_2026_12_job_codes', '2026_12_master_prefill' => 'pl_migrate_2026_12_master_prefill', '2026_12_filter_lists' => 'pl_migrate_2026_12_filter_lists', '2026_12_reports' => 'pl_migrate_2026_12_reports', '2026_12_report_reasons' => 'pl_master_start_values', '2026_12_community_content' => 'pl_migrate_2026_12_community_content', '2026_12_leaders_live' => 'pl_migrate_2026_12_leaders_live', '2026_12_email_optional' => 'pl_migrate_2026_12_email_optional', '2026_12_ads_events' => 'pl_migrate_2026_12_ads_events', '2026_12_publish_notices' => 'pl_migrate_2026_12_publish_notices', '2026_12_places' => 'pl_migrate_2026_12_places', '2026_12_near_kinds' => 'pl_migrate_2026_12_near_kinds', '2026_12_mat_alerts' => 'pl_migrate_2026_12_mat_alerts'] as $key => $fn) {
        if (in_array($key, $done, true)) continue;
        try { $fn(); $done[] = $key; }
        catch (Throwable $e) { error_log('PL migration ' . $key . ': ' . $e->getMessage()); continue; }
        db()->prepare("INSERT INTO settings (k, v) VALUES ('migrations_done', ?) ON DUPLICATE KEY UPDATE v=VALUES(v)")->execute([implode(',', $done)]);
    }
    scalar("SELECT RELEASE_LOCK('pl_migrations')");
}

/* Chakali and Rajaka become one community "Chakali/Rajaka"; add Koya, Christian and Muslim. */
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

/* email is optional at sign-up (the mobile number is then the login); empty email is saved as NULL so the unique key still works */
function pl_migrate_2026_12_email_optional(): void {
    db()->exec('ALTER TABLE users MODIFY email VARCHAR(160) NULL');
}

/* Events & Advertisements: the four ad packages, the event fee per day, the event types; ads are shown in every community */
function pl_migrate_2026_12_ads_events(): void {
    $has = fn(string $m, string $n) => scalar('SELECT COUNT(*) FROM packages WHERE module_key=? AND name=?', [$m, $n]);
    $add = db()->prepare("INSERT INTO packages (community_id, visibility_type, status, is_active, module_key, name, price, validity_days, description, features, sort_order) VALUES (NULL, 'global', 'approved', 1, ?, ?, ?, ?, ?, ?, ?)");
    foreach (PL_ADS_PACKAGES as $i => [$name, $price, $days]) if (!$has('ads', $name))
        $add->execute(['ads', $name, $price, $days, 'Your advertisement on PeopleLink for ' . strtolower($name) . '.', "Shown in all communities\nScrolling banner on the homepage\nPhotos, video and contact details", $i + 1]);
    if (!$has('events', 'Event posting fee')) $add->execute(['events', 'Event posting fee', PL_EVENT_FEE, 1, 'Fee for each day of an event.', "Photos and full details\nMembers can register", 0]);
    $cat = function (string $module, array $names, int $from) {
        pl_seed_categories($module);
        foreach ($names as $i => $n) if (!scalar('SELECT COUNT(*) FROM categories WHERE module=? AND name=?', [$module, $n]))
            db()->prepare('INSERT INTO categories (module, name, slug, sort_order) VALUES (?,?,?,?)')->execute([$module, $n, pl_slugify($n), $from + $i]);
    };
    $cat('events', PL_EVENT_TYPES, -10);
    $cat('ads', PL_AD_TYPES, -10);
    // replaced by the clearer names above, unless something was already posted in them
    db()->exec("UPDATE categories c SET c.is_active=0 WHERE c.module='events' AND c.name IN ('Celebration', 'Live Program') AND NOT EXISTS (SELECT 1 FROM events e WHERE e.category_id=c.id)");
    db()->exec("UPDATE advertisements SET visibility_type='global'");
}

/* leaders added by the admin before member submissions needed approval stay visible */
function pl_migrate_2026_12_leaders_live(): void {
    db()->exec("UPDATE leaders SET status='approved' WHERE user_id IS NULL AND (status IS NULL OR status='pending')");
}

/* Jobs specification: every existing job gets its public Job ID (PLJ1005 ...), like new jobs do */
function pl_migrate_2026_12_job_codes(): void {
    db()->exec("UPDATE jobs SET job_code=CONCAT('PLJ', 1000 + id) WHERE job_code IS NULL OR job_code=''");
}

/* Dropdown lists start filled with the values members already saved (sub-caste, gothram, degree, designation, company ...) */
function pl_migrate_2026_12_master_prefill(): void {
    if (function_exists('pl_master_import')) pl_master_import();
}

/* The new filter lists (Country, Industry) start with common values */
function pl_migrate_2026_12_filter_lists(): void {
    if (function_exists('pl_master_start_values')) pl_master_start_values();
}

/* Every state, district, mandal, village and town, and the first education, work and gothram lists, for the filters */
function pl_migrate_2026_12_places(): void {
    pl_master_load_places();
    pl_master_start_values();
    // the marketplace fields every seller fills in (brand, model, year, area ...) can be searched too; the admin can switch any of them off
    pl_mp_seed_fields();
    db()->exec('UPDATE marketplace_category_fields SET show_in_filters=1 WHERE is_required=1');
}

/* Directory categories: the everyday ones that were missing (restaurants, shops, engineers ...), who each one is for,
   and where it shows in Near Me. Anything the admin already set stays. */
function pl_migrate_2026_12_near_kinds(): void {
    pl_seed_categories('directory');
    $find = fn(string $name) => rows("SELECT * FROM categories WHERE module='directory' AND parent_id IS NULL AND name=? LIMIT 1", [$name])[0] ?? null;
    if (($r = $find('Retail')) && !$find('Shops & Retail')) db()->prepare("UPDATE categories SET name='Shops & Retail', slug='shops-retail' WHERE id=?")->execute([$r['id']]);
    $new = ['Shops & Retail', 'Restaurants & Food', 'Engineers & Architects', 'Home Services', 'Travel & Hotels', 'Vehicle Sales & Repair'];
    foreach ($new as $name) {
        $c = $find($name); $subs = $GLOBALS['PL_CAT_SEED']['directory'][$name] ?? [];
        if (!$c) {
            db()->prepare("INSERT INTO categories (module, name, slug, sort_order) VALUES ('directory',?,?,14)")->execute([$name, pl_slugify($name)]);
            $c = $find($name);
        }
        if (scalar('SELECT COUNT(*) FROM categories WHERE parent_id=?', [$c['id']])) continue;
        foreach ($subs as $i => $s) db()->prepare("INSERT INTO categories (module, parent_id, name, slug, sort_order) VALUES ('directory',?,?,?,?)")->execute([$c['id'], $s, pl_slugify($s), $i]);
    }
    db()->exec("UPDATE categories SET sort_order=99 WHERE module='directory' AND parent_id IS NULL AND name='Other' AND sort_order<99");
    foreach (['Healthcare' => 'hospitals', 'Shops & Retail' => 'shops', 'Restaurants & Food' => 'food'] as $name => $kind)
        db()->prepare("UPDATE categories SET near_kind=? WHERE module='directory' AND parent_id IS NULL AND name=? AND near_kind IS NULL")->execute([$kind, $name]);
    foreach (['Shops & Retail' => 'business', 'Restaurants & Food' => 'business', 'Manufacturing' => 'business', 'Travel & Hotels' => 'business', 'Vehicle Sales & Repair' => 'business', 'Event Services' => 'business', 'Engineers & Architects' => 'professional'] as $name => $for) {
        $c = $find($name); $other = $for === 'business' ? 'Professional' : 'Business';
        if ($c && !$c['for_type'] && !scalar('SELECT COUNT(*) FROM directory_profiles WHERE category_id=? AND profile_type=?', [$c['id'], $other]))
            db()->prepare('UPDATE categories SET for_type=? WHERE id=?')->execute([$for, $c['id']]);
    }
}

/* Matrimony alerts: one notification per event, and profiles that are already live are not announced again */
function pl_migrate_2026_12_mat_alerts(): void {
    if (!rows("SHOW INDEX FROM user_notifications WHERE Key_name='uq_dedupe'")) db()->exec('ALTER TABLE user_notifications ADD UNIQUE KEY uq_dedupe (dedupe_key)');
    db()->exec("UPDATE matrimony_profiles SET announced_at=NOW() WHERE announced_at IS NULL AND (status='approved' OR EXISTS (SELECT 1 FROM mat_email_log l WHERE l.profile_id=matrimony_profiles.id AND l.dedupe_key LIKE CONCAT('p', matrimony_profiles.id, ':approved:%')))");
}

/* "New ..." notifications go out from now on: whatever is already published, or was once approved, is marked as sent */
function pl_migrate_2026_12_publish_notices(): void {
    foreach (PL_PUBLISH as $key => [, , $col]) {
        $E = pl_entity($key);
        $seen = $E['statuses'] ? "({$E['status_col']} IN ('" . implode("','", $E['public_statuses']) . "') OR approved_by IS NOT NULL)" : '1=1';
        db()->exec("UPDATE {$E['table']} SET $col=NOW(), updated_at=updated_at WHERE $col IS NULL AND $seen" . ($key === 'global_leader' ? " AND leader_scope='global'" : ''));
    }
}

/* Reports: one queue for every module with the new statuses; matrimony reports move into it */
function pl_migrate_2026_12_reports(): void {
    db()->exec("UPDATE content_reports SET status='submitted' WHERE status='open'");
    db()->exec("UPDATE content_reports SET status='resolved', resolved_at=COALESCE(resolved_at, created_at) WHERE status='reviewed'");
    foreach (rows('SELECT DISTINCT entity FROM content_reports WHERE module IS NULL') as $e)
        db()->prepare('UPDATE content_reports SET module=? WHERE entity=? AND module IS NULL')->execute([pl_report_module_of((string)$e['entity']), $e['entity']]);
    db()->exec("UPDATE content_reports SET reported_user_id=entity_id WHERE entity='users' AND reported_user_id IS NULL");
    db()->exec("INSERT INTO content_reports (kind, module, entity, entity_id, reported_user_id, community_id, user_id, reason, action_type, status, action_taken, created_at, updated_at, resolved_at)
        SELECT 'report', 'matrimony', 'matrimony_profiles', r.reported_profile_id, p.user_id, r.community_id, r.reporter_user_id, r.reason, 'report',
            CASE r.status WHEN 'open' THEN 'submitted' WHEN 'closed' THEN 'closed' ELSE 'action_taken' END,
            CASE r.status WHEN 'warned' THEN 'warn_user' WHEN 'deactivated' THEN 'suspend_content' ELSE NULL END,
            r.created_at, r.created_at, IF(r.status='open', NULL, r.created_at)
        FROM matrimony_reports r LEFT JOIN matrimony_profiles p ON p.id=r.reported_profile_id
        WHERE NOT EXISTS (SELECT 1 FROM content_reports c WHERE c.entity='matrimony_profiles' AND c.entity_id=r.reported_profile_id AND c.created_at=r.created_at)");
}

/* Each community's own About, Introduction, History and Values text and photos (communities-content.json).
   Only fills what is still empty or still the first short text, so anything an admin wrote stays -
   except communities marked "replace" (Banjara: its text had been pasted in with chat leftovers). */
function pl_migrate_2026_12_community_content(): void {
    $content = json_decode((string)@file_get_contents(__DIR__ . '/communities-content.json'), true) ?: [];
    $old = [];
    foreach (json_decode((string)@file_get_contents(__DIR__ . '/communities-seed.json'), true) ?: [] as $it)
        foreach (['about', 'intro', 'history'] as $f) if (!empty($it[$f])) $old[trim($it[$f])] = true;
    $fields = ['about' => 'about', 'intro' => 'intro', 'history' => 'history', 'values' => 'values_text'];
    $photos = ['banner' => 'banner', 'about' => 'about_banner', 'history' => 'history_image', 'culture' => 'culture_image'];
    foreach ($content as $slug => $c) {
        $row = rows('SELECT * FROM communities WHERE slug=? LIMIT 1', [$slug])[0] ?? null;
        if (!$row) continue;
        $force = !empty($c['replace']);
        if ($force && trim((string)($row['culture'] ?? '')) !== '') // markdown headings (### ...) showed as plain text
            db()->prepare('UPDATE communities SET culture=? WHERE id=?')->execute([preg_replace('/^[ \t]*#{1,6}[ \t]*/m', '', $row['culture']), $row['id']]);
        foreach ($fields as $k => $col) {
            $now = trim((string)($row[$col] ?? ''));
            if (!empty($c[$k]) && ($force || $now === '' || isset($old[$now])))
                db()->prepare("UPDATE communities SET $col=? WHERE id=?")->execute([$c[$k], $row['id']]);
        }
        foreach ($photos as $k => $col) {
            if (!empty($c['photos'][$k]['file']) && ($force || trim((string)($row[$col] ?? '')) === ''))
                db()->prepare("UPDATE communities SET $col=? WHERE id=?")->execute(['/peoplelink/first/images/communities/' . $c['photos'][$k]['file'], $row['id']]);
        }
    }
}
