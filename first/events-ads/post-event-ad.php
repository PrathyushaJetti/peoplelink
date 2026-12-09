<?php
// Post / Edit Event or Advertisement (live: events_create / events_update, ads_create / ads_update; admin approves before it is public)
require_once dirname(__DIR__) . '/_web.php';
web_require_login();
web_require_community();
$peKind = ($_GET['kind'] ?? $_POST['post_type'] ?? 'event') === 'advertisement' ? 'advertisement' : 'event';
$peEditId = (int)($_GET['edit'] ?? $_POST['edit_id'] ?? 0);
$peE = pl_entity($peKind === 'advertisement' ? 'ad' : 'event');
$peEdit = $peEditId ? pl_api_own($peE, $peEditId, $webUid) : null;
if ($peEditId && !$peEdit) { flash('Listing not found.', 'error'); header('Location: my-events-ads.php'); exit; }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json; charset=utf-8');
    if (!hash_equals((string)($_SESSION['csrf'] ?? ''), (string)($_POST['csrf'] ?? ''))) { echo json_encode(['ok' => false, 'error' => 'Your session expired. Please refresh the page and try again.']); exit; }
    $in = $_POST;
    $join = fn(...$p) => trim(implode("\n\n", array_filter(array_map(fn($x) => trim((string)$x), $p), 'strlen')));
    if ($peKind === 'event') {
        $reg = ($in['registration_required'] ?? 'yes') === 'yes';
        $dl = trim((string)($in['registration_closing_date'] ?? ''));
        if ($reg && $dl !== '' && !empty($in['event_date']) && $dl > $in['event_date']) { echo json_encode(['ok' => false, 'error' => 'The registration closing date must be on or before the event date.']); exit; }
        $map = [
            'title' => $in['event_name'] ?? '', 'category_id' => $in['event_category'] ?? '', 'organizer' => $in['organiser_name'] ?? '',
            'description' => $join($in['event_short_description'] ?? '', $in['event_description'] ?? ''),
            'event_date' => $in['event_date'] ?? '', 'end_date' => $in['end_date'] ?? '', 'start_time' => $in['start_time'] ?? '', 'end_time' => $in['end_time'] ?? '',
            'venue' => $in['venue_name'] ?? '', 'city' => $in['event_city'] ?? '', 'address' => $in['event_address'] ?? '',
            'contact_phone' => $in['mobile_number'] ?? '', 'contact_email' => $in['email'] ?? '', 'live_link' => $in['live_link'] ?? '',
            'registration_link' => $in['registration_link'] ?? '', 'max_registrations' => $reg ? ($in['max_participants'] ?? '') : '',
            'registration_open' => $reg ? 1 : 0, 'registration_deadline' => $reg ? $dl : '',
            'registration_details' => $join(
                $reg ? 'Registration required.' : 'No registration needed — just come along.',
                ($in['entry_type'] ?? 'free') === 'paid' ? 'Entry fee: ₹' . ($in['entry_fee'] ?? '') : 'Free entry.',
                !empty($in['registration_closing_date']) ? 'Registrations close on ' . date('d M Y', strtotime($in['registration_closing_date'])) . '.' : ''),
            // extras kept in details
            'contact_person' => $in['contact_person'] ?? '', 'whatsapp' => $in['whatsapp_number'] ?? '', 'entry_type' => $in['entry_type'] ?? 'free', 'entry_fee' => $in['entry_fee'] ?? '',
            'registration_required' => $reg ? 'yes' : 'no', 'registration_closing_date' => $in['registration_closing_date'] ?? '', 'short_description' => $in['event_short_description'] ?? '',
        ];
        $files = !empty($_FILES['event_image']['name']) ? ['image' => $_FILES['event_image']] : [];
    } else {
        $map = [
            'title' => $in['ad_title'] ?? '', 'advertiser' => $in['advertiser_name'] ?? '',
            'description' => $join($in['ad_short_description'] ?? '', $in['ad_description'] ?? '', !empty($in['product_service_name']) ? 'Product / service: ' . $in['product_service_name'] : '',
                !empty($in['ad_price']) ? 'Price: ₹' . $in['ad_price'] : '', !empty($in['offer_details']) ? 'Offer: ' . $in['offer_details'] : '',
                trim(implode(', ', array_filter([$in['ad_address'] ?? '', $in['ad_area'] ?? '', $in['ad_city'] ?? ''])), ', ') !== '' ? 'Location: ' . trim(implode(', ', array_filter([$in['ad_address'] ?? '', $in['ad_area'] ?? '', $in['ad_city'] ?? ''])), ', ') : ''),
            'category_id' => $in['ad_category'] ?? '', 'cta_label' => $in['cta_label'] ?? 'Learn More', 'advertiser_city' => $in['ad_city'] ?? '', 'advertiser_about' => $in['advertiser_about'] ?? '',
            'link' => $in['ad_website'] ?? '', 'placement' => 'Module banner', 'start_date' => $in['ad_start_date'] ?? '', 'end_date' => $in['ad_end_date'] ?? '',
            'contact_phone' => $in['mobile_number'] ?? '', 'contact_email' => $in['email'] ?? '',
            // extras kept in details
            'ad_category' => $in['ad_category'] ?? '', 'short_description' => $in['ad_short_description'] ?? '', 'product_service_name' => $in['product_service_name'] ?? '',
            'ad_price' => $in['ad_price'] ?? '', 'offer_details' => $in['offer_details'] ?? '', 'ad_city' => $in['ad_city'] ?? '', 'ad_area' => $in['ad_area'] ?? '', 'ad_address' => $in['ad_address'] ?? '',
            'contact_person' => $in['contact_person'] ?? '', 'whatsapp' => $in['whatsapp_number'] ?? '',
        ];
        $files = !empty($_FILES['ad_image']['name']) ? ['banner' => $_FILES['ad_image']] : [];
    }
    $map['visibility_type'] = ($in['visibility'] ?? '') === 'global' ? 'global' : 'community';
    if ($peEdit) $map['id'] = $peEdit['id'];
    $saveFiles = $_FILES; $_FILES = $files; $_POST = [];
    $r = web_call(($peKind === 'event' ? 'events' : 'ads') . ($peEdit ? '_update' : '_create'), $map, true);
    $_FILES = $saveFiles;
    if (!empty($r['error'])) { echo json_encode(['ok' => false, 'error' => $r['error']]); exit; }
    flash($peEdit ? ($r['message'] ?? 'Updated.') : ($peKind === 'event' ? 'Event' : 'Advertisement') . ' submitted. It will appear after admin approval.', 'success');
    echo json_encode(['ok' => true, 'message' => $r['message'] ?? 'Saved.', 'redirect' => 'my-events-ads.php']); exit;
}

