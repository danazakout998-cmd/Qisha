<?php
/* =====================================================================
   create_request.php — post a new request (Create) or edit one (Update)
   ?id=5 switches to edit mode. Only organizers and admins can post;
   only the owner or an admin can edit, and only while it is open.
   The form is checked by JavaScript first and again here in PHP.
   ===================================================================== */
require 'config.php';
$user = require_login(['organizer', 'admin']);

$cats = rows("SELECT id, name_en, name_ar FROM categories ORDER BY id");
$catIds = array_column($cats, 'id');
$editId = (int)($_GET['id'] ?? 0);
$editing = null;

if ($editId) {
    $editing = row("SELECT * FROM requests WHERE id = ?", 'i', $editId);
    $allowed = $editing && ($editing['user_id'] == $user['id'] || $user['role'] === 'admin') && $editing['status'] === 'open';
    if (!$allowed) {
        flash('You can only edit your own open requests.', 'يمكنك تعديل طلباتك المفتوحة فقط.', 'error');
        redirect('requests.php');
    }
}

$tomorrow = date('Y-m-d', strtotime('+1 day'));
$old = $editing ?: ['title' => '', 'category_id' => (int)($_GET['category'] ?? 0), 'city' => $user['city'],
                    'quantity' => '', 'budget' => '', 'deadline' => '', 'description' => ''];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_ok()) {
        $errors['form'] = ['Your session expired. Please submit again.', 'انتهت الجلسة، أرسل النموذج مرة أخرى.'];
    }
    // ---- Read every field ----
    foreach (['title', 'category_id', 'city', 'quantity', 'budget', 'deadline', 'description'] as $f) {
        $old[$f] = trim($_POST[$f] ?? '');
    }
    // ---- Server-side validation (same rules as the JavaScript) ----
    $len = mb_strlen($old['title']);
    if ($len < 5 || $len > 120)                       $errors['title'] = ['Title must be 5 to 120 characters.', 'يجب أن يكون العنوان من 5 إلى 120 حرفًا.'];
    if (!in_array((int)$old['category_id'], $catIds)) $errors['category_id'] = ['Choose a service.', 'اختر الخدمة.'];
    if (!isset(CITIES[$old['city']]))                 $errors['city'] = ['Choose a city from the list.', 'اختر مدينة من القائمة.'];
    if (!ctype_digit($old['quantity']) || $old['quantity'] < 1 || $old['quantity'] > 100000)
                                                      $errors['quantity'] = ['Quantity must be a whole number from 1 to 100,000.', 'يجب أن تكون الكمية رقمًا صحيحًا من 1 إلى 100,000.'];
    if (!is_numeric($old['budget']) || $old['budget'] < 50 || $old['budget'] > 1000000)
                                                      $errors['budget'] = ['Budget must be between 50 and 1,000,000 SAR.', 'يجب أن تكون الميزانية بين 50 و1,000,000 ر.س.'];
    $d = DateTime::createFromFormat('Y-m-d', $old['deadline']);
    if (!$d || $d->format('Y-m-d') !== $old['deadline'] || $old['deadline'] < $tomorrow)
                                                      $errors['deadline'] = ['Pick a date from tomorrow on.', 'اختر تاريخًا يبدأ من الغد.'];
    $len = mb_strlen($old['description']);
    if ($len < 20 || $len > 1000)                     $errors['description'] = ['Describe the job in 20 to 1000 characters.', 'صف المطلوب في 20 إلى 1000 حرف.'];

    // ---- Save ----
    if (!$errors) {
        if ($editing) {
            q("UPDATE requests SET title=?, category_id=?, city=?, quantity=?, budget=?, deadline=?, description=? WHERE id=?",
              'sisidssi', $old['title'], $old['category_id'], $old['city'], $old['quantity'], $old['budget'], $old['deadline'], $old['description'], $editId);
            flash('Your request was updated.', 'تم تحديث طلبك.');
            redirect("request_details.php?id=$editId");
        } else {
            q("INSERT INTO requests (user_id, category_id, title, description, city, quantity, budget, deadline) VALUES (?,?,?,?,?,?,?,?)",
              'iisssids', $user['id'], $old['category_id'], $old['title'], $old['description'], $old['city'], $old['quantity'], $old['budget'], $old['deadline']);
            flash('Your request is live. Suppliers can send quotes now.', 'تم نشر طلبك، ويمكن للموردين إرسال العروض الآن.');
            redirect('request_details.php?id=' . $db->insert_id);
        }
    }
}

