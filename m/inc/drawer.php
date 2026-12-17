<?php
/* The bag drawer: what opens when something is added to the bag. One partial, rendered from cart_compute(), so its
   numbers are the bag page's numbers: the lines, the saving, the free-shipping bar, one upsell, Checkout. */
require_once __DIR__.'/orders.php';
require_once __DIR__.'/offers.php';

/* The quantity control of one bag line, shared by the drawer and the bag page: one fewer, the quantity, one more. Each
   button is a link to add.php?set= with the session token, so it works without scripts (the bag page reloads) and inside
   the drawer (the drawer reloads itself). The server holds the limits (1 to 20; a pack stays at one). Buttons are 44px
   to tap (go-live audit 2026-11-12, #75 #132). */
function bag_qty_control(array $item, string $name): string
{
    $id = (int)$item['product_id']; $qty = (int)$item['qty'];
    $pack = !empty($item['is_pack']) ? product($id) : null;
    if (!empty($item['is_pack']) && (!$pack || pack_max_quantity($pack) === 1)) return '<span class="bag-qty-fixed">Qty 1</span>';
    $link = static fn(int $to): string => '/m/add.php?set='.$id.'&amp;qty='.$to.'&amp;t='.esc(csrf_token());
    $less = $qty > 1 ? '<a class="bag-step" href="'.$link($qty - 1).'" aria-label="One fewer '.esc($name).'">&minus;</a>' : '<span class="bag-step is-off" aria-hidden="true">&minus;</span>';
    $more = $qty < 20 ? '<a class="bag-step" href="'.$link($qty + 1).'" aria-label="One more '.esc($name).'">+</a>' : '<span class="bag-step is-off" aria-hidden="true">+</span>';
    return '<span class="bag-qty" role="group" aria-label="Quantity of '.esc($name).'">'.$less.'<b aria-live="polite">Qty '.$qty.'</b>'.$more.'</span>';
}

