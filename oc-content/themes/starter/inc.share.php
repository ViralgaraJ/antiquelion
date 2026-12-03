<?php
if (!defined('ABS_PATH')) { exit('ABS_PATH is not loaded. Direct access is not allowed.'); }

/*
 * Share a listing on WhatsApp: a plain link to wa.me, so it needs no JavaScript and
 * no third-party script. On a phone the OS opens the WhatsApp app; on desktop wa.me
 * opens in a new tab and hands over to WhatsApp Web.
 */

/** https://wa.me/?text=<title>\n<url>, UTF-8 percent-encoded (rawurlencode: spaces as %20). */
function antique_whatsapp_share_url($title, $url) {
  $title = trim(html_entity_decode(strip_tags((string)$title), ENT_QUOTES, 'UTF-8'));
  $text = $title !== '' ? $title . "\n" . $url : (string)$url;
  return 'https://wa.me/?text=' . rawurlencode($text);
}

/** Show the share button? Not in popup (contentOnly) renders and not once the item is sold (i_sold = 1). */
function antique_whatsapp_share_visible($sold, $content_only) {
  return (int)$content_only === 0 && (int)$sold !== 1;
}

/** "Share on WhatsApp" button for the item page. */
function antique_whatsapp_share_button($title, $url) {
  $href = antique_whatsapp_share_url($title, $url);
  return '<a class="al-btn al-btn-whatsapp al-share-whatsapp" href="' . osc_esc_html($href) . '" target="_blank" rel="noopener noreferrer">'
    . '<svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 2a10 10 0 0 0-8.6 15.1L2 22l5-1.3A10 10 0 1 0 12 2zm0 18.2a8.2 8.2 0 0 1-4.2-1.2l-.3-.2-3 .8.8-2.9-.2-.3A8.2 8.2 0 1 1 12 20.2zm4.5-6.1c-.2-.1-1.5-.7-1.7-.8s-.4-.1-.6.1-.6.8-.8 1-.3.2-.5.1a6.7 6.7 0 0 1-3.3-2.9c-.3-.4.2-.4.7-1.4a.5.5 0 0 0 0-.4l-.8-1.8c-.2-.5-.4-.4-.6-.4h-.5a1 1 0 0 0-.7.3 3 3 0 0 0-.9 2.2 5.2 5.2 0 0 0 1.1 2.8 11.9 11.9 0 0 0 4.6 4c1.7.7 2.4.8 3.2.7a2.8 2.8 0 0 0 1.8-1.3 2.3 2.3 0 0 0 .2-1.3c-.1-.1-.3-.2-.5-.3z"/></svg>'
    . '<span>' . osc_esc_html(__('Share on WhatsApp', 'starter')) . '</span></a>';
}
