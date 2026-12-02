<?php
/* =====================================================================
   admin.php — Admin panel (admins only)
   - Requests: see all, delete any request
   - Users:    see all, delete any user (not yourself)
   - Services: add (Create), rename (Update) and delete (Delete) categories
   ===================================================================== */
require 'config.php';
$user = require_login(['admin']);
$errors = [];
$newCat = ['name_en' => '', 'name_ar' => '', 'image' => 'sa-coffee.jpg'];
$images = ['sa-coffee.jpg', 'sa-datesgift.jpg', 'printing-color.jpg', 'photography.jpg', 'booth.jpg', 'sound.jpg', 'gifts.jpg', 'catering.jpg', 'audience.jpg'];

// Checks a category name pair; returns errors keyed by field
function check_cat($en, $ar) {
    $e = [];
    if (mb_strlen($en) < 3 || mb_strlen($en) > 60) $e['name_en'] = ['English name must be 3 to 60 characters.', 'الاسم الإنجليزي من 3 إلى 60 حرفًا.'];
    if (mb_strlen($ar) < 2 || mb_strlen($ar) > 60) $e['name_ar'] = ['Arabic name must be 2 to 60 characters.', 'الاسم العربي من 2 إلى 60 حرفًا.'];
    return $e;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_ok()) {
        flash('Your session expired. Please try again.', 'انتهت الجلسة، حاول مرة أخرى.', 'error');
        redirect('admin.php');
    }
    $action = $_POST['action'] ?? '';
    $id = (int)($_POST['id'] ?? 0);

    if ($action === 'delete_request') {
        q("DELETE FROM requests WHERE id = ?", 'i', $id);
        flash('Request deleted.', 'تم حذف الطلب.');
        redirect('admin.php#requests');
    }
    if ($action === 'delete_user') {
        if ($id === (int)$user['id']) {
            flash('You cannot delete your own admin account.', 'لا يمكنك حذف حساب المشرف الخاص بك.', 'error');
        } else {
            q("DELETE FROM users WHERE id = ?", 'i', $id);
            flash('User deleted, with their requests and quotes.', 'تم حذف المستخدم مع طلباته وعروضه.');
        }
        redirect('admin.php#users');
    }
    if ($action === 'add_category' || $action === 'edit_category') {
        $en = trim($_POST['name_en'] ?? '');
        $ar = trim($_POST['name_ar'] ?? '');
        $img = $_POST['image'] ?? '';
        $errors = check_cat($en, $ar);
        if (!in_array($img, $images, true)) $errors['image'] = ['Choose a photo from the list.', 'اختر صورة من القائمة.'];
        if (!$errors) {
            if ($action === 'add_category') {
                q("INSERT INTO categories (name_en, name_ar, image) VALUES (?,?,?)", 'sss', $en, $ar, $img);
                flash('Service added.', 'تمت إضافة الخدمة.');
            } else {
                q("UPDATE categories SET name_en = ?, name_ar = ?, image = ? WHERE id = ?", 'sssi', $en, $ar, $img, $id);
                flash('Service updated.', 'تم تحديث الخدمة.');
            }
            redirect('admin.php#services');
        }
        flash('Please check the service name: ' . implode(' ', array_column($errors, 0)), 'تحقق من اسم الخدمة: ' . implode(' ', array_column($errors, 1)), 'error');
        if ($action === 'add_category') { $newCat = ['name_en' => $en, 'name_ar' => $ar, 'image' => $img]; }
        else redirect('admin.php#services');
    }
    if ($action === 'delete_category') {
        $used = row("SELECT COUNT(*) AS n FROM requests WHERE category_id = ?", 'i', $id)['n'];
        if ($used > 0) {
            flash("This service has $used requests. Delete or move them first.", "هذه الخدمة لديها $used طلبات، احذفها أولًا.", 'error');
        } else {
            q("DELETE FROM categories WHERE id = ?", 'i', $id);
            flash('Service deleted.', 'تم حذف الخدمة.');
        }
        redirect('admin.php#services');
    }
}