// Error text under a field
function err($errors, $f) { return isset($errors[$f]) ? t($errors[$f][0], $errors[$f][1]) : ''; }
function bad($errors, $f) { return isset($errors[$f]) ? ' bad' : ''; }

$title = $editing ? 'Edit request' : 'Post a request';
$active = 'post';
require 'includes/header.php';
?>

<section class="page-hero">
  <div class="wrap">
    <nav class="crumbs" aria-label="Breadcrumb"><a href="index.php"><?= t('Home', 'الرئيسية') ?></a> / <a href="requests.php"><?= t('Requests', 'الطلبات') ?></a> / <?= $editing ? t('Edit', 'تعديل') : t('New', 'جديد') ?></nav>
    <?php if ($editing): ?>
      <h1 class="split-me" data-ar="عدّل طلبك">Edit your request</h1>
      <?= t('Suppliers who already sent a quote will see the new details.', 'الموردون الذين أرسلوا عروضًا سيرون التفاصيل الجديدة.', 'p', ' class="rv"') ?>
    <?php else: ?>
      <h1 class="split-me" data-ar="ماذا تحتاج لفعاليتك؟">What does your event need?</h1>
      <?= t('One request reaches every approved supplier for that service. You usually get the first quote within a day.',
            'طلب واحد يصل لكل الموردين المعتمدين في هذه الخدمة، وعادةً يصلك أول عرض خلال يوم.', 'p', ' class="rv"') ?>
    <?php endif; ?>
  </div>
</section>
<div class="cren down" aria-hidden="true"></div>

