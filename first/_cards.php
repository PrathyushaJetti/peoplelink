<?php
// Items from the backend (pl_ent_out) with the extra texts the page designs use. Needs matrimoney/includes/bridge.php.
if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) { http_response_code(404); exit; }

/* Rupees: 4500000 -> ₹45,00,000 (Indian grouping) */
function web_inr($n): string {
    if ($n === null || $n === '') return '';
    $n = (string)(int)round((float)$n); $last3 = substr($n, -3); $rest = substr($n, 0, -3);
    if ($rest !== '') $rest = preg_replace('/\B(?=(\d{2})+(?!\d))/', ',', $rest) . ',';
    return '₹' . $rest . $last3;
}

/* A marketplace listing (pl_ent_out) with the extra fields the marketplace designs use. */
function web_mp_card(array $m): array {
    $loc = trim(implode(', ', array_filter([$m['location'] ?? '', $m['city'] ?? '', $m['state'] ?? ''])), ', ');
    $price = $m['price'] !== null && $m['price'] !== '' ? web_inr($m['price']) . (($m['listing_type'] ?? '') === 'Rent' ? ' / month' : '') : 'Price on request';
    return array_merge($m, [
        'price_text' => $price, 'location_text' => $loc !== '' ? $loc : 'Location not specified',
        'image' => $m['cover'] ?? null, 'posted' => substr((string)($m['created_at'] ?? ''), 0, 10),
        'category_text' => $m['subcategory_name'] ?? $m['category_name'] ?? '',
    ]);
}

/* An event (pl_ent_out) with the fields the events designs use. */
function web_event_card(array $e): array {
    $loc = trim(implode(', ', array_filter([$e['venue'] ?? '', $e['city'] ?? ''])), ', ');
    $d = strtotime((string)($e['event_date'] ?? '')) ?: time();
    $t = $e['start_time'] ? date('g:i A', strtotime($e['start_time'])) . ($e['end_time'] ? ' – ' . date('g:i A', strtotime($e['end_time'])) : ' onwards') : 'Time to be announced';
    $last = max(date('Y-m-d', $d), (string)($e['end_date'] ?? '')); $past = $last < date('Y-m-d');
    $fallback = ['community-meetup', 'business-workshop', 'cultural-gathering', 'networking', 'career-workshop', 'community-meet'];
    return array_merge($e, [
        'type' => 'event', 'url' => '/peoplelink/first/events-ads/event-ad-details.php?type=event&id=' . (int)$e['id'],
        'image' => $e['image'] ?? $e['cover'] ?? null ?: '/peoplelink/first/events-ads/images/events/' . $fallback[$e['id'] % 6] . '.jpg',
        'category_text' => $e['category_name'] ?? 'Event', 'location_text' => $loc !== '' ? $loc : 'Venue to be announced',
        'day' => date('d', $d), 'mon' => strtoupper(date('M', $d)), 'date_text' => $last > date('Y-m-d', $d) ? date('d M', $d) . ' – ' . date('d M Y', strtotime($last)) : date('D, d M Y', $d), 'time_text' => $t,
        'status_text' => $past ? 'Completed' : (date('Y-m-d', $d) === date('Y-m-d') ? 'Today' : (date('Y-m-d', $d) < date('Y-m-d') ? 'Ongoing' : 'Upcoming')), 'past' => $past,
        'scope_text' => ($e['visibility_type'] ?? '') === 'global' ? 'Open to all communities' : ($e['community_name'] ?? 'Community event'),
    ]);
}

/* An advertisement (pl_ent_out) with the fields the ads designs use. */
function web_ad_card(array $a): array {
    $fallback = ['home-services', 'local-business', 'catering-offer', 'web-design'];
    return array_merge($a, [
        'type' => 'advertisement', 'url' => '/peoplelink/first/events-ads/event-ad-details.php?type=ad&id=' . (int)$a['id'],
        'image' => $a['banner'] ?: '/peoplelink/first/events-ads/images/advertisements/' . $fallback[$a['id'] % 4] . '.jpg',
        'category_text' => ($a['category_name'] ?? '') ?: ($a['placement'] ?: 'Advertisement'), 'posted' => $a['created_at'] ? date('d M Y', strtotime($a['created_at'])) : '',
        'scope_text' => ($a['visibility_type'] ?? '') === 'global' ? 'All communities' : ($a['community_name'] ?? 'Community'),
        'valid_text' => $a['end_date'] ? 'Valid till ' . date('d M Y', strtotime($a['end_date'])) : '',
    ]);
}