function cart_drawer_html(): string
{
    $t = cart_compute();
    $currency = (string)$t['currency'];
    $m = static fn($amount) => esc(money_in((float)$amount, $currency));
    $products = [];
    foreach ($t['items'] as $it) { $p = product((int)$it['product_id']); if ($p) $products[(int)$it['product_id']] = $p; }
    $items = array_values(array_filter($t['items'], static fn($it) => isset($products[(int)$it['product_id']])));
    $count = 0; foreach ($items as $it) $count += (int)$it['qty'];
    $h = '<div class="bag-head"><b>Your bag</b><span>'.$count.' item'.($count === 1 ? '' : 's').'</span><button type="button" class="bag-x" id="bagX" aria-label="Close">&times;</button></div>';
    $packNote = pack_bag_note((array)($_SESSION['mcart'] ?? []));   /* a pack this buyer may not have says why */
    if ($packNote !== '') $h .= '<p class="bag-save" role="status">'.esc($packNote).'</p>';
    if (!$items) {
        return $h.'<div class="bag-empty"><p>Your bag is empty.</p><a class="btn" href="/m/quiz.php">Find your bottle in 60 seconds</a><a class="textlink" href="/m/shop.php">Shop the line &rarr;</a></div>';
    }
    /* a line that was asked for on Smartship and is in the bag one-time says so once */
    $note = function_exists('smartship_bag_note') ? smartship_bag_note() : '';
    if ($note !== '') $h .= '<p class="bag-save" role="status">'.esc($note).'</p>';
    /* free shipping is measured on what is paid for the products after every saving and code: cart_compute()'s figure */
    $ship = function_exists('free_shipping_progress') ? free_shipping_progress($t) : null;
    if ($ship) {
        $h .= '<div class="bag-ship">'.($ship['free'] ? 'You have <b>free shipping</b>' : 'You are <b>'.$m($ship['short']).'</b> from free shipping').'<div class="bag-track"><i style="width:'.(int)$ship['pct'].'%"></i></div></div>';
    }
    $h .= '<div class="bag-lines">';
    /* each line can switch between Smartship and one-time (add.php?subset=), with the quantity kept */
    $ssPercent = pricing_channel_percent(price_channel_current(true), country_current());   /* 0 for a customer where the Smartship saving does not apply */
    $ssCan = function_exists('smartship_offered') && smartship_offered();   /* the switch names the saving only where it applies */
    foreach ($items as $it) {
        $p = $products[(int)$it['product_id']]; $img = pphoto($p); /* the same picture as the shop and the product page (pimg alone is blank, or the old label, for the nine bottles) */ $name = (string)$p['product_name'];
        $h .= '<div class="bag-line"><a class="bag-pic" href="/m/product.php?id='.(int)$p['product_id'].'">'.($img !== '' ? img_html($img, ['kind' => 'tight', 'sizes' => '36px', 'width' => 64, 'height' => 64]) : '').'</a>'
            .'<div class="bag-main"><a href="/m/product.php?id='.(int)$p['product_id'].'"><b>'.esc($name).'</b></a><span>'.$m($it['price']).' each'.(!empty($it['sub']) ? ' &middot; Smartship' : '').(!empty($it['is_pack']) ? ' &middot; Pack' : (!empty($it['is_bundle']) ? ' &middot; Bundle' : '')).'</span>'.bag_qty_control($it, $name).(function_exists('bag_stock_note') ? bag_stock_note($p, (int)$it['qty']) : '')
            .(!empty($it['sub']) ? '<a class="textlink bag-subswitch" href="/m/add.php?subset='.(int)$p['product_id'].'&amp;sub=0&amp;t='.esc(csrf_token()).'">Switch to one-time</a>'
              : (($ssCan && empty($it['is_pack']) && empty($it['is_bundle']) && !product_is_pack($p) && smartship_eligible($p)) ? '<a class="textlink bag-subswitch" href="/m/add.php?subset='.(int)$p['product_id'].'&amp;sub=1&amp;t='.esc(csrf_token()).'">'.($ssPercent > 0 ? 'Subscribe &amp; save '.esc(number_format($ssPercent, 0)).'%' : 'Switch to Smartship').'</a>' : '')).'</div>'
            .'<div class="bag-right"><b>'.$m($it['line']).'</b><a href="/m/add.php?remove='.(int)$p['product_id'].'&amp;t='.esc(csrf_token()).'" class="bag-rm" data-bag-remove="'.(int)$p['product_id'].'" aria-label="Remove '.esc($name).'">Remove</a></div></div>';
    }
    $h .= '</div>';
    $nudge = function_exists('routine_nudge') ? routine_nudge($t) : '';
    if ($nudge !== '') $h .= '<p class="bag-save">'.esc($nudge).'</p>';
    /* one upsell: the first bottle people pair with what is in the bag */
    $up = function_exists('cart_upsells') ? array_slice((array)cart_upsells(array_map('intval', array_column($items, 'product_id'))), 0, 1) : [];
    if ($up) {
        $u = $up[0]; $uu = price_unit($u, price_channel_current());
        $h .= '<div class="bag-up"><span class="eyebrow">People pair it with</span><div class="bag-up-row">'.img_html(pphoto($u), ['kind' => 'tight', 'sizes' => '30px', 'width' => 48, 'height' => 48]).'<div><b>'.esc((string)$u['product_name']).'</b><span>'.esc(money_in($uu['local'], $uu['currency'])).'</span></div><a class="btn btn-out" href="/m/add.php?id='.(int)$u['product_id'].'" data-bag-add="1">Add</a></div></div>';
    }
    $h .= '<div class="bag-tot"><div><span>Subtotal</span><b>'.$m($t['subtotal']).'</b></div>'
        .((float)$t['savings'] > 0 ? '<div class="is-save"><span>Smartship saving</span><b>&minus;'.$m($t['savings']).'</b></div>' : '')
        .((float)($t['qty_savings'] ?? 0) > 0 ? '<div class="is-save"><span>Mix &amp; save</span><b>&minus;'.$m($t['qty_savings']).'</b></div>' : '')
        .((float)$t['discount'] > 0 ? '<div class="is-save"><span>Discount'.((string)$t['code'] !== '' ? ' ('.esc((string)$t['code']).')' : '').'</span><b>&minus;'.$m($t['discount']).'</b></div>' : '')
        .'<div><span>Shipping'.(!empty($t['shipping_estimated']) ? ' (estimate)' : '').'</span><b>'.((float)$t['shipping'] <= 0 ? 'FREE' : $m($t['shipping'])).'</b></div>'
        .((float)$t['tax'] > 0 ? '<div><span>'.esc((string)$t['tax_label']).'</span><b>'.$m($t['tax']).'</b></div>' : '')
        .'<div class="is-total"><span>Total</span><b>'.$m($t['total']).'</b></div>'
        .'<small>'.(!empty($t['shipping_estimated']) ? 'Delivery is priced from your address at checkout. ' : '').(money_back_line() !== '' ? esc(ucfirst(money_back_line())).'.' : '').'</small></div>'
        .'<div class="bag-acts"><a class="btn" href="/m/checkout.php">Checkout</a><a class="textlink" href="/m/cart.php">View the bag &rarr;</a></div>';
    return $h;
}
