<?php
// Share row of an event or advertisement page. Needs $isAd, $listingId and $item; approved posts only, others cannot be opened by a link.
if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) { http_response_code(404); exit; }
$shTo = pl_share_links($isAd, $listingId, $item['title']);
?>
        <div class="ed-share" data-url="<?= h($shTo['url']) ?>" data-title="<?= h($item['title']) ?>">
          <h3>Share this <?= $isAd ? 'advertisement' : 'event' ?></h3>
          <div class="ed-share-row">
            <a class="is-fb" href="<?= h($shTo['facebook']) ?>" target="_blank" rel="noopener noreferrer"><i class="fa-brands fa-facebook-f" aria-hidden="true"></i><span>Facebook</span></a>
            <button type="button" class="is-ig" data-app="Instagram" data-open="https://www.instagram.com/" data-tip="Paste it in your story, bio or a message."><i class="fa-brands fa-instagram" aria-hidden="true"></i><span>Instagram</span></button>
            <a class="is-li" href="<?= h($shTo['linkedin']) ?>" target="_blank" rel="noopener noreferrer"><i class="fa-brands fa-linkedin-in" aria-hidden="true"></i><span>LinkedIn</span></a>
            <a class="is-x" href="<?= h($shTo['x']) ?>" target="_blank" rel="noopener noreferrer"><i class="fa-brands fa-x-twitter" aria-hidden="true"></i><span>X</span></a>
            <button type="button" class="is-yt" data-app="YouTube" data-open="https://www.youtube.com/" data-tip="Paste it in your video description or a post."><i class="fa-brands fa-youtube" aria-hidden="true"></i><span>YouTube</span></button>
          </div>
          <p class="ed-share-note" role="status" hidden></p>
          <div class="ed-share-link">
            <button type="button" data-copy><i class="fa-regular fa-copy" aria-hidden="true"></i> <span>Copy link</span></button>
            <button type="button" data-more hidden><i class="fa-solid fa-share-nodes" aria-hidden="true"></i> More apps</button>
          </div>
        </div>
        <script src="/peoplelink/first/js/share.js?v=<?= @filemtime(dirname(__DIR__) . '/js/share.js') ?>" defer></script>