/* edit: fill the form from the saved listing */
$peFill = null;
if ($peEdit) {
    $o = pl_ent_out($peE, $peEdit, $webUid, true); $d = (array)$o['details'];
    $peFill = $peKind === 'event' ? [
        'event_name' => $o['title'], 'event_category' => (string)$o['category_id'], 'organiser_name' => $o['organizer'], 'event_short_description' => $d['short_description'] ?? '',
        'event_description' => trim(str_replace($d['short_description'] ?? "\0", '', (string)$o['description'])), 'event_date' => $o['event_date'], 'end_date' => $o['end_date'],
        'start_time' => $o['start_time'], 'end_time' => $o['end_time'], 'venue_name' => $o['venue'], 'event_city' => $o['city'], 'event_address' => $o['address'],
        'mobile_number' => $o['contact_phone'], 'email' => $o['contact_email'], 'live_link' => $o['live_link'], 'registration_link' => $o['registration_link'], 'max_participants' => $o['max_registrations'],
        'contact_person' => $d['contact_person'] ?? '', 'whatsapp_number' => $d['whatsapp'] ?? '', 'entry_type' => $d['entry_type'] ?? 'free', 'entry_fee' => $d['entry_fee'] ?? '',
        'registration_required' => isset($peEdit['registration_open']) ? ($peEdit['registration_open'] ? 'yes' : 'no') : ($d['registration_required'] ?? 'yes'),
        'registration_closing_date' => (string)($peEdit['registration_deadline'] ?? '') ?: ($d['registration_closing_date'] ?? ''), 'visibility' => $o['visibility_type'],
    ] : [
        'ad_title' => $o['title'], 'advertiser_name' => $o['advertiser'], 'ad_short_description' => $d['short_description'] ?? '', 'ad_description' => (string)$o['description'],
        'ad_website' => $o['link'], 'ad_start_date' => $o['start_date'], 'ad_end_date' => $o['end_date'], 'mobile_number' => $o['contact_phone'], 'email' => $o['contact_email'],
        'ad_category' => $o['category_name'] ?? ($d['ad_category'] ?? ''), 'cta_label' => $o['cta_label'] ?? 'Learn More', 'advertiser_about' => $o['advertiser_about'] ?? '', 'product_service_name' => $d['product_service_name'] ?? '', 'ad_price' => $d['ad_price'] ?? '', 'offer_details' => $d['offer_details'] ?? '',
        'ad_city' => $d['ad_city'] ?? '', 'ad_area' => $d['ad_area'] ?? '', 'ad_address' => $d['ad_address'] ?? '', 'contact_person' => $d['contact_person'] ?? '', 'whatsapp_number' => $d['whatsapp'] ?? '',
        'visibility' => $o['visibility_type'],
    ];
    if ($peKind === 'advertisement') $peFill['ad_description'] = preg_replace('/^' . preg_quote((string)($d['short_description'] ?? ''), '/') . '\s*/', '', (string)$o['description']);
    $peFill['_image'] = $peKind === 'event' ? ($o['image'] ?? null) : ($o['banner'] ?? null);
}
$peCats = pl_categories('events');
$peUser = $webUser;
include 'header.php';
?>
<?= web_js_boot() ?>
 
