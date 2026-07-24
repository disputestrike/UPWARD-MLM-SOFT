<?php
/* Admin products — full catalog CRUD: list, ADD, edit (name/price/sku/category/description), DELETE. */
require_once __DIR__.'/inc.php';
admin_guard();

/* Self-heal: ensure the optional `sku` column exists so add/edit/list don't error on a deploy whose dump lacks it. */
if (($__l = db())) { $__ec = []; if (($__c = @mysqli_query($__l, "SHOW COLUMNS FROM eshop_products"))) while ($__r = mysqli_fetch_assoc($__c)) $__ec[$__r['Field']] = 1; if (!isset($__ec['sku'])) @mysqli_query($__l, "ALTER TABLE eshop_products ADD COLUMN sku VARCHAR(64) DEFAULT NULL"); }

$id   = (int)($_GET['id'] ?? 0);
$new  = isset($_GET['new']);
$msg  = ''; $msgClass = 'ok';

/* Legacy eshop_products has ~50 NOT NULL / no-default columns — blank-fill them for an INSERT. */
function eshop_required_cols($l){ $c=[]; $q=@mysqli_query($l,"SELECT COLUMN_NAME,DATA_TYPE FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='eshop_products' AND IS_NULLABLE='NO' AND COLUMN_DEFAULT IS NULL AND EXTRA NOT LIKE '%auto_increment%'"); if($q) while($r=mysqli_fetch_assoc($q)) $c[$r['COLUMN_NAME']]=strtolower($r['DATA_TYPE']); return $c; }
function eshop_blank($t){ if(in_array($t,['int','bigint','tinyint','smallint','double','decimal','float'],true))return '0'; if($t==='date')return date('Y-m-d'); if($t==='datetime'||$t==='timestamp')return date('Y-m-d H:i:s'); return ''; }

/* Handle a product image upload -> validated, moved outside the public code tree,
   returns the stored basename or null. Validates real mime via finfo, caps size, randomises the name. */
