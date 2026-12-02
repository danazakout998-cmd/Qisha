<?php
/* =====================================================================
   includes/footer.php — the bottom of every page: Sadu band, links, scripts.
   ===================================================================== */
?>
</main>

<div class="sadu" aria-hidden="true"></div>
<footer class="site-footer">
  <div class="wrap foot-grid">
    <div>
      <a class="logo" href="index.php"><?= logo_svg(30) ?><b>qisha</b></a>
      <?= t('One request, every quote. Qisha connects event organizers in Saudi Arabia with approved local suppliers.',
            'طلب واحد وكل العروض. Qisha تربط منظّمي الفعاليات في السعودية بالموردين المعتمدين.', 'p') ?>
    </div>
    <div>
      <?= t('Explore', 'تصفّح', 'h4') ?>
      <a href="index.php"><?= icon('home') ?><?= t('Home', 'الرئيسية') ?></a>
      <a href="requests.php"><?= icon('list') ?><?= t('Open requests', 'الطلبات المفتوحة') ?></a>
      <a href="suppliers_guide.php"><?= icon('store') ?><?= t('Suppliers guide', 'دليل الموردين') ?></a>
    </div>
    <div>
      <?= t('Account', 'الحساب', 'h4') ?>
      <?php if (current_user()): ?>
        <a href="account.php"><?= icon('user') ?><?= t('My account', 'حسابي') ?></a>
        <a href="logout.php"><?= icon('logout') ?><?= t('Log out', 'تسجيل الخروج') ?></a>
      <?php else: ?>
        <a href="login.php"><?= icon('login') ?><?= t('Log in', 'تسجيل الدخول') ?></a>
        <a href="register.php"><?= icon('user') ?><?= t('Create an account', 'إنشاء حساب') ?></a>
      <?php endif; ?>
      <a href="create_request.php"><?= icon('plus') ?><?= t('Post a request', 'أضف طلبًا') ?></a>
    </div>
  </div>
  <div class="wrap foot-bottom">
    <?= t('© 2026 Qisha · CS2111 final project · photos from Pexels', '© 2026 Qisha · مشروع CS2111 النهائي · الصور من Pexels') ?>
    <a href="#top" class="to-top"><?= t('Back to top', 'إلى الأعلى') ?> ↑</a>
  </div>
</footer>

<!-- Smooth scrolling library (optional: the site works without it) -->
<script src="https://cdn.jsdelivr.net/npm/lenis@1.1.13/dist/lenis.min.js" defer></script>
<script src="assets/js/app.js"></script>
</body>
</html>