$stats = row("SELECT (SELECT COUNT(*) FROM users) AS users, (SELECT COUNT(*) FROM requests) AS requests,
                     (SELECT COUNT(*) FROM quotes) AS quotes, (SELECT COUNT(*) FROM categories) AS cats");
$requests = rows("SELECT r.id, r.title, r.city, r.status, r.budget, u.name AS owner,
                         (SELECT COUNT(*) FROM quotes q WHERE q.request_id = r.id) AS n
                  FROM requests r JOIN users u ON u.id = r.user_id ORDER BY r.id DESC");
$users = rows("SELECT u.id, u.name, u.email, u.role, u.city, c.name_en, c.name_ar FROM users u
               LEFT JOIN categories c ON c.id = u.category_id ORDER BY FIELD(u.role,'admin','organizer','supplier'), u.name");
$cats = rows("SELECT c.*, (SELECT COUNT(*) FROM requests r WHERE r.category_id = c.id) AS used FROM categories c ORDER BY c.id");
$roleNames = ['organizer' => ['Organizer', 'منظم'], 'supplier' => ['Supplier', 'مورد'], 'admin' => ['Admin', 'مشرف']];

$title = 'Admin';
$active = 'admin';
require 'includes/header.php';
?>

<section class="page-hero">
  <div class="wrap">
    <nav class="crumbs" aria-label="Breadcrumb"><a href="index.php"><?= t('Home', 'الرئيسية') ?></a> / <?= t('Admin', 'الإدارة') ?></nav>
    <h1 class="split-me" data-ar="لوحة الإدارة">Admin panel</h1>
    <?= t('Only admins can see this page. Deleting here is permanent.', 'هذه الصفحة للمشرفين فقط، والحذف هنا نهائي.', 'p', ' class="rv"') ?>
  </div>
</section>
<div class="cren down" aria-hidden="true"></div>

<section class="page wrap">
  <div class="dash" data-reveal=".stat">
    <div class="stat"><b data-count="<?= $stats['users'] ?>"><?= $stats['users'] ?></b><?= t('users', 'مستخدم') ?></div>
    <div class="stat"><b data-count="<?= $stats['requests'] ?>"><?= $stats['requests'] ?></b><?= t('requests', 'طلب') ?></div>
    <div class="stat"><b data-count="<?= $stats['quotes'] ?>"><?= $stats['quotes'] ?></b><?= t('quotes', 'عرض') ?></div>
    <div class="stat"><b data-count="<?= $stats['cats'] ?>"><?= $stats['cats'] ?></b><?= t('services', 'خدمة') ?></div>
  </div>

  <div class="tabs" role="tablist">
    <button class="tab" role="tab" id="tab-requests" aria-controls="p-requests" aria-selected="true"><?= t('Requests', 'الطلبات') ?></button>
    <button class="tab" role="tab" id="tab-users" aria-controls="p-users" aria-selected="false"><?= t('Users', 'المستخدمون') ?></button>
    <button class="tab" role="tab" id="tab-services" aria-controls="p-services" aria-selected="false"><?= t('Services', 'الخدمات') ?></button>
  </div>

  <!-- Requests -->
  <div class="tabpanel" id="p-requests" role="tabpanel">
    <div class="table-wrap"><table class="table">
      <thead><tr><th>#</th><th><?= t('Request', 'الطلب') ?></th><th><?= t('Posted by', 'الناشر') ?></th><th><?= t('Quotes', 'العروض') ?></th><th><?= t('Status', 'الحالة') ?></th><th></th></tr></thead>
      <tbody>
      <?php foreach ($requests as $r): ?>
        <tr>
          <td data-label="#" data-label-ar="#"><?= $r['id'] ?></td>
          <td data-label="Request" data-label-ar="الطلب"><a class="link" href="request_details.php?id=<?= $r['id'] ?>"><?= e($r['title']) ?></a><br><small class="muted"><?= city($r['city']) ?> · <?= sar($r['budget']) ?></small></td>
          <td data-label="Posted by" data-label-ar="الناشر"><?= e($r['owner']) ?></td>
          <td data-label="Quotes" data-label-ar="العروض"><?= $r['n'] ?></td>
          <td data-label="Status" data-label-ar="الحالة"><?= status_pill($r['status']) ?></td>
          <td><div class="acts">
            <form method="post" data-confirm="Delete this request and its quotes?" data-confirm-ar="حذف هذا الطلب وعروضه؟">
              <?= csrf_field() ?><input type="hidden" name="action" value="delete_request"><input type="hidden" name="id" value="<?= $r['id'] ?>">
              <button class="btn sm danger" type="submit"><?= icon('trash') ?><?= t('Delete', 'حذف') ?></button>
            </form>
          </div></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table></div>
  </div>

  <!-- Users -->
  <div class="tabpanel" id="p-users" role="tabpanel" hidden>
    <div class="table-wrap"><table class="table">
      <thead><tr><th><?= t('Name', 'الاسم') ?></th><th><?= t('Email', 'البريد') ?></th><th><?= t('Role', 'الدور') ?></th><th><?= t('City', 'المدينة') ?></th><th></th></tr></thead>
      <tbody>
      <?php foreach ($users as $u): ?>
        <tr>
          <td data-label="Name" data-label-ar="الاسم"><b><?= e($u['name']) ?></b><?php if ($u['name_en']): ?><br><small class="muted"><?= t($u['name_en'], $u['name_ar']) ?></small><?php endif; ?></td>
          <td data-label="Email" data-label-ar="البريد" dir="ltr"><?= e($u['email']) ?></td>
          <td data-label="Role" data-label-ar="الدور"><?= t($roleNames[$u['role']][0], $roleNames[$u['role']][1], 'span', ' class="tag"') ?></td>
          <td data-label="City" data-label-ar="المدينة"><?= city($u['city']) ?></td>
          <td><div class="acts">
            <?php if ($u['id'] != $user['id']): ?>
            <form method="post" data-confirm="Delete this user with all their requests and quotes?" data-confirm-ar="حذف هذا المستخدم مع كل طلباته وعروضه؟">
              <?= csrf_field() ?><input type="hidden" name="action" value="delete_user"><input type="hidden" name="id" value="<?= $u['id'] ?>">
              <button class="btn sm ghost" type="submit"><?= icon('trash') ?><?= t('Delete', 'حذف') ?></button>
            </form>
            <?php else: ?><span class="muted"><?= t('You', 'أنت') ?></span><?php endif; ?>
          </div></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table></div>
  </div>

  <!-- Services (categories): full CRUD -->
  <div class="tabpanel two" id="p-services" role="tabpanel" hidden>
    <div class="table-wrap"><table class="table">
      <thead><tr><th><?= t('Service', 'الخدمة') ?></th><th><?= t('Requests', 'الطلبات') ?></th><th></th></tr></thead>
      <tbody>
      <?php foreach ($cats as $c): ?>
        <tr>
          <td data-label="Service" data-label-ar="الخدمة">
            <form class="form-grid" method="post" data-validate style="gap:8px">
              <?= csrf_field() ?><input type="hidden" name="action" value="edit_category"><input type="hidden" name="id" value="<?= $c['id'] ?>">
              <div class="field"><label class="sr" for="en<?= $c['id'] ?>">English name</label><input id="en<?= $c['id'] ?>" name="name_en" required minlength="3" maxlength="60" value="<?= e($c['name_en']) ?>"><span class="msg"></span></div>
              <div class="field"><label class="sr" for="ar<?= $c['id'] ?>">Arabic name</label><input id="ar<?= $c['id'] ?>" name="name_ar" required minlength="2" maxlength="60" dir="rtl" value="<?= e($c['name_ar']) ?>"><span class="msg"></span></div>
              <div class="field"><label class="sr" for="im<?= $c['id'] ?>">Photo</label>
                <select id="im<?= $c['id'] ?>" name="image"><?php foreach ($images as $im): ?><option <?= $im === $c['image'] ? 'selected' : '' ?>><?= $im ?></option><?php endforeach; ?></select></div>
              <button class="btn sm line" type="submit"><?= icon('edit') ?><?= t('Save', 'حفظ') ?></button>
            </form>
          </td>
          <td data-label="Requests" data-label-ar="الطلبات"><?= $c['used'] ?></td>
          <td><div class="acts">
            <form method="post" data-confirm="Delete this service?" data-confirm-ar="حذف هذه الخدمة؟">
              <?= csrf_field() ?><input type="hidden" name="action" value="delete_category"><input type="hidden" name="id" value="<?= $c['id'] ?>">
              <button class="btn sm ghost" type="submit" <?= $c['used'] ? 'disabled title="In use"' : '' ?>><?= icon('trash') ?><?= t('Delete', 'حذف') ?></button>
            </form>
          </div></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table></div>

    <div class="panel">
      <h2><?= t('Add a service', 'أضف خدمة') ?></h2>
      <form class="form" method="post" action="admin.php#services" data-validate style="margin-top:14px">
        <?= csrf_field() ?><input type="hidden" name="action" value="add_category">
        <div class="field<?= isset($errors['name_en']) ? ' bad' : '' ?>">
          <label for="name_en"><?= t('English name', 'الاسم بالإنجليزية') ?></label>
          <input id="name_en" name="name_en" required minlength="3" maxlength="60" value="<?= e($newCat['name_en']) ?>" placeholder="e.g. Flowers & decor">
          <span class="msg"><?= isset($errors['name_en']) ? t($errors['name_en'][0], $errors['name_en'][1]) : '' ?></span>
        </div>
        <div class="field<?= isset($errors['name_ar']) ? ' bad' : '' ?>">
          <label for="name_ar"><?= t('Arabic name', 'الاسم بالعربية') ?></label>
          <input id="name_ar" name="name_ar" required minlength="2" maxlength="60" dir="rtl" value="<?= e($newCat['name_ar']) ?>" placeholder="مثال: الورود والديكور">
          <span class="msg"><?= isset($errors['name_ar']) ? t($errors['name_ar'][0], $errors['name_ar'][1]) : '' ?></span>
        </div>
        <div class="field">
          <label for="image"><?= t('Photo', 'الصورة') ?></label>
          <select id="image" name="image"><?php foreach ($images as $im): ?><option <?= $im === $newCat['image'] ? 'selected' : '' ?>><?= $im ?></option><?php endforeach; ?></select>
        </div>
        <button class="btn" type="submit"><?= icon('plus') ?><?= t('Add service', 'إضافة الخدمة') ?></button>
      </form>
    </div>
  </div>
</section>

<?php if ($errors): ?><script>location.hash = 'services';</script><?php endif; ?>
<?php require 'includes/footer.php'; ?>
