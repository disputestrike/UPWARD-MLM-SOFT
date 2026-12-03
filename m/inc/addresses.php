<?php
/* Saved address book — lets a logged-in customer store shipping addresses for
   one-tap checkout. Ownership is always scoped to the current user (user_id,
   with email as a legacy fallback). All writes go through prepared statements. */
require_once __DIR__.'/lib.php';

function addresses_db(){
  return db();
}

/* All saved addresses for a user, default first, then newest. */
function addresses_for($uid, $email){
  $l = addresses_db(); if (!$l) return [];
  $uid = (string)$uid; $email = strtolower((string)$email); $rows = [];
  /* addresses saved under an email belong to this account only once it has proved it owns that email (security
     review 2026-12-03): otherwise anyone who registers with a shopper's address would see where they live */
  if ($email !== '' && function_exists('customer_email_verified') && !customer_email_verified($email)) $email = '';
  $st = mysqli_prepare($l, "select * from m_addresses where (user_id<>'' and user_id=?) or (email<>'' and email=?) order by is_default desc, id desc");
  if (!$st) return [];
  mysqli_stmt_bind_param($st, 'ss', $uid, $email); mysqli_stmt_execute($st);
  $res = mysqli_stmt_get_result($st); while ($r = mysqli_fetch_assoc($res)) $rows[] = $r;
  return $rows;
}

/* The default (or most-recent) address for a user, or null. */
function address_default($uid, $email){
  $rows = addresses_for($uid, $email);
  return $rows ? $rows[0] : null;
}

/* One address by id, ONLY if it belongs to this user. Null otherwise. */
function address_owned($id, $uid, $email){
  $l = addresses_db(); if (!$l) return null;
  $id = (int)$id; $uid = (string)$uid; $email = strtolower((string)$email);
  $st = mysqli_prepare($l, "select * from m_addresses where id=? and ((user_id<>'' and user_id=?) or (email<>'' and email=?)) limit 1");
  if (!$st) return null;
  mysqli_stmt_bind_param($st, 'iss', $id, $uid, $email); mysqli_stmt_execute($st);
  return mysqli_fetch_assoc(mysqli_stmt_get_result($st)) ?: null;
}

/* The countries an address can be saved for, code => name: the countries the store is open in. */
function address_countries(){
  $out = [];
  if (function_exists('countries_all')) foreach (countries_all(true) as $code => $row) $out[strtoupper((string)$code)] = (string)($row['name'] ?? $code);
  return $out ?: ['US' => 'United States'];
}
/* The country an address is saved under: the one chosen when the store is open there, otherwise the shopper's own
   country (the one their prices are in). Never a silent "US" for everyone (go-live audit 2026-11-12, #104). */
function address_country_code($chosen){
  $chosen = strtoupper(trim((string)$chosen));
  $countries = address_countries();
  if ($chosen !== '' && isset($countries[$chosen])) return $chosen;
  $current = function_exists('country_current') ? strtoupper((string)(country_current()['country_code'] ?? '')) : '';
  if ($current !== '' && isset($countries[$current])) return $current;
  return (string)array_key_first($countries);
}
/* A postal code is asked for where delivery is priced by it: a United States ZIP. Elsewhere it is optional, as at checkout. */
function address_postal_required($country){ return strtoupper(trim((string)$country)) === 'US'; }

/* Insert or update (when id>0 and owned). Returns the address id, or 0 on failure.
   $d keys: id,label,name,line1,line2,city,state,zip,country,phone,is_default */
function address_save($uid, $email, $d){
  $l = addresses_db(); if (!$l) return 0;
  $uid = (string)$uid; $email = strtolower((string)$email);
  $f = function($k) use ($d){ return trim((string)($d[$k] ?? '')); };
  $label=$f('label'); $name=$f('name'); $line1=$f('line1'); $line2=$f('line2');
  $city=$f('city'); $state=$f('state'); $zip=$f('zip'); $country=address_country_code($f('country')); $phone=$f('phone');
  $isDef = !empty($d['is_default']) ? 1 : 0;
  $id = (int)($d['id'] ?? 0);
  if ($line1==='' || $city==='' || ($zip==='' && address_postal_required($country))) return 0;   // minimum viable address: a ZIP only where one is needed

  if ($id > 0) {
    if (!address_owned($id, $uid, $email)) return 0;       // not yours -> refuse
    $st = mysqli_prepare($l, "update m_addresses set label=?,name=?,line1=?,line2=?,city=?,state=?,zip=?,country=?,phone=?,is_default=? where id=?");
    mysqli_stmt_bind_param($st, 'sssssssssii', $label,$name,$line1,$line2,$city,$state,$zip,$country,$phone,$isDef,$id);
    if (!mysqli_stmt_execute($st)) return 0;
  } else {
    /* dedupe: an identical street+ZIP already on file -> reuse it instead of duplicating */
    $existing = addresses_for($uid, $email);
    foreach ($existing as $ex) {
      /* the same street and ZIP; where there is no postal code, the same street and city */
      if (strcasecmp(trim($ex['line1']), $line1) === 0 && trim($ex['zip']) === $zip && ($zip !== '' || strcasecmp(trim($ex['city']), $city) === 0)) {
        if ($isDef) address_make_default((int)$ex['id'], $uid, $email);
        return (int)$ex['id'];
      }
    }
    /* first address for this user becomes the default automatically */
    if (!$existing) $isDef = 1;
    $st = mysqli_prepare($l, "insert into m_addresses (user_id,email,label,name,line1,line2,city,state,zip,country,phone,is_default) values (?,?,?,?,?,?,?,?,?,?,?,?)");
    mysqli_stmt_bind_param($st, 'sssssssssssi', $uid,$email,$label,$name,$line1,$line2,$city,$state,$zip,$country,$phone,$isDef);
    if (!mysqli_stmt_execute($st)) return 0;
    $id = mysqli_insert_id($l);
  }
  if ($isDef) address_make_default($id, $uid, $email);     // enforce single default
  return $id;
}

/* Make one address the sole default for this user. */
function address_make_default($id, $uid, $email){
  $l = addresses_db(); if (!$l) return false;
  if (!address_owned($id, $uid, $email)) return false;
  $uid = (string)$uid; $email = strtolower((string)$email); $id = (int)$id;
  $st = mysqli_prepare($l, "update m_addresses set is_default=0 where (user_id<>'' and user_id=?) or (email<>'' and email=?)");
  mysqli_stmt_bind_param($st, 'ss', $uid, $email); @mysqli_stmt_execute($st);
  $st = mysqli_prepare($l, "update m_addresses set is_default=1 where id=?");
  mysqli_stmt_bind_param($st, 'i', $id); return @mysqli_stmt_execute($st);
}

/* Delete an address (ownership-checked). If it was the default, promote the newest remaining one. */
function address_delete($id, $uid, $email){
  $l = addresses_db(); if (!$l) return false;
  $owned = address_owned($id, $uid, $email); if (!$owned) return false;
  $id = (int)$id;
  $st = mysqli_prepare($l, "delete from m_addresses where id=?");
  mysqli_stmt_bind_param($st, 'i', $id); if (!mysqli_stmt_execute($st)) return false;
  if (!empty($owned['is_default'])) {
    $rest = addresses_for($uid, $email);
    if ($rest) address_make_default($rest[0]['id'], $uid, $email);
  }
  return true;
}