function product_image_upload($field='image_file'){
  if (empty($_FILES[$field]) || (($_FILES[$field]['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK)) return null;
  $f = $_FILES[$field];
  if ($f['size'] <= 0 || $f['size'] > 6*1024*1024) return null;                 // 0–6 MB
  $mime = '';
  if (function_exists('finfo_open')) { $fi = finfo_open(FILEINFO_MIME_TYPE); $mime = finfo_file($fi, $f['tmp_name']); finfo_close($fi); }
  $extByMime = ['image/jpeg'=>'jpg','image/pjpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp','image/gif'=>'gif'];
  $ext = $extByMime[$mime] ?? null;
  if (!$ext) return null;                                                       // not an allowed image type
  $dir = rtrim((string)(getenv('UPLOAD_DIR') ?: ''), '/\\');
  if ($dir === '' && !app_is_production()) $dir = sys_get_temp_dir().'/upward-product-images';
  if (!is_dir($dir)) @mkdir($dir, 0775, true);
  if (!is_dir($dir) || !is_writable($dir)) return null;
  $name = 'upw_'.bin2hex(random_bytes(6)).'.'.$ext;
  if (!@move_uploaded_file($f['tmp_name'], $dir.'/'.$name)) return null;
  return $name;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $l = db();
  if (!csrf_ok($_POST['csrf'] ?? '')) { $msg='Session expired — please retry.'; $msgClass='bad'; }
  else {
    $act = $_POST['act'] ?? '';
    if ($act === 'delete') {
      $pid=(int)($_POST['product_id']??0);
      if($pid>0){ $st=mysqli_prepare($l,"DELETE FROM eshop_products WHERE product_id=?"); mysqli_stmt_bind_param($st,'i',$pid); @mysqli_stmt_execute($st); header('Location: /m/admin/products.php?deleted=1'); exit; }
    } elseif ($act === 'add') {
      $name=trim($_POST['product_name']??''); $price=(float)($_POST['price']??0); $sku=trim($_POST['sku']??''); $desc=(string)($_POST['description']??''); $cat=trim($_POST['category']??'capsules');
      if($name===''){ $msg='Product name is required.'; $msgClass='bad'; $new=true; }
      else {
        $vals=[]; foreach(eshop_required_cols($l) as $col=>$t) $vals[$col]=eshop_blank($t);
        $vals=array_merge($vals,['product_name'=>$name,'product_brand'=>'Upward','price'=>(string)$price,'points'=>(string)$price,'bv'=>(string)$price,'rp'=>(string)$price,'dp'=>(string)$price,'wholesale_price'=>(string)$price,'discount'=>'0','qty'=>'999','product_type'=>'0','status'=>'1','category'=>$cat,'description'=>$desc,'image'=>'','date'=>date('Y-m-d'),'add_date_time'=>date('Y-m-d H:i:s'),'sku'=>($sku?:'UPW-'.strtoupper(substr(md5($name),0,5)))]);
        $im=product_image_upload(); if($im) $vals['image']=$im;
        $cols=array_keys($vals); $ph=implode(',',array_fill(0,count($cols),'?')); $ty=str_repeat('s',count($cols));
        $st=mysqli_prepare($l,"INSERT INTO eshop_products (`".implode('`,`',$cols)."`) VALUES ($ph)");
        if($st){ mysqli_stmt_bind_param($st,$ty,...array_values($vals)); if(@mysqli_stmt_execute($st)){ header('Location: /m/admin/products.php?id='.mysqli_insert_id($l).'&added=1'); exit; } }
        $msg='Could not add the product: '.mysqli_error($l); $msgClass='bad'; $new=true;
      }
    } else {
      $pid=(int)($_POST['product_id']??0);
      if($pid>0){ $name=trim($_POST['product_name']??''); $price=(float)($_POST['price']??0); $sku=trim($_POST['sku']??''); $desc=(string)($_POST['description']??''); $cat=trim($_POST['category']??''); $stk=max(0,(int)($_POST['qty']??0));
        $im=product_image_upload();
        if($im){ $st=mysqli_prepare($l,"UPDATE eshop_products SET product_name=?,price=?,sku=?,description=?,category=?,qty=?,image=? WHERE product_id=?"); mysqli_stmt_bind_param($st,'sssssssi',$name,$price,$sku,$desc,$cat,$stk,$im,$pid); }
        else    { $st=mysqli_prepare($l,"UPDATE eshop_products SET product_name=?,price=?,sku=?,description=?,category=?,qty=? WHERE product_id=?"); mysqli_stmt_bind_param($st,'sdsssii',$name,$price,$sku,$desc,$cat,$stk,$pid); }
        if(@mysqli_stmt_execute($st)) $msg='Saved.'; else { $msg='Could not save — please try again.'; $msgClass='bad'; } $id=$pid; }
    }
  }
}
if(isset($_GET['added']))   { $msg='Product added.'; }
if(isset($_GET['deleted'])) { $msg='Product deleted.'; }

admin_head('Products','products');
$csrf=csrf_token();

/* ---------- ADD form ---------- */
if ($new) {
  admin_pagehead('Add a product','New catalog item — appears on the storefront immediately. Price in USD.');
  echo '<p style="margin:-8px 0 22px"><a class="adm-link" href="/m/admin/products.php">&larr; All products</a></p>';
  if($msg) echo '<div class="auth-alert '.($msgClass==='ok'?'adm-ok':'').'">'.esc($msg).'</div>';
  ?>
  <div class="adm-panel adm-form"><form method="post" action="/m/admin/products.php" enctype="multipart/form-data">
    <input type="hidden" name="csrf" value="<?= esc($csrf) ?>"><input type="hidden" name="act" value="add">
    <label class="field"><span>Product name</span><input type="text" name="product_name" required></label>
    <div class="field-row">
      <label class="field"><span>Price (USD)</span><input type="number" name="price" step="0.01" min="0" value="6.00" required></label>
      <label class="field"><span>SKU</span><input type="text" name="sku" placeholder="auto if blank"></label>
      <label class="field"><span>Category</span><input type="text" name="category" value="capsules" placeholder="capsules / gummies"></label>
    </div>
    <label class="field"><span>Description</span><textarea name="description" rows="7" placeholder="Benefit-focused, FDA-compliant copy…"></textarea></label>
    <label class="field"><span>Product image <span class="adm-muted">(JPG/PNG/WebP, up to 6&nbsp;MB)</span></span><input type="file" name="image_file" accept="image/jpeg,image/png,image/webp"></label>
    <div class="adm-form-actions"><button class="btn" type="submit">Add product</button> <a class="btn btn-out" href="/m/admin/products.php">Cancel</a></div>
  </form></div>
  <?php admin_foot(); exit;
}

/* ---------- EDIT one product (+ delete) ---------- */
if ($id > 0) {
  $l = db(); $p = null;
  if ($l) { $st = mysqli_prepare($l, "SELECT product_id,product_name,price,sku,category,description,qty FROM eshop_products WHERE product_id=? LIMIT 1");
    mysqli_stmt_bind_param($st,'i',$id); mysqli_stmt_execute($st); $p = mysqli_fetch_assoc(mysqli_stmt_get_result($st)) ?: null; }
  if (!$p) { admin_pagehead('Product not found'); echo '<div class="adm-panel"><p class="adm-empty">No product with ID '.(int)$id.'.</p><p style="margin-top:12px"><a class="btn btn-out" href="/m/admin/products.php">&larr; Back</a></p></div>'; admin_foot(); exit; }
  admin_pagehead('Edit product #'.(int)$p['product_id'], 'Update the storefront name, price, SKU, category and description.');
  echo '<p style="margin:-8px 0 22px"><a class="adm-link" href="/m/admin/products.php">&larr; All products</a></p>';
  if ($msg) echo '<div class="auth-alert '.($msgClass==='ok'?'adm-ok':'').'">'.esc($msg).'</div>';
  ?>
  <div class="adm-panel adm-form">
    <form method="post" action="/m/admin/products.php?id=<?= (int)$p['product_id'] ?>" enctype="multipart/form-data">
      <input type="hidden" name="csrf" value="<?= esc($csrf) ?>">
      <input type="hidden" name="product_id" value="<?= (int)$p['product_id'] ?>">
      <label class="field"><span>Product name</span><input type="text" name="product_name" value="<?= esc($p['product_name']) ?>" required></label>
      <div class="field-row">
        <label class="field"><span>Price (USD)</span><input type="number" name="price" step="0.01" min="0" value="<?= esc(number_format((float)$p['price'],2,'.','')) ?>" required></label>
        <label class="field"><span>SKU</span><input type="text" name="sku" value="<?= esc($p['sku'] ?? '') ?>"></label>
        <label class="field"><span>Category</span><input type="text" name="category" value="<?= esc($p['category'] ?? '') ?>"></label>
        <label class="field"><span>Stock <span class="adm-muted">(0 = out of stock)</span></span><input type="number" name="qty" min="0" value="<?= (int)($p['qty'] ?? 0) ?>"></label>
      </div>
      <label class="field"><span>Description</span><textarea name="description" rows="8"><?= esc($p['description']) ?></textarea></label>
      <label class="field"><span>Product image <span class="adm-muted">(JPG/PNG/WebP, up to 6&nbsp;MB — leave blank to keep current)</span></span>
        <?php $curImg = pimg($p); if ($curImg !== ''): ?><img src="<?= esc($curImg) ?>" alt="" style="width:84px;height:84px;object-fit:cover;border-radius:10px;border:1px solid var(--line);margin-bottom:8px"><?php endif; ?>
        <input type="file" name="image_file" accept="image/jpeg,image/png,image/webp"></label>
      <div class="adm-form-actions">
        <button class="btn" type="submit">Save changes</button>
        <a class="btn btn-out" href="/m/product.php?id=<?= (int)$p['product_id'] ?>" target="_blank" rel="noopener">View on storefront &#8599;</a>
      </div>
    </form>
    <form method="post" action="/m/admin/products.php" style="margin-top:14px;border-top:1px solid var(--line);padding-top:14px" onsubmit="return confirm('Delete this product permanently? This cannot be undone.');">
      <input type="hidden" name="csrf" value="<?= esc($csrf) ?>"><input type="hidden" name="act" value="delete"><input type="hidden" name="product_id" value="<?= (int)$p['product_id'] ?>">
      <button class="btn" type="submit" style="background:#a3382b;border-color:#a3382b">Delete product</button>
    </form>
  </div>
  <?php admin_foot(); exit;
}

/* ---------- LIST (+ Add button, + per-row delete) ---------- */
$products = a_rows("SELECT product_id,product_name,price,sku FROM eshop_products WHERE product_name<>'' AND product_name<>'aa' ORDER BY product_id ASC");
admin_pagehead('Products', count($products).' items in the catalog. Click a row to edit, or add a new product.');
if ($msg) echo '<div class="auth-alert adm-ok" style="margin-bottom:1rem">'.esc($msg).'</div>';
?>
<p style="margin:-6px 0 16px"><a class="btn btn-teal" href="/m/admin/products.php?new=1">+ Add product</a></p>
<div class="adm-panel">
  <table class="adm-table">
    <thead><tr><th>ID</th><th>Name</th><th>SKU</th><th class="r">Price</th><th class="r">Actions</th></tr></thead>
    <tbody>
    <?php if (!$products): ?>
      <tr><td colspan="5" class="adm-empty">No products found.</td></tr>
    <?php else: foreach ($products as $p): ?>
      <tr>
        <td class="adm-muted"><?= (int)$p['product_id'] ?></td>
        <td><a class="adm-link" href="/m/admin/products.php?id=<?= (int)$p['product_id'] ?>"><?= esc($p['product_name']) ?></a></td>
        <td><?= $p['sku']!==null && $p['sku']!=='' ? esc($p['sku']) : '<span class="adm-muted">—</span>' ?></td>
        <td class="r"><?= money($p['price']) ?></td>
        <td class="r" style="white-space:nowrap">
          <a class="adm-link" href="/m/admin/products.php?id=<?= (int)$p['product_id'] ?>">Edit</a>
          <form method="post" action="/m/admin/products.php" style="display:inline" onsubmit="return confirm('Delete &quot;<?= esc(addslashes($p['product_name'])) ?>&quot; permanently?');">
            <input type="hidden" name="csrf" value="<?= esc($csrf) ?>"><input type="hidden" name="act" value="delete"><input type="hidden" name="product_id" value="<?= (int)$p['product_id'] ?>">
            <button type="submit" class="adm-link" style="background:none;border:0;cursor:pointer;color:#a3382b;font:inherit;padding:0 0 0 .6rem">Delete</button>
          </form>
        </td>
      </tr>
    <?php endforeach; endif; ?>
    </tbody>
  </table>
</div>
<?php admin_foot(); ?>
