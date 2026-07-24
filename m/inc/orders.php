<?php
/* Orders: persistence + confirmation email. The spine that connects cart -> order -> first-party data -> lifecycle email. */
require_once __DIR__.'/mailer.php';   // pulls lib (db/esc) + mailer (email_layout, mail_enqueue, app_url)

function orders_db(){
  static $ready = false; $l = db(); if (!$l) return null;
  if ($ready) return $l;
  @mysqli_query($l, "CREATE TABLE IF NOT EXISTS m_orders (
    id INT AUTO_INCREMENT PRIMARY KEY, ref VARCHAR(24) NOT NULL, user_id VARCHAR(110) DEFAULT '',
    email VARCHAR(190) NOT NULL, name VARCHAR(190) DEFAULT '', phone VARCHAR(60) DEFAULT '', address TEXT,
    subtotal DECIMAL(10,2) DEFAULT 0, discount DECIMAL(10,2) DEFAULT 0, shipping DECIMAL(10,2) DEFAULT 0,
    total DECIMAL(10,2) DEFAULT 0, code VARCHAR(40) DEFAULT '', is_subscription TINYINT DEFAULT 0,
    source VARCHAR(60) DEFAULT 'web', status VARCHAR(20) DEFAULT 'reserved',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP, KEY k_email(email), KEY k_ref(ref)
  ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
  @mysqli_query($l, "CREATE TABLE IF NOT EXISTS m_order_items (
    id INT AUTO_INCREMENT PRIMARY KEY, order_id INT NOT NULL, product_id INT, name VARCHAR(190),
    qty INT DEFAULT 1, price DECIMAL(10,2) DEFAULT 0, is_sub TINYINT DEFAULT 0, KEY k_order(order_id)
  ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
  /* tracking columns (added once; MySQL 8 has no ADD COLUMN IF NOT EXISTS) */
  $have=[]; if(($q=@mysqli_query($l,"SHOW COLUMNS FROM m_orders"))) while($r=mysqli_fetch_assoc($q)) $have[$r['Field']]=1;
  if(!isset($have['tracking_number'])) @mysqli_query($l,"ALTER TABLE m_orders ADD COLUMN tracking_number VARCHAR(120) DEFAULT '', ADD COLUMN carrier VARCHAR(60) DEFAULT '', ADD COLUMN shipped_at DATETIME NULL");
  if(!isset($have['utm_source'])) @mysqli_query($l,"ALTER TABLE m_orders ADD COLUMN utm_source VARCHAR(120) DEFAULT '', ADD COLUMN utm_medium VARCHAR(120) DEFAULT '', ADD COLUMN utm_campaign VARCHAR(120) DEFAULT '', ADD COLUMN utm_content VARCHAR(120) DEFAULT '', ADD COLUMN utm_term VARCHAR(120) DEFAULT '', ADD COLUMN referrer VARCHAR(300) DEFAULT '', ADD COLUMN landing VARCHAR(200) DEFAULT ''");
  if(!isset($have['paypal_order_id'])) @mysqli_query($l,"ALTER TABLE m_orders ADD COLUMN paypal_order_id VARCHAR(64) DEFAULT '', ADD COLUMN paypal_capture_id VARCHAR(64) DEFAULT '', ADD KEY k_ppoid(paypal_order_id)");
  if(!isset($have['stock_applied'])) @mysqli_query($l,"ALTER TABLE m_orders ADD COLUMN stock_applied TINYINT DEFAULT 0");
  if(!isset($have['tax'])) @mysqli_query($l,"ALTER TABLE m_orders ADD COLUMN tax DECIMAL(10,2) DEFAULT 0, ADD COLUMN tax_state VARCHAR(8) DEFAULT ''");
  /* subscriptions table lives here (NOT inside create_order) so DDL never breaks the order transaction */
  @mysqli_query($l, "CREATE TABLE IF NOT EXISTS m_subscriptions (id INT AUTO_INCREMENT PRIMARY KEY, user_id VARCHAR(110) DEFAULT '', email VARCHAR(190), product_id INT, qty INT DEFAULT 1, interval_days INT DEFAULT 30, price DECIMAL(10,2) DEFAULT 0, status VARCHAR(20) DEFAULT 'active', next_ship DATE, provider VARCHAR(40) DEFAULT '', provider_ref VARCHAR(120) DEFAULT '', created_at DATETIME DEFAULT CURRENT_TIMESTAMP, cancel_reason VARCHAR(190), canceled_at DATETIME, updated_at DATETIME) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
  $ready = true; return $l;
}
function order_ref(){ return 'UP-'.strtoupper(bin2hex(random_bytes(4))); }

/* Sales tax: home-state nexus model. Set TAX_STATE (e.g. "TX") + TAX_RATE (e.g. "8.25")
   and orders shipping to that state get taxed on the discounted product total (not shipping).
   Both unset (the default) => 0 tax everywhere: identical behavior to before. */
function tax_rate_for($state){
  $cfgState = strtoupper(trim((string)getenv('TAX_STATE')));
  $rate = (float)getenv('TAX_RATE');
  if ($cfgState === '' || $rate <= 0) return 0.0;
  return (strtoupper(trim((string)$state)) === $cfgState) ? $rate : 0.0;
}

/* Single source of truth for cart math — used by checkout, PayPal, and (future) cart.
   $state = destination state (2-letter) when known; '' computes without tax. */
function cart_compute($state=''){
  @include_once __DIR__.'/offers.php';
  $cart=$_SESSION['mcart']??[]; $subs=subscriptions_enabled() ? ($_SESSION['msub']??[]) : [];
  $items=[]; $sub=0; $sav=0; $qsav=0;
  foreach($cart as $id=>$qty){ $p=product($id); if(!$p) continue; $isSub=isset($subs[$id]); $line=(float)$p['price']*(int)$qty;
    if($isSub){ $sav+=round($line*0.20,2); }                       // Subscribe & Save 20%
    elseif(function_exists('qty_break')){ $qb=qty_break($id,$qty); if($qb){ $qsav+=round($line*$qb['discount_pct']/100,2); } }  // bulk qty-break (doesn't stack with S&S)
    $sub+=$line;
    $items[]=['product_id'=>(int)$id,'name'=>$p['product_name'],'qty'=>(int)$qty,'price'=>(float)$p['price'],'sub'=>$isSub?1:0,'line'=>$line]; }
  $net=$sub-$sav-$qsav; $V=['WELCOME10'=>10,'UPWARD10'=>10,'SAVE15'=>15,'FREESHIP'=>0]; $code=$_SESSION['mcode']??''; $disc=0; $ship=($net>=99||$net==0)?0:6.95;
  if($code==='FREESHIP') $ship=0;
  elseif(isset($V[$code])) $disc=round($net*$V[$code]/100,2);
  elseif($code!=='' && function_exists('promo_lookup') && ($pr=promo_lookup($code))){           // admin-managed promo code
    if((float)$pr['min_subtotal']<=0 || $net>=(float)$pr['min_subtotal']){
      if($pr['kind']==='freeship') $ship=0; else $disc=round($net*max(0,(int)$pr['value'])/100,2);
    }
  }
  /* Ambassador-referred friend (arrived via a ?ref= link or an ambassador code) gets an automatic welcome discount. */
  if(!empty($_SESSION['mref'])){ $ambPct=(int)(getenv('AMBASSADOR_WELCOME')?:10); $ambDisc=round($net*$ambPct/100,2);
    if($ambDisc>$disc){ $disc=$ambDisc; if(!isset($V[$code])) $code='FRIEND'.$ambPct; } }
  $taxRate=tax_rate_for($state);
  $tax=$taxRate>0 ? round(max(0,$net-$disc)*$taxRate/100,2) : 0.0;
  $grand=max(0,$net-$disc)+$ship+$tax;
  return ['items'=>$items,'subtotal'=>$sub,'savings'=>$sav,'qty_savings'=>$qsav,'discount'=>$disc,'shipping'=>$ship,'tax'=>$tax,'tax_state'=>($tax>0?strtoupper(trim((string)$state)):''),'total'=>$grand,'is_subscription'=>!empty($subs)?1:0,'code'=>$code];
}

/* $o: email,name,phone,address,user_id,items[{product_id,name,qty,price,sub,line}],subtotal,discount,shipping,total,code,is_subscription,source */
function create_order($o){
  $l = orders_db(); if (!$l) return null;
  $ref = order_ref();
  $uid=(string)($o['user_id']??''); $em=strtolower(trim($o['email'])); $nm=(string)($o['name']??''); $ph=(string)($o['phone']??''); $ad=(string)($o['address']??'');
  $sub=(float)$o['subtotal']; $dis=(float)($o['discount']??0); $shp=(float)($o['shipping']??0); $tax=(float)($o['tax']??0); $txs=(string)($o['tax_state']??''); $tot=(float)$o['total'];
  $code=(string)($o['code']??''); $isSub=(int)($o['is_subscription']??0); $src=(string)($o['source']??'web');
  /* Atomic: the order header + its line items land together or not at all. */
  @mysqli_begin_transaction($l);
  $st=mysqli_prepare($l,"insert into m_orders (ref,user_id,email,name,phone,address,subtotal,discount,shipping,tax,tax_state,total,code,is_subscription,source) values (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)");
  mysqli_stmt_bind_param($st,'ssssssddddsdsis',$ref,$uid,$em,$nm,$ph,$ad,$sub,$dis,$shp,$tax,$txs,$tot,$code,$isSub,$src);
  if(!mysqli_stmt_execute($st)){ @mysqli_rollback($l); return null; }
  $oid=mysqli_insert_id($l);
  foreach(($o['items']??[]) as $it){
    $pid=(int)($it['product_id']??0); $inm=(string)($it['name']??''); $q=(int)($it['qty']??1); $pr=(float)($it['price']??0); $is=(int)($it['sub']??0);
    $is2=mysqli_prepare($l,"insert into m_order_items (order_id,product_id,name,qty,price,is_sub) values (?,?,?,?,?,?)");
    mysqli_stmt_bind_param($is2,'iisidi',$oid,$pid,$inm,$q,$pr,$is);
    if(!@mysqli_stmt_execute($is2)){ @mysqli_rollback($l); return null; }
  }
  @mysqli_commit($l);
  /* Persist first-touch marketing attribution onto the order (which channel earned this sale). */
  $a = function_exists('attribution') ? attribution() : [];
  if ($a) {
    $us=(string)($a['source']??''); $um=(string)($a['medium']??''); $uc=(string)($a['campaign']??'');
    $uco=(string)($a['content']??''); $ut=(string)($a['term']??''); $rf=(string)($a['referrer']??''); $ld=(string)($a['landing']??'');
    $ua=mysqli_prepare($l,"update m_orders set utm_source=?,utm_medium=?,utm_campaign=?,utm_content=?,utm_term=?,referrer=?,landing=? where id=?");
    if($ua){ mysqli_stmt_bind_param($ua,'sssssssi',$us,$um,$uc,$uco,$ut,$rf,$ld,$oid); @mysqli_stmt_execute($ua); }
  }
  /* Subscribe & Save -> create real recurring subscription records (one per sub item).
     Table is ensured in orders_db(); the reusable payment token attaches on capture. */
  foreach (($o['items']??[]) as $it) { if (!subscriptions_enabled() || empty($it['sub'])) continue;
    $sp=(int)($it['product_id']??0); $sq=(int)($it['qty']??1); $spr=(float)($it['price']??0);
    $ss=mysqli_prepare($l,"INSERT INTO m_subscriptions (user_id,email,product_id,qty,interval_days,price,status,next_ship,provider) VALUES (?,?,?,?,30,?,'active',DATE_ADD(CURDATE(),INTERVAL 30 DAY),?)");
    if($ss){ mysqli_stmt_bind_param($ss,'ssiids',$uid,$em,$sp,$sq,$spr,$src); @mysqli_stmt_execute($ss); } }

  /* Connect to the MLM commission engine: record (pending) referral commission for this
     order. Credited to the referrer's real e-wallet on payment capture. Never breaks the order. */
  @include_once __DIR__.'/commission.php';
  if (function_exists('commission_record')) @commission_record(['ref'=>$ref,'user_id'=>$uid,'email'=>$em,'subtotal'=>$sub], false);
  return ['id'=>$oid,'ref'=>$ref];
}

/* $paid=true => a real confirmed/paid order. $paid=false => a reserved (not-yet-charged)
   order, e.g. the pre-PayPal reserve path — never call it "confirmed" or a "receipt". */
/* Decrement product stock for a PAID order — exactly once (m_orders.stock_applied guard).
   Never lets qty go below 0. Call whenever an order transitions to paid. */
function inventory_apply($ref){
  $l = orders_db(); if (!$l) return false;
  $eRef = mysqli_real_escape_string($l, trim((string)$ref)); if ($eRef === '') return false;
  /* atomically claim the flag; a second call finds 0 affected rows and stops */
  @mysqli_query($l, "UPDATE m_orders SET stock_applied=1 WHERE ref='$eRef' AND stock_applied=0");
  if (mysqli_affected_rows($l) < 1) return false;   // already applied (or no such order)
  $q = @mysqli_query($l, "SELECT oi.product_id, oi.qty FROM m_order_items oi JOIN m_orders o ON o.id=oi.order_id WHERE o.ref='$eRef'");
  if ($q) while ($r = mysqli_fetch_assoc($q)) {
    $pid=(int)$r['product_id']; $n=max(0,(int)$r['qty']); if ($pid<=0 || $n<1) continue;
    @mysqli_query($l, "UPDATE eshop_products SET qty = GREATEST(0, CAST(qty AS SIGNED) - $n) WHERE product_id=$pid");
  }
  return true;
}

function queue_order_confirmation($email,$name,$ref,$items,$t,$paid=true){
  $li='';
  foreach($items as $it){ $li.='<tr><td style="padding:7px 0;border-bottom:1px solid #efe7d6;font-family:Arial;font-size:14px;color:#3a463d">'.esc($it['name']).' &times; '.(int)$it['qty'].(!empty($it['sub'])?' <span style="color:#15573e">&middot; Subscribe &amp; Save</span>':'').'</td><td align="right" style="padding:7px 0;border-bottom:1px solid #efe7d6;font-family:Arial;font-size:14px;color:#1d2a23">$'.number_format($it['line'],2).'</td></tr>'; }
  $lead = $paid
    ? 'Thanks'.($name?(', '.esc($name)):'').'! Your Upward order <b>'.esc($ref).'</b> is confirmed and paid.'
    : 'Thanks'.($name?(', '.esc($name)):'').'! Your Upward order <b>'.esc($ref).'</b> is <b>reserved</b> at this price &mdash; you have not been charged yet. We&rsquo;ll send a secure link to complete payment, then it ships.';
  $body='<p style="margin:0 0 14px">'.$lead.'</p>'
    .'<table role="presentation" width="100%" style="margin:6px 0 14px">'.$li.'</table>'
    .'<p style="margin:0 0 5px;font-size:14px">Subtotal: $'.number_format($t['subtotal'],2).'</p>'
    .(($t['savings']??0)>0?'<p style="margin:0 0 5px;font-size:14px;color:#15573e">Subscribe &amp; Save: &minus;$'.number_format($t['savings'],2).'</p>':'')
    .(($t['discount']??0)>0?'<p style="margin:0 0 5px;font-size:14px;color:#a8623f">Discount: &minus;$'.number_format($t['discount'],2).'</p>':'')
    .'<p style="margin:0 0 5px;font-size:14px">Shipping: '.($t['shipping']==0?'FREE':'$'.number_format($t['shipping'],2)).'</p>'
    .(($t['tax']??0)>0?'<p style="margin:0 0 5px;font-size:14px">Sales tax'.(!empty($t['tax_state'])?' ('.esc($t['tax_state']).')':'').': $'.number_format($t['tax'],2).'</p>':'')
    .'<p style="margin:0 0 16px;font-weight:bold;font-size:16px;color:#1d2a23">Total: $'.number_format($t['total'],2).'</p>'
    .($paid
      ? '<p style="margin:0 0 14px">We&rsquo;ll email tracking as soon as it ships. And remember &mdash; every order funds a meal and plants a tree through <b>Upward Revive</b>. Feel the lift, pass it on.</p>'
      : '<p style="margin:0 0 14px">No payment has been taken. We&rsquo;ll be in touch shortly with a secure way to complete your order at this reserved price.</p>');
  $subj = $paid ? ('Your Upward order '.$ref.' is confirmed') : ('We reserved your Upward order '.$ref);
  $head = $paid ? 'Order confirmed &mdash; feel the lift.' : 'Order reserved &mdash; not yet charged.';
  $cta  = $paid ? ['label'=>'View your account', 'url'=>app_url().'/m/account.php'] : ['label'=>'View your order', 'url'=>app_url().'/m/account.php'];
  $html=email_layout($head, $body, $cta);
  return mail_enqueue($email, $name, $paid?'order_confirmation':'order_reserved', $subj, $html, 'oc:'.$ref);
}
