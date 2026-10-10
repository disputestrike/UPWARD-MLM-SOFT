<?php
declare(strict_types=1);

/*
 * Share buttons: WhatsApp, the phone's own share sheet, and copy link.
 *
 * WhatsApp is how most Upward customers and partners in Nigeria, Ghana and Togo pass things on,
 * so it comes first. The message is a plain pointer to the page: no health claim, no earnings
 * claim and no promise. A signed-in Brand Partner's own member ID rides on the link (?ref=), the
 * same attribution every other link uses, so a sale from a shared link credits them.
 */

/* The public address of a path on this site: https://host/m/product.php?id=3 */
function share_url(string $pathAndQuery, ?string $memberId = null): string
{
    $url = rtrim(function_exists('canonical_base_url') ? canonical_base_url() : '', '/').$pathAndQuery;
    $memberId = trim((string)$memberId);
    if ($memberId !== '' && preg_match('/^[A-Za-z0-9_-]{1,40}$/', $memberId)) {
        $url .= (strpos($url, '?') === false ? '?' : '&').'ref='.rawurlencode($memberId);
    }
    return $url;
}

/* The signed-in Brand Partner's member ID, or null (so their links carry their attribution). */
function share_member_id(): ?string
{
    $person = function_exists('business_current_person') ? business_current_person() : null;
    $id = trim((string)($person['legacy_distributor_id'] ?? ''));
    return $id !== '' ? $id : null;
}

/* The message that goes with a link. */
function share_message(string $what, string $url): string
{
    return trim($what).' '.$url;
}

/*
 * One row of buttons. $label names what is shared for screen readers ("PressBalance"). The
 * script in footer.php turns the Share button on where the browser has a share sheet and makes
 * Copy link work.
 */
function share_buttons(string $url, string $message, string $label = 'this page'): string
{
    $wa = 'https://wa.me/?text='.rawurlencode($message);
    return '<div class="share" role="group" aria-label="Share '.esc($label).'">'
        .'<a class="share-btn share-wa" href="'.esc($wa).'" target="_blank" rel="noopener noreferrer"><svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 2a10 10 0 0 0-8.6 15.1L2 22l5-1.3A10 10 0 1 0 12 2Zm5.3 14.2c-.2.6-1.3 1.2-1.8 1.2-.5.1-1 .2-3.3-.7-2.8-1.2-4.6-4-4.7-4.2-.1-.2-1.1-1.5-1.1-2.8s.7-2 1-2.3c.2-.3.5-.3.7-.3h.5c.2 0 .4 0 .6.5l.9 2.1c.1.2.1.4 0 .5l-.4.6c-.1.2-.3.3-.1.6.2.3.8 1.3 1.7 2.1 1.2 1 2.1 1.3 2.4 1.5.3.1.5.1.6-.1l.9-1.1c.2-.3.4-.2.6-.1l2 1c.3.1.5.2.5.3.1.1.1.6-.1 1.2Z"/></svg> WhatsApp</a>'
        .'<button type="button" class="share-btn share-native" data-share-url="'.esc($url).'" data-share-text="'.esc($message).'" hidden>Share</button>'
        .'<button type="button" class="share-btn share-copy" data-copy-text="'.esc($url).'">Copy link</button>'
        .'</div>';
}