<main class="pl-post-page">
  <section class="pl-post-hero"><div class="pl-wrap pl-hero-inner">
    <div><span class="pl-eyebrow"><i class="fa-solid fa-calendar-check"></i> PEOPLELINK COMMUNITY</span>
      <h1>Bring your <span>event</span> or offer to the community.</h1>
      <p>Create an event announcement or share a business offer with the right audience. Submit your details for review and keep your community informed.</p>
      <div class="pl-hero-points"><span><i class="fa-solid fa-circle-check"></i> Easy submission</span><span><i class="fa-solid fa-shield-halved"></i> Approval-ready</span><span><i class="fa-solid fa-people-group"></i> Community-first</span></div>
    </div>
    <div class="pl-hero-art"><div class="pl-art-back"><i class="fa-solid fa-bullhorn"></i> Share an offer</div><div class="pl-art-front"><div class="pl-art-icon"><i class="fa-solid fa-calendar-days"></i></div><strong>Make it happen.</strong><small>Events • People • Community</small><div class="pl-art-dots"><b></b><b></b><b></b><b></b></div></div></div>
  </div></section>
  <section class="pl-wrap pl-main">
    <div class="pl-intro"><div><span class="pl-kicker">CREATE A NEW POST</span><h2><?= $peEdit ? 'Edit ' . ($peKind === 'event' ? 'Event' : 'Advertisement') : 'Post Event / Advertisement' ?></h2><p>Choose a type, complete the relevant details, and preview before submitting.</p></div><div class="pl-step"><b>01</b><span><strong>One simple form</strong><small>Only relevant fields are shown</small></span></div></div>
    <form id="plPostForm" enctype="multipart/form-data" novalidate method="post"><input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>"><input type="hidden" name="edit_id" value="<?= (int)($peEdit['id'] ?? 0) ?>">
      <section class="pl-card">
        <div class="pl-card-title"><span class="pl-title-icon"><i class="fa-solid fa-layer-group"></i></span><div><h3>What would you like to post?</h3><p>Select a post type to display the right fields.</p></div></div>
        <div class="pl-type-grid">
          <label class="pl-type-option<?= $peKind === 'event' ? ' is-selected' : '' ?>"<?= $peEdit && $peKind !== 'event' ? ' hidden' : '' ?>><input type="radio" name="post_type" value="event"<?= $peKind === 'event' ? ' checked' : '' ?>><span class="pl-type-icon"><i class="fa-solid fa-calendar-days"></i></span><span><strong>Event</strong><small>Meetups, functions, programs and community gatherings</small></span><b class="pl-check"><i class="fa-solid fa-check"></i></b></label>
          <label class="pl-type-option<?= $peKind === 'advertisement' ? ' is-selected' : '' ?>"<?= $peEdit && $peKind !== 'advertisement' ? ' hidden' : '' ?>><input type="radio" name="post_type" value="advertisement"<?= $peKind === 'advertisement' ? ' checked' : '' ?>><span class="pl-type-icon pl-ad-icon"><i class="fa-solid fa-bullhorn"></i></span><span><strong>Advertisement</strong><small>Promote a business, product, service or special offer</small></span><b class="pl-check"><i class="fa-solid fa-check"></i></b></label>
        </div>
      </section>
      <div class="pl-layout"><div>
        <section class="pl-card pl-section" data-section="event">
          <div class="pl-card-title"><span class="pl-title-icon"><i class="fa-solid fa-calendar-plus"></i></span><div><h3>Basic event information</h3><p>Introduce your event and organiser.</p></div></div>
          <div class="pl-grid">
            <div class="pl-field full"><label>Event name *</label><input name="event_name" data-required placeholder="e.g. Annual Community Celebration"><small class="pl-error"></small></div>
            <div class="pl-field"><label>Event category *</label><select name="event_category" data-required><option value="">Select category</option><?php foreach ($peCats as $pc): ?><option value="<?= (int)$pc['id'] ?>"><?= h($pc['name']) ?></option><?php endforeach; ?></select><small class="pl-error"></small></div>
            <div class="pl-field"><label>Organiser name *</label><input name="organiser_name" data-required placeholder="Organisation or organiser"><small class="pl-error"></small></div>
            <div class="pl-field"><label>End date <i>Optional</i></label><input type="date" name="end_date"><small class="pl-help">For events running more than one day.</small></div>
            <div class="pl-field full"><label>Short description *</label><textarea name="event_short_description" rows="2" maxlength="220" data-required placeholder="Quick introduction (max 220 characters)"></textarea><small class="pl-error"></small></div>
            <div class="pl-field full"><label>Detailed description *</label><textarea name="event_description" rows="4" data-required placeholder="Purpose, activities, audience and important instructions"></textarea><small class="pl-error"></small></div>
            <div class="pl-field full"><label>Event image / banner <i>Optional</i></label><label class="pl-upload"><input type="file" name="event_image" accept="image/*" data-image="event"><i class="fa-solid fa-cloud-arrow-up"></i><span><strong>Upload event banner</strong><small>JPG, PNG or WebP. Recommended landscape image.</small><em data-filename="event">Choose file</em></span></label><div class="pl-image-preview" data-preview-image="event"></div></div>
          </div>
        </section>
        <section class="pl-card pl-section" data-section="event">
          <div class="pl-card-title"><span class="pl-title-icon"><i class="fa-regular fa-clock"></i></span><div><h3>Event schedule & venue</h3><p>Help attendees know when and where to join.</p></div></div>
          <div class="pl-grid">
            <div class="pl-field"><label>Event date *</label><input type="date" name="event_date" data-required><small class="pl-error"></small></div>
            <div class="pl-field"><label>Registration closing date</label><input type="date" name="registration_closing_date"></div>
            <div class="pl-field"><label>Start time *</label><input type="time" name="start_time" data-required><small class="pl-error"></small></div>
            <div class="pl-field"><label>End time</label><input type="time" name="end_time"></div>
            <div class="pl-field"><label>Venue name *</label><input name="venue_name" data-required placeholder="Hall, centre or venue"><small class="pl-error"></small></div>
            <div class="pl-field"><label>City / location *</label><input name="event_city" data-required placeholder="City or town"><small class="pl-error"></small></div>
            <div class="pl-field full"><label>Address</label><textarea name="event_address" rows="2" placeholder="Street, landmark and directions"></textarea></div>
          </div>
        </section>
        <section class="pl-card pl-section" data-section="event">
          <div class="pl-card-title"><span class="pl-title-icon"><i class="fa-solid fa-ticket"></i></span><div><h3>Registration details</h3><p>Set entry and participant limits if needed.</p></div></div>
          <div class="pl-grid">
            <div class="pl-field"><label>Registration required?</label><div class="pl-radio"><label><input type="radio" name="registration_required" value="yes" checked> Yes</label><label><input type="radio" name="registration_required" value="no"> No</label></div></div>
            <div class="pl-field"><label>Entry type</label><div class="pl-radio"><label><input type="radio" name="entry_type" value="free" checked> Free</label><label><input type="radio" name="entry_type" value="paid"> Paid</label></div></div>
            <div class="pl-field pl-paid" hidden><label>Entry fee (₹)</label><input type="number" min="0" step=".01" name="entry_fee" placeholder="e.g. 250"></div>
            <div class="pl-field"><label>Maximum participants <i>Optional</i></label><input type="number" min="1" name="max_participants" placeholder="No limit"></div>
            <div class="pl-field full"><label>External registration link <i>Optional</i></label><input type="url" name="registration_link" placeholder="https://..."><small class="pl-help">Members can also register directly on PeopleLink.</small></div>
          </div>
        </section>
        <section class="pl-card pl-section" data-section="advertisement" hidden>
          <div class="pl-card-title"><span class="pl-title-icon pl-orange"><i class="fa-solid fa-bullhorn"></i></span><div><h3>Advertisement information</h3><p>Describe the offer and what you want to promote.</p></div></div>
          <div class="pl-grid">
            <div class="pl-field full"><label>Advertisement title *</label><input name="ad_title" data-required placeholder="e.g. Special Festival Offer"><small class="pl-error"></small></div>
            <div class="pl-field"><label>Category *</label><select name="ad_category" data-required><option value="">Select category</option><?php foreach (pl_categories('ads') as $peC): ?><option><?= h($peC['name']) ?></option><?php endforeach; ?></select><small class="pl-error"></small></div>
            <div class="pl-field"><label>Advertiser / business name *</label><input name="advertiser_name" data-required placeholder="Business or advertiser"><small class="pl-error"></small></div>
            <div class="pl-field full"><label>About the advertiser <i>Optional</i></label><textarea name="advertiser_about" rows="2" maxlength="600" placeholder="Who you are, years in business, what you offer"></textarea></div>
            <div class="pl-field"><label>Button text</label><select name="cta_label"><?php foreach (pl_opts($peE['fields']['cta_label'] ?? ['opts' => ['Learn More']]) as $peO): ?><option><?= h($peO) ?></option><?php endforeach; ?></select><small class="pl-help">"Call Now" calls your mobile; the others open your website or the enquiry form.</small></div>
            <div class="pl-field full"><label>Short description *</label><textarea name="ad_short_description" rows="2" maxlength="220" data-required placeholder="Summarise the product, service or offer"></textarea><small class="pl-error"></small></div>
            <div class="pl-field full"><label>Detailed description *</label><textarea name="ad_description" rows="4" data-required placeholder="Features, terms, benefits and how people can respond"></textarea><small class="pl-error"></small></div>
            <div class="pl-field"><label>Product / service name *</label><input name="product_service_name" data-required placeholder="Product or service"><small class="pl-error"></small></div>
            <div class="pl-field"><label>Price (₹) <i>Optional</i></label><input type="number" min="0" step=".01" name="ad_price" placeholder="If applicable"></div>
            <div class="pl-field full"><label>Offer details <i>Optional</i></label><textarea name="offer_details" rows="2" placeholder="Discount, coupon code, terms or expiry"></textarea></div>
            <div class="pl-field full"><label>Banner / image <?= $peEdit ? '<i>Optional</i>' : '*' ?></label><label class="pl-upload"><input type="file" name="ad_image" accept="image/*" data-image="ad"><i class="fa-solid fa-image"></i><span><strong>Upload advertisement image</strong><small>JPG, PNG or WebP. Use a clear promotional image.</small><em data-filename="ad">Choose file</em></span></label><div class="pl-image-preview" data-preview-image="ad"></div></div>
          </div>
        </section>
        <section class="pl-card pl-section" data-section="advertisement" hidden>
          <div class="pl-card-title"><span class="pl-title-icon pl-orange"><i class="fa-regular fa-calendar"></i></span><div><h3>Advertisement validity & location</h3><p>Choose when the promotion is active and where it applies.</p></div></div>
          <div class="pl-grid">
            <div class="pl-field"><label>Start date *</label><input type="date" name="ad_start_date" data-required><small class="pl-error"></small></div>
            <div class="pl-field"><label>End date *</label><input type="date" name="ad_end_date" data-required><small class="pl-error"></small></div>
            <div class="pl-field"><label>City *</label><input name="ad_city" data-required placeholder="City or town"><small class="pl-error"></small></div>
            <div class="pl-field"><label>Area / locality</label><input name="ad_area" placeholder="Neighbourhood or locality"></div>
            <div class="pl-field full"><label>Address <i>Optional</i></label><textarea name="ad_address" rows="2" placeholder="Business address or service area"></textarea></div>
          </div>
        </section>
        <section class="pl-card pl-section" data-section="event advertisement">
          <div class="pl-card-title"><span class="pl-title-icon"><i class="fa-solid fa-address-card"></i></span><div><h3>Contact details</h3><p>Let interested people reach the right person.</p></div></div>
          <div class="pl-grid">
            <div class="pl-field"><label>Contact person *</label><input name="contact_person" data-required placeholder="Full name" value="<?= h($peUser['name'] ?? '') ?>"><small class="pl-error"></small></div>
            <div class="pl-field"><label>Mobile number *</label><input type="tel" name="mobile_number" data-required placeholder="Mobile number" value="<?= h($peUser['phone'] ?? '') ?>"><small class="pl-error"></small></div>
            <div class="pl-field"><label>WhatsApp number</label><input type="tel" name="whatsapp_number" placeholder="If different from mobile"></div>
            <div class="pl-field"><label>Email ID *</label><input type="email" name="email" data-required placeholder="name@example.com" value="<?= h($peUser['email'] ?? '') ?>"><small class="pl-error"></small></div>
            <div class="pl-field full" data-event-live><label>Live program link <i>Optional</i></label><input type="url" name="live_link" placeholder="https://youtube.com/..."><small class="pl-help">YouTube, Facebook or another external link. PeopleLink does not host the stream.</small></div>
            <div class="pl-field full" data-ad-website hidden><label>Website / external link <i>Optional</i></label><input type="url" name="ad_website" placeholder="https://example.com"></div>
          </div>
        </section>
        <section class="pl-card">
          <div class="pl-card-title"><span class="pl-title-icon"><i class="fa-solid fa-earth-asia"></i></span><div><h3>Visibility & publishing</h3><p>Choose who should discover this post.</p></div></div>
          <div class="pl-grid">
            <div class="pl-field full"><label>Visibility *</label><select name="visibility" id="plVisibility"><option value="community">Community-specific</option><option value="global"<?= ($_GET['visibility'] ?? '') === 'global' ? ' selected' : '' ?>>Global — all communities</option></select><small class="pl-help">All posts are reviewed by the admin before they are published.</small></div>
            <div class="pl-field full" id="plCommunityField"><small class="pl-help"><i class="fa-solid fa-people-group"></i> Community: <strong><?= h($webComm['name'] ?? '') ?></strong></small><input type="hidden" name="target_community" id="plCommunity" value="<?= h($webComm['name'] ?? '') ?>"></div>
          </div>
          <div class="pl-policy"><i class="fa-solid fa-circle-info"></i><span>Submissions may be reviewed by an administrator before publication. Ensure your information and images are accurate and appropriate.</span></div>
        </section>
        <div class="pl-actions"><button type="button" class="pl-btn pl-outline" id="plPreviewBtn"><i class="fa-regular fa-eye"></i> Preview</button><button type="submit" class="pl-btn pl-primary"><i class="fa-solid fa-paper-plane"></i> <?= $peEdit ? 'Save Changes' : 'Submit for Approval' ?></button></div>
      </div>
      <aside class="pl-sidebar">
        <div class="pl-side-card"><span class="pl-side-icon"><i class="fa-solid fa-wand-magic-sparkles"></i></span><h3>Make your post stand out</h3><ul><li>Use a clear, descriptive title.</li><li>Add a good-quality banner.</li><li>Include accurate dates and contacts.</li><li>Keep instructions and offer terms clear.</li></ul></div>
        <div class="pl-side-card pl-review-card"><span class="pl-review-kicker"><i class="fa-solid fa-shield-halved"></i> COMMUNITY STANDARDS</span><h3>Review before publishing</h3><p>Your post may remain under review until an authorised administrator approves it.</p><div class="pl-status"><b></b><span><strong>Approval workflow</strong><small>Ready to submit for review</small></span></div></div>
        <div class="pl-side-card pl-help-card"><i class="fa-regular fa-lightbulb"></i><div><strong>Need help?</strong><p>Preview your post and check the details before submission.</p></div></div>
      </aside></div>
    </form>
  </section>
</main>
<div class="pl-modal" id="plPreviewModal" aria-hidden="true" role="dialog" aria-modal="true"><div class="pl-modal-shade" data-close></div><div class="pl-modal-box"><header><div><span class="pl-kicker">PREVIEW YOUR POST</span><h2>Check before you submit</h2></div><button type="button" data-close aria-label="Close"><i class="fa-solid fa-xmark"></i></button></header><div id="plPreviewContent" class="pl-preview-content"></div><footer><button type="button" class="pl-btn pl-outline" data-close>Keep editing</button><button type="button" class="pl-btn pl-primary" id="plPreviewSubmit">Submit for Approval <i class="fa-solid fa-arrow-right"></i></button></footer></div></div>
<div class="pl-toast" id="plToast" role="status" aria-live="polite"><i class="fa-solid fa-circle-check"></i><span><strong id="plToastTitle">Submission successful</strong><small id="plToastMessage"></small></span><button id="plToastClose" type="button" aria-label="Dismiss"><i class="fa-solid fa-xmark"></i></button></div>


<script>window.PE_FILL=<?= json_encode($peFill, JSON_HEX_TAG | JSON_HEX_AMP) ?>;</script>
<?php include 'footer.php'; ?>
