<?php
/* =====================================================================
   account.php — My account
   Organizers: their requests.   Suppliers: their quotes.
   Everyone: edit profile (Update) and delete their own account (Delete).
   ===================================================================== */
require 'config.php';
$user = require_login();
$uid = $user['id'];
$cats = rows("SELECT id, name_en, name_ar FROM categories ORDER BY id");
$errors = [];
$old = $user;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_ok()) {
        flash('Your session expired. Please try again.', 'انتهت الجلسة، حاول مرة أخرى.', 'error');
        redirect('account.php');
    }
    $action = $_POST['action'] ?? '';

    // ---- Update profile ----
    if ($action === 'profile') {
        $old['name']  = trim($_POST['name'] ?? '');
        $old['phone'] = trim($_POST['phone'] ?? '');
        $old['city']  = trim($_POST['city'] ?? '');
        $len = mb_strlen($old['name']);
        if ($len < 3 || $len > 80)                     $errors['name'] = ['Name must be 3 to 80 characters.', 'يجب أن يكون الاسم من 3 إلى 80 حرفًا.'];
        if (!preg_match('/^05\d{8}$/', $old['phone'])) $errors['phone'] = ['Use a Saudi mobile number like 0551234567.', 'استخدم رقم جوال سعودي مثل 0551234567.'];
        if (!isset(CITIES[$old['city']]))              $errors['city'] = ['Choose a city from the list.', 'اختر مدينة من القائمة.'];
        if (!$errors) {
            q("UPDATE users SET name = ?, phone = ?, city = ? WHERE id = ?", 'sssi', $old['name'], $old['phone'], $old['city'], $uid);
            $_SESSION['user'] = array_merge($user, ['name' => $old['name'], 'phone' => $old['phone'], 'city' => $old['city']]);
            flash('Your profile was saved.', 'تم حفظ ملفك.');
            redirect('account.php#profile');
        }
    }
    // ---- Delete my account (admins cannot delete themselves here) ----
    elseif ($action === 'delete_account' && $user['role'] !== 'admin') {
        q("DELETE FROM users WHERE id = ?", 'i', $uid);   // their requests and quotes are removed too (ON DELETE CASCADE)
        $_SESSION = [];
        session_regenerate_id(true);
        flash('Your account was deleted.', 'تم حذف حسابك.');
        redirect('index.php');
    }
}

