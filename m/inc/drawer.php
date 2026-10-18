<?php
/* The bag drawer: what opens when something is added to the bag. One partial, rendered from cart_compute(), so its
   numbers are the bag page's numbers: the lines, the saving, the free-shipping bar, one upsell, Checkout. */
require_once __DIR__.'/orders.php';
require_once __DIR__.'/offers.php';

function cart_drawer_html(): string
{
    $t = cart_compute();
    $currency = (string)$t['currency'];
    $m = static fn($amount) => esc(money_in((float)$amount, $currency));
    $products = [];
    foreach ($t['items'] as $it) { $p = product((int)$it['product_id']); if ($p) $products[(int)$it['product_id']] = $p; }
    $items = array_values(array_filter($t['items'], static fn($it) => isset($products[(int)$it['product_id']])));
    $net = (float)$t['subtotal'] - (float)$t['savings'] - (float)($t['qty_savings'] ?? 0);
    $country = country_current();
    $free = function_exists('pricing_free_shipping_threshold') ? pricing_free_shipping_threshold($country) : null;
    $count = 0; foreach ($items as $it) $count += (int)$it['qty'];
    $h = '<div class="bag-head"><b>Your bag</b><span>'.$count.' item'.($count === 1 ? '' : 's').'</span><button type="button" class="bag-x" id="bagX" aria-label="Close">&times;</button></div>';
    if (!$items) {
        return $h.'<div class="bag-empty"><p>Your bag is empty.</p><a class="btn" href="/m/quiz.php">Find your bottle in 60 seconds</a><a class="textlink" href="/m/shop.php">Shop the line &rarr;</a></div>';
    }
    if ($free !== null && $free > 0) {
        $pct = max(0, min(100, (int)round($net / $free * 100)));
        $h .= '<div class="bag-ship">'.($net < $free ? 'You are <b>'.$m($free - $net).'</b> from free shipping' : 'You have <b>free shipping</b>').'<div class="bag-track"><i style="width:'.$pct.'%"></i></div></div>';
    }
    $h .= '<div class="bag-lines">';
    foreach ($items as $it) {
        $p = $products[(int)$it['product_id']]; $img = pimg($p);
        $h .= '<div class="bag-line"><a class="bag-pic" href="/m/product.php?id='.(int)$p['product_id'].'">'.($img !== '' ? '<img src="'.esc($img).'" alt="">' : '').'</a>'
            .'<div class="bag-main"><a href="/m/product.php?id='.(int)$p['product_id'].'"><b>'.esc((string)$p['product_name']).'</b></a><span>Qty '.(int)$it['qty'].' &middot; '.$m($it['price']).' each'.(!empty($it['sub']) ? ' &middot; Smartship' : '').(!empty($it['is_pack']) ? ' &middot; Pack' : '').'</span></div>'
            .'<div class="bag-right"><b>'.$m($it['line']).'</b><a href="/m/add.php?remove='.(int)$p['product_id'].'&amp;t='.esc(csrf_token()).'" class="bag-rm" data-bag-remove="'.(int)$p['product_id'].'" aria-label="Remove '.esc((string)$p['product_name']).'">Remove</a></div></div>';
    }
    $h .= '</div>';
    if (function_exists('routine_next') && !pricing_is_member_channel(price_channel_current())) {
        $ru = 0; foreach ($items as $it) { if (empty($it['is_pack']) && empty($it['sub'])) $ru += (int)$it['qty']; }
        $rn = routine_next($ru);
        if ($ru >= 1 && $rn) $h .= '<p class="bag-save">Add '.(int)$rn['need'].' more bottle'.((int)$rn['need'] === 1 ? '' : 's').' and save '.(int)$rn['discount_pct'].'% on everything in your bag.</p>';
        elseif ($ru >= 1 && routine_pct($ru) > 0) $h .= '<p class="bag-save">Your '.(int)routine_pct($ru).'% routine saving is on.</p>';
    }
    /* one upsell: the first bottle people pair with what is in the bag */
    $up = function_exists('cart_upsells') ? array_slice((array)cart_upsells(array_map('intval', array_column($items, 'product_id'))), 0, 1) : [];
    if ($up) {
        $u = $up[0]; $uu = price_unit($u, price_channel_current());
        $h .= '<div class="bag-up"><span class="eyebrow">People pair it with</span><div class="bag-up-row"><img src="'.esc(pphoto($u)).'" alt=""><div><b>'.esc((string)$u['product_name']).'</b><span>'.esc(money_in($uu['local'], $uu['currency'])).'</span></div><a class="btn btn-out" href="/m/add.php?id='.(int)$u['product_id'].'" data-bag-add="1">Add</a></div></div>';
    }
    $h .= '<div class="bag-tot"><div><span>Subtotal</span><b>'.$m($t['subtotal']).'</b></div>'
        .((float)$t['savings'] > 0 ? '<div class="is-save"><span>Smartship savings</span><b>&minus;'.$m($t['savings']).'</b></div>' : '')
        .((float)($t['qty_savings'] ?? 0) > 0 ? '<div class="is-save"><span>Savings</span><b>&minus;'.$m($t['qty_savings']).'</b></div>' : '')
        .((float)$t['discount'] > 0 ? '<div class="is-save"><span>Discount</span><b>&minus;'.$m($t['discount']).'</b></div>' : '')
        .'<div class="is-total"><span>Total</span><b>'.$m($t['total']).'</b></div>'
        .'<small>'.(!empty($t['shipping_estimated']) ? 'Delivery is priced from your address at checkout. ' : '').(money_back_line() !== '' ? esc(ucfirst(money_back_line())).'.' : '').'</small></div>'
        .'<div class="bag-acts"><a class="btn" href="/m/checkout.php">Checkout</a><a class="textlink" href="/m/cart.php">View the bag &rarr;</a></div>';
    return $h;
}