<section class="page wrap two">
  <div class="panel rv">
    <?php if ($errors): ?>
      <div class="errors" style="margin-bottom:18px"><?= t('Please fix the highlighted fields.', 'صحّح الحقول المحددة.') ?>
        <?php if (isset($errors['form'])) echo t($errors['form'][0], $errors['form'][1], 'p', ' style="margin:6px 0 0"'); ?></div>
    <?php endif; ?>

    <form class="form" method="post" action="create_request.php<?= $editing ? '?id=' . $editId : '' ?>" data-validate>
      <?= csrf_field() ?>
      <div class="form-grid">
        <div class="field full<?= bad($errors, 'title') ?>">
          <label for="title"><?= t('Title', 'العنوان') ?></label>
          <input id="title" name="title" required minlength="5" maxlength="120" value="<?= e($old['title']) ?>" placeholder="e.g. Coffee & dates for 150 guests" data-ar-ph="مثال: قهوة وتمر لـ150 ضيفًا">
          <span class="msg"><?= err($errors, 'title') ?></span>
        </div>
        <div class="field<?= bad($errors, 'category_id') ?>">
          <label for="category_id"><?= t('Service', 'الخدمة') ?></label>
          <select id="category_id" name="category_id" required>
            <option value="" data-ar="اختر الخدمة">Choose a service</option>
            <?php foreach ($cats as $c): ?>
              <option value="<?= $c['id'] ?>" <?= (int)$old['category_id'] === (int)$c['id'] ? 'selected' : '' ?> data-ar="<?= e($c['name_ar']) ?>"><?= e($c['name_en']) ?></option>
            <?php endforeach; ?>
          </select>
          <span class="msg"><?= err($errors, 'category_id') ?></span>
        </div>
        <div class="field<?= bad($errors, 'city') ?>">
          <label for="city"><?= t('City', 'المدينة') ?></label>
          <select id="city" name="city" required>
            <option value="" data-ar="اختر المدينة">Choose a city</option>
            <?php foreach (CITIES as $en => $arName): ?>
              <option value="<?= e($en) ?>" <?= $old['city'] === $en ? 'selected' : '' ?> data-ar="<?= e($arName) ?>"><?= e($en) ?></option>
            <?php endforeach; ?>
          </select>
          <span class="msg"><?= err($errors, 'city') ?></span>
        </div>
        <div class="field<?= bad($errors, 'quantity') ?>">
          <label for="quantity"><?= t('Quantity', 'الكمية') ?></label>
          <input id="quantity" name="quantity" type="number" required min="1" max="100000" step="1" value="<?= e($old['quantity']) ?>">
          <span class="hint"><?= t('Guests, pieces or hours', 'عدد الضيوف أو القطع أو الساعات') ?></span>
          <span class="msg"><?= err($errors, 'quantity') ?></span>
        </div>
        <div class="field<?= bad($errors, 'budget') ?>">
          <label for="budget"><?= t('Budget (SAR)', 'الميزانية (ر.س)') ?></label>
          <input id="budget" name="budget" type="number" required min="50" max="1000000" step="1" value="<?= e($old['budget'] === '' ? '' : (float)$old['budget']) ?>">
          <span class="hint"><?= t('The most you want to pay', 'أعلى مبلغ تريد دفعه') ?></span>
          <span class="msg"><?= err($errors, 'budget') ?></span>
        </div>
        <div class="field full<?= bad($errors, 'deadline') ?>">
          <label for="deadline"><?= t('Needed by', 'مطلوب قبل') ?></label>
          <input id="deadline" name="deadline" type="date" required min="<?= $tomorrow ?>" data-future value="<?= e($old['deadline']) ?>">
          <span class="msg"><?= err($errors, 'deadline') ?></span>
        </div>
        <div class="field full<?= bad($errors, 'description') ?>">
          <label for="description"><?= t('Describe the job', 'صف المطلوب') ?></label>
          <textarea id="description" name="description" required minlength="20" maxlength="1000" placeholder="Sizes, times, what is already ready, anything suppliers should know" data-ar-ph="المقاسات، الأوقات، ما هو جاهز، وأي شيء يجب أن يعرفه الموردون"><?= e($old['description']) ?></textarea>
          <span class="counter"></span>
          <span class="msg"><?= err($errors, 'description') ?></span>
        </div>
      </div>
      <div class="form-actions">
        <button class="btn" type="submit"><?= icon('check') ?><?= $editing ? t('Save changes', 'حفظ التعديلات') : t('Post request', 'نشر الطلب') ?></button>
        <a class="btn ghost" href="<?= $editing ? 'request_details.php?id=' . $editId : 'requests.php' ?>"><?= t('Cancel', 'إلغاء') ?></a>
      </div>
    </form>
  </div>

  <aside class="side">
    <img src="assets/img/sa-datesmarket.jpg" alt="A dates market" style="border-radius:var(--radius);height:220px;width:100%;object-fit:cover" class="rv" loading="lazy">
    <div class="panel rv">
      <?= t('Tips for better quotes', 'نصائح لعروض أفضل', 'h3') ?>
      <ul class="checks">
        <li><?= icon('check') ?><?= t('Give exact numbers: guests, sizes, hours.', 'اذكر أرقامًا دقيقة: الضيوف والمقاسات والساعات.') ?></li>
        <li><?= icon('check') ?><?= t('Say what you already have, so nobody charges you twice.', 'اذكر ما لديك مسبقًا حتى لا تدفع مرتين.') ?></li>
        <li><?= icon('check') ?><?= t('A realistic budget gets more replies.', 'الميزانية الواقعية تجلب عروضًا أكثر.') ?></li>
        <li><?= icon('check') ?><?= t('Leave at least 3 days before the deadline.', 'اترك 3 أيام على الأقل قبل الموعد.') ?></li>
      </ul>
    </div>
  </aside>
</section>

<?php require 'includes/footer.php'; ?>
