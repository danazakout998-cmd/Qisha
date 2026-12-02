<?php
/* =====================================================================
   includes/header.php — the top of every page: <head>, logo, navigation.
   Each page sets these before including this file:
     $title     page title (English)      $title_ar  page title (Arabic)
     $active    which nav link to highlight ('home', 'requests', ...)
     $loader    true only on the home page (shows the logo loading screen)
   ===================================================================== */
$user   = current_user();
$active = $active ?? '';
$loader = $loader ?? false;

// One nav link with an icon. The active page gets aria-current for screen readers.
function nav_link($href, $key, $active, $ic, $en, $ar) {
    $cur = $key === $active ? ' aria-current="page"' : '';
    return '<a href="' . $href . '"' . $cur . '>' . icon($ic) . t($en, $ar) . '</a>';
}
?>
<!doctype html>
<html lang="en" dir="ltr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title ?? 'Qisha') ?> · Qisha</title>
<meta name="description" content="Qisha: post what your event needs once, approved Saudi suppliers send quotes, you approve the best.">
<script>
// Runs before the page is drawn: apply the saved language (no flash of the wrong
// direction), and switch the animations on unless the visitor prefers reduced motion.
(function () {
  var root = document.documentElement, lang = null;
  try { lang = localStorage.getItem('qishaLang'); } catch (e) {}
  if (lang === 'ar') { root.lang = 'ar'; root.dir = 'rtl'; }
  if (!matchMedia('(prefers-reduced-motion: reduce)').matches) root.classList.add('m');
  // Safety net: if app.js never runs, show everything instead of hidden content
  setTimeout(function () { if (!window.qishaReady) root.classList.remove('m'); }, 3000);
})();
</script>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Reem+Kufi:wght@500;600;700&family=IBM+Plex+Sans+Arabic:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/css/style.css">
<link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 40 40'%3E%3Cpath d='M20 1.6 28.4 10 20 18.4 11.6 10ZM10 11.6 18.4 20 10 28.4 1.6 20ZM20 21.6 28.4 30 20 38.4 11.6 30Z' fill='%230b6b3a'/%3E%3Cpath d='M30 11.6 38.4 20 30 28.4 21.6 20Z' fill='%23c9973f'/%3E%3C/svg%3E">
</head>
<body>

<?php if ($loader): ?>
<!-- Loading screen: the logo builds itself (three quotes arrive, the gold one is picked) -->
<div id="loader" aria-hidden="true"><div class="loader-mark"><?= logo_svg(84) ?><b>qisha</b></div></div>
<?php endif; ?>

<a class="skip" href="#main"><?= t('Skip to content', 'تخطَّ إلى المحتوى') ?></a>

<header class="site-header" id="top">
  <div class="wrap bar">
    <a class="logo" href="index.php" aria-label="Qisha home"><?= logo_svg() ?><b>qisha</b></a>

    <div class="menu" id="menu">
      <nav class="nav-links" aria-label="Main">
        <?= nav_link('index.php', 'home', $active, 'home', 'Home', 'الرئيسية') ?>
        <?= nav_link('requests.php', 'requests', $active, 'list', 'Requests', 'الطلبات') ?>
        <?= nav_link('suppliers_guide.php', 'guide', $active, 'store', 'Suppliers', 'الموردون') ?>
        <?php if ($user && $user['role'] === 'admin'): ?>
          <?= nav_link('admin.php', 'admin', $active, 'shield', 'Admin', 'الإدارة') ?>
        <?php endif; ?>
      </nav>
      <div class="nav-actions">
        <?php if ($user): ?>
          <a class="btn line" href="account.php"<?= $active === 'account' ? ' aria-current="page"' : '' ?>><?= icon('user') ?><span><?= e(explode(' ', $user['name'])[0]) ?></span></a>
          <a class="btn ghost" href="logout.php" title="Log out"><?= icon('logout') ?><?= t('Log out', 'خروج') ?></a>
        <?php else: ?>
          <a class="btn line" href="login.php"<?= $active === 'login' ? ' aria-current="page"' : '' ?>><?= icon('login') ?><?= t('Log in', 'تسجيل الدخول') ?></a>
        <?php endif; ?>
        <?php if (!$user || $user['role'] !== 'supplier'): ?>
          <a class="btn" href="create_request.php"><?= icon('plus') ?><?= t('Post a request', 'أضف طلبًا') ?></a>
        <?php endif; ?>
      </div>
    </div>

    <button class="lang" id="lang" type="button" aria-label="Switch language"><?= icon('globe') ?><span>العربية</span></button>
    <button class="burger" id="burger" type="button" aria-controls="menu" aria-expanded="false" aria-label="Menu"><span></span><span></span></button>
  </div>
</header>

<?php if (!empty($_SESSION['flash'])): $f = $_SESSION['flash']; unset($_SESSION['flash']); ?>
<div class="flash flash-<?= e($f['type']) ?>" role="status">
  <div class="wrap"><?= t($f['en'], $f['ar'], 'p') ?><button type="button" class="flash-x" aria-label="Close">×</button></div>
</div>
<?php endif; ?>

<main id="main">