// ---- Data for the dashboard ----
if ($user['role'] === 'supplier') {
    $items = rows("SELECT q.*, r.title, r.city, r.status AS req_status FROM quotes q JOIN requests r ON r.id = q.request_id
                   WHERE q.supplier_id = ? ORDER BY q.created_at DESC", 'i', $uid);
    $counts = ['all' => count($items), 'pending' => 0, 'accepted' => 0, 'value' => 0];
    foreach ($items as $i) {
        if ($i['status'] === 'pending') $counts['pending']++;
        if ($i['status'] === 'accepted') { $counts['accepted']++; $counts['value'] += $i['price']; }
    }
    $myCat = row("SELECT name_en, name_ar FROM categories WHERE id = ?", 'i', (int)$user['category_id']);
} else {
    $items = rows("SELECT r.*, c.name_en, c.name_ar, (SELECT COUNT(*) FROM quotes q WHERE q.request_id = r.id) AS n,
                          (SELECT MIN(price) FROM quotes q WHERE q.request_id = r.id) AS best
                   FROM requests r JOIN categories c ON c.id = r.category_id
                   WHERE r.user_id = ? ORDER BY r.created_at DESC, r.id DESC", 'i', $uid);
    $counts = ['all' => count($items), 'open' => 0, 'quotes' => 0, 'closed' => 0];
    foreach ($items as $i) {
        if ($i['status'] === 'open') $counts['open']++;
        if ($i['status'] === 'closed') $counts['closed']++;
        $counts['quotes'] += $i['n'];
    }
}

function err($errors, $f) { return isset($errors[$f]) ? t($errors[$f][0], $errors[$f][1]) : ''; }
function bad($errors, $f) { return isset($errors[$f]) ? ' bad' : ''; }
$roleNames = ['organizer' => ['Organizer', 'منظم'], 'supplier' => ['Supplier', 'مورد'], 'admin' => ['Admin', 'مشرف']];

$title = 'My account';
$active = 'account';
require 'includes/header.php';
?>

<section class="page-hero">
  <div class="wrap">
    <nav class="crumbs" aria-label="Breadcrumb"><a href="index.php"><?= t('Home', 'الرئيسية') ?></a> / <?= t('My account', 'حسابي') ?></nav>
    <h1 class="split-me"><?= e($user['name']) ?></h1>
    <p class="rv"><?= t($roleNames[$user['role']][0], $roleNames[$user['role']][1], 'span', ' class="tag"') ?>
      <?php if (!empty($myCat)): ?> <?= t($myCat['name_en'], $myCat['name_ar'], 'span', ' class="tag"') ?><?php endif; ?>
      <span class="muted"> · <?= city($user['city']) ?></span></p>
  </div>
</section>
<div class="cren down" aria-hidden="true"></div>

<section class="page wrap">
  <!-- Stats -->
  <div class="dash" data-reveal=".stat">
    <?php if ($user['role'] === 'supplier'): ?>
      <div class="stat"><b data-count="<?= $counts['all'] ?>"><?= $counts['all'] ?></b><?= t('quotes sent', 'عروض مرسلة') ?></div>
      <div class="stat"><b data-count="<?= $counts['pending'] ?>"><?= $counts['pending'] ?></b><?= t('waiting for a reply', 'بانتظار الرد') ?></div>
      <div class="stat"><b data-count="<?= $counts['accepted'] ?>"><?= $counts['accepted'] ?></b><?= t('jobs won', 'أعمال فزت بها') ?></div>
      <div class="stat"><b data-count="<?= (int)$counts['value'] ?>"><?= number_format($counts['value']) ?></b><?= t('SAR won', 'ر.س أرباح') ?></div>
    <?php else: ?>
      <div class="stat"><b data-count="<?= $counts['all'] ?>"><?= $counts['all'] ?></b><?= t('requests posted', 'طلبات منشورة') ?></div>
      <div class="stat"><b data-count="<?= $counts['open'] ?>"><?= $counts['open'] ?></b><?= t('open now', 'مفتوحة الآن') ?></div>
      <div class="stat"><b data-count="<?= $counts['quotes'] ?>"><?= $counts['quotes'] ?></b><?= t('quotes received', 'عروض مستلمة') ?></div>
      <div class="stat"><b data-count="<?= $counts['closed'] ?>"><?= $counts['closed'] ?></b><?= t('approved', 'تم اعتمادها') ?></div>
    <?php endif; ?>
  </div>

  <div class="tabs" role="tablist">
    <button class="tab" role="tab" id="tab-items" aria-controls="p-items" aria-selected="true"><?= $user['role'] === 'supplier' ? t('My quotes', 'عروضي') : t('My requests', 'طلباتي') ?></button>
    <button class="tab" role="tab" id="tab-profile" aria-controls="p-profile" aria-selected="false"><?= t('Profile', 'الملف الشخصي') ?></button>
  </div>

  <!-- Tab 1: my requests / my quotes -->
  <div class="tabpanel" id="p-items" role="tabpanel">
    <?php if (!$items): ?>
      <div class="panel empty">
        <?php if ($user['role'] === 'supplier'): ?>
          <?= t('You have not sent any quotes yet.', 'لم ترسل أي عروض بعد.', 'p') ?>
          <a class="btn" href="requests.php"><?= icon('list') ?><?= t('Find requests', 'تصفح الطلبات') ?></a>
        <?php else: ?>
          <?= t('You have not posted any requests yet.', 'لم تنشر أي طلبات بعد.', 'p') ?>
          <a class="btn" href="create_request.php"><?= icon('plus') ?><?= t('Post your first request', 'انشر طلبك الأول') ?></a>
        <?php endif; ?>
      </div>
    <?php elseif ($user['role'] === 'supplier'): ?>
      <div class="table-wrap rv"><table class="table">
        <thead><tr><th><?= t('Request', 'الطلب') ?></th><th><?= t('My price', 'سعري') ?></th><th><?= t('Days', 'الأيام') ?></th><th><?= t('Status', 'الحالة') ?></th><th></th></tr></thead>
        <tbody>
        <?php foreach ($items as $i): ?>
          <tr>
            <td data-label="Request" data-label-ar="الطلب"><a class="link" href="request_details.php?id=<?= $i['request_id'] ?>"><?= e($i['title']) ?></a><br><small class="muted"><?= city($i['city']) ?></small></td>
            <td data-label="My price" data-label-ar="سعري" class="price"><?= sar($i['price']) ?></td>
            <td data-label="Days" data-label-ar="الأيام"><?= $i['delivery_days'] ?></td>
            <td data-label="Status" data-label-ar="الحالة"><?= status_pill($i['status']) ?></td>
            <td><div class="acts">
              <a class="btn sm line" href="request_details.php?id=<?= $i['request_id'] ?>#quotes"><?= $i['status'] === 'pending' && $i['req_status'] === 'open' ? icon('edit') . t('Edit', 'تعديل') : t('View', 'عرض') ?></a>
            </div></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table></div>
    <?php else: ?>
      <div class="table-wrap rv"><table class="table">
        <thead><tr><th><?= t('Request', 'الطلب') ?></th><th><?= t('Budget', 'الميزانية') ?></th><th><?= t('Quotes', 'العروض') ?></th><th><?= t('Best', 'الأفضل') ?></th><th><?= t('Status', 'الحالة') ?></th><th></th></tr></thead>
        <tbody>
        <?php foreach ($items as $i): ?>
          <tr>
            <td data-label="Request" data-label-ar="الطلب"><a class="link" href="request_details.php?id=<?= $i['id'] ?>"><?= e($i['title']) ?></a><br><small class="muted"><?= t($i['name_en'], $i['name_ar']) ?> · <?= city($i['city']) ?></small></td>
            <td data-label="Budget" data-label-ar="الميزانية"><?= sar($i['budget']) ?></td>
            <td data-label="Quotes" data-label-ar="العروض"><?= $i['n'] ?></td>
            <td data-label="Best" data-label-ar="الأفضل" class="price"><?= $i['best'] ? sar($i['best']) : '—' ?></td>
            <td data-label="Status" data-label-ar="الحالة"><?= status_pill($i['status']) ?></td>
            <td><div class="acts">
              <a class="btn sm" href="request_details.php?id=<?= $i['id'] ?>#quotes"><?= t('Compare', 'قارن') ?></a>
              <?php if ($i['status'] === 'open'): ?><a class="btn sm line" href="create_request.php?id=<?= $i['id'] ?>"><?= icon('edit') ?><?= t('Edit', 'تعديل') ?></a><?php endif; ?>
            </div></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table></div>
    <?php endif; ?>
  </div>

  <!-- Tab 2: profile -->
  <div class="tabpanel two" id="p-profile" role="tabpanel" hidden>
    <div class="panel">
      <h2><?= t('Your details', 'بياناتك') ?></h2>
      <form class="form" method="post" action="account.php#profile" data-validate style="margin-top:14px">
        <?= csrf_field() ?><input type="hidden" name="action" value="profile">
        <div class="field<?= bad($errors, 'name') ?>">
          <label for="name"><?= t('Name', 'الاسم') ?></label>
          <input id="name" name="name" required minlength="3" maxlength="80" value="<?= e($old['name']) ?>">
          <span class="msg"><?= err($errors, 'name') ?></span>
        </div>
        <div class="field">
          <label for="email"><?= t('Email (cannot be changed)', 'البريد (لا يمكن تغييره)') ?></label>
          <input id="email" value="<?= e($user['email']) ?>" disabled dir="ltr">
        </div>
        <div class="form-grid">
          <div class="field<?= bad($errors, 'phone') ?>">
            <label for="phone"><?= t('Mobile', 'الجوال') ?></label>
            <input id="phone" name="phone" type="tel" required pattern="05[0-9]{8}" maxlength="10" dir="ltr" value="<?= e($old['phone']) ?>"
                   data-msg="Use a Saudi mobile number like 0551234567." data-msg-ar="استخدم رقم جوال سعودي مثل 0551234567.">
            <span class="msg"><?= err($errors, 'phone') ?></span>
          </div>
          <div class="field<?= bad($errors, 'city') ?>">
            <label for="city"><?= t('City', 'المدينة') ?></label>
            <select id="city" name="city" required>
              <?php foreach (CITIES as $en => $arName): ?>
                <option value="<?= e($en) ?>" <?= $old['city'] === $en ? 'selected' : '' ?> data-ar="<?= e($arName) ?>"><?= e($en) ?></option>
              <?php endforeach; ?>
            </select>
            <span class="msg"><?= err($errors, 'city') ?></span>
          </div>
        </div>
        <button class="btn" type="submit"><?= icon('check') ?><?= t('Save', 'حفظ') ?></button>
      </form>
    </div>
    <?php if ($user['role'] !== 'admin'): ?>
    <div class="panel danger-zone">
      <h3><?= t('Delete account', 'حذف الحساب') ?></h3>
      <?= t('This removes your account and everything you posted or sent. It cannot be undone.', 'يحذف حسابك وكل ما نشرته أو أرسلته، ولا يمكن التراجع.', 'p', ' class="muted"') ?>
      <form method="post" data-confirm="Delete your account and all your data? This cannot be undone." data-confirm-ar="حذف حسابك وكل بياناتك؟ لا يمكن التراجع.">
        <?= csrf_field() ?><input type="hidden" name="action" value="delete_account">
        <button class="btn danger" type="submit"><?= icon('trash') ?><?= t('Delete my account', 'احذف حسابي') ?></button>
      </form>
    </div>
    <?php endif; ?>
  </div>
</section>

<?php if ($errors): ?><script>location.hash = 'profile';</script><?php endif; ?>
<?php require 'includes/footer.php'; ?>
