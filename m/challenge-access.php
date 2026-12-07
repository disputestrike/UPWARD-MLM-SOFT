<?php
$PTITLE='Free Challenge Pass';
$ACTIVE='challenges';
$EXTRA_CSS='/m/inc/challenge.css?v='.(int)@filemtime(__DIR__.'/inc/challenge.css');
require_once __DIR__.'/inc/challenges.php';
@include_once __DIR__.'/inc/mailer.php';
if(!challenges_enabled()){http_response_code(503);header('Retry-After: 3600');echo 'Challenge access is not open yet.';exit;}
$mode=($_GET['mode']??'')==='signin'?'signin':'join';
$next=$_GET['next']??($_POST['next']??'/m/challenge.php');
$nextOk=preg_match('~^/m/[A-Za-z0-9_./?=&%-]*$~',$next)?$next:'/m/challenge.php';
if(logged_in()){header('Location: '.$nextOk);exit;}
$err='';$email='';
if($_SERVER['REQUEST_METHOD']==='POST'){
  if(!csrf_ok($_POST['csrf']??''))$err='Your session expired. Please try again.';
  elseif(!rate_limit(rate_key('challenge-access'),10,900))$err='Too many attempts. Please wait a few minutes.';
  elseif(($_POST['mode']??'')==='signin'){
    $mode='signin';$email=$_POST['login']??'';
    [$ok,$msg]=auth_login($email,$_POST['password']??'');
    if($ok){header('Location: '.$nextOk);exit;}$err=$msg;
  }else{
    $mode='join';$email=$_POST['email']??'';
    if(empty($_POST['terms']))$err='Please accept the Challenge Terms and Privacy Notice.';
    else{
      $d=['first_name'=>$_POST['first_name']??'','last_name'=>$_POST['last_name']??'','email'=>$email,'password'=>$_POST['password']??'','phone'=>'','ref'=>substr((string)($_SESSION['mref']??''),0,40),'source'=>'challenge'];
      [$ok,$msg]=auth_register($d);
      if($ok){
        if(function_exists('queue_verify'))@queue_verify($d['email'],$d['first_name']);
        header('Location: '.$nextOk);exit;
      }$err=$msg;
    }
  }
}
require_once __DIR__.'/inc/header.php';
?>
<main class="ch-shell ch-access"><div class="ch-wrap">
  <div class="ch-access-grid">
    <aside class="ch-access-copy">
      <div class="ch-eyebrow">Free Challenge Pass</div>
      <h1>Your place to track, connect, and keep going.</h1>
      <p>A Challenge Pass is free. It saves your progress, unlocks your cohort community, and keeps private health and progress information away from other participants and partners.</p>
      <div style="margin-top:28px;display:grid;gap:11px;font-size:.84rem;color:rgba(255,255,255,.84)"><span>✓ No purchase required</span><span>✓ Products are always optional</span><span>✓ Measurements private by default</span><span>✓ Public results are opt-in</span></div>
    </aside>
    <section class="ch-access-form">
      <div class="ch-tabs"><a class="<?= $mode==='join'?'on':'' ?>" href="?mode=join&amp;next=<?= urlencode($nextOk) ?>">Create pass</a><a class="<?= $mode==='signin'?'on':'' ?>" href="?mode=signin&amp;next=<?= urlencode($nextOk) ?>">Sign in</a></div>
      <?php if($err):?><div class="ch-alert bad"><?=esc($err)?></div><?php endif;?>
      <?php if($mode==='signin'):?>
        <h2 style="font:500 2rem var(--font);margin-bottom:8px">Welcome back.</h2><p class="ch-muted" style="margin-bottom:22px">Sign in to continue your challenge.</p>
        <form method="post">
          <input type="hidden" name="csrf" value="<?=csrf_token()?>"><input type="hidden" name="mode" value="signin"><input type="hidden" name="next" value="<?=esc($nextOk)?>">
          <div class="ch-field" style="margin-bottom:14px"><label>Email or username</label><input name="login" autocomplete="username" value="<?=esc($email)?>" required></div>
          <div class="ch-field" style="margin-bottom:18px"><label>Password</label><input type="password" name="password" autocomplete="current-password" required></div>
          <button class="ch-btn dark" style="width:100%" type="submit">Sign in</button>
        </form>
      <?php else:?>
        <h2 style="font:500 2rem var(--font);margin-bottom:8px">Create your free pass.</h2><p class="ch-muted" style="margin-bottom:22px">You can join whether or not you use Upward products.</p>
        <form method="post">
          <input type="hidden" name="csrf" value="<?=csrf_token()?>"><input type="hidden" name="mode" value="join"><input type="hidden" name="next" value="<?=esc($nextOk)?>">
          <div class="ch-form-grid">
            <div class="ch-field"><label>First name</label><input name="first_name" autocomplete="given-name" required></div>
            <div class="ch-field"><label>Last name</label><input name="last_name" autocomplete="family-name"></div>
            <div class="ch-field full"><label>Email</label><input type="email" name="email" autocomplete="email" value="<?=esc($email)?>" required></div>
            <div class="ch-field full"><label>Password</label><input type="password" name="password" autocomplete="new-password" minlength="12" required><small>Use at least 12 characters.</small></div>
            <label class="ch-check full" style="border-radius:10px;align-items:flex-start"><input type="checkbox" name="terms" value="1" required> <span>I agree to the <a href="/m/legal.php?doc=challenge-terms">Challenge Terms</a>, <a href="/m/legal.php?doc=challenge-privacy">Privacy Notice</a>, and confirm I am at least 18.</span></label>
          </div>
          <button class="ch-btn orange" style="width:100%;margin-top:18px" type="submit">Create free Challenge Pass</button>
        </form>
      <?php endif;?>
    </section>
  </div>
</div></main>
<?php require_once __DIR__.'/inc/footer.php';?>
