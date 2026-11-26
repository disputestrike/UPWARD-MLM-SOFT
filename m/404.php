<?php
http_response_code(404);
$PTITLE = 'Page not found';
require_once __DIR__.'/inc/header.php';
?>
<section><div class="wrap empty">
  <h1>Page not found</h1>
  <p style="margin:.6rem 0 1rem">That page is not here. It may have moved.</p>
  <p class="mk-acts"><a class="btn" href="/m/shop.php">Shop Upward</a><a class="btn btn-out" href="/m/index.php">Go home</a></p>
</div></section>
<?php require_once __DIR__.'/inc/footer.php'; ?>
