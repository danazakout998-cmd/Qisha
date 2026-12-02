<?php
/* =====================================================================
   register.php — create an account (Create on the users table)
   Organizers post requests; suppliers pick one service and send quotes.
   Admin accounts cannot be created here (only in the database).
   ===================================================================== */
require 'config.php';
if (current_user()) redirect('account.php');

$cats = rows("SELECT id, name_en, name_ar FROM categories ORDER BY id");
$catIds = array_column($cats, 'id');
$old = ['name' => '', 'email' => '', 'phone' => '', 'city' => '', 'role' => ($_GET['role'] ?? '') === 'supplier' ? 'supplier' : 'organizer', 'category_id' => ''];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($old as $k => $v) $old[$k] = trim($_POST[$k] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm  = $_POST['confirm'] ?? '';

    if (!csrf_ok()) $errors['form'] = ['Your session expired. Please submit again.', 'انتهت الجلسة، أرسل النموذج مرة أخرى.'];
    $len = mb_strlen($old['name']);
    if ($len < 3 || $len > 80)                         $errors['name'] = ['Name must be 3 to 80 characters.', 'يجب أن يكون الاسم من 3 إلى 80 حرفًا.'];
    if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL) || strlen($old['email']) > 120)
                                                       $errors['email'] = ['Enter a valid email.', 'أدخل بريدًا صحيحًا.'];
    elseif (row("SELECT id FROM users WHERE email = ?", 's', $old['email']))
                                                       $errors['email'] = ['This email already has an account. Log in instead.', 'هذا البريد مسجل مسبقًا، سجّل الدخول.'];
    if (!preg_match('/^05\d{8}$/', $old['phone']))     $errors['phone'] = ['Use a Saudi mobile number like 0551234567.', 'استخدم رقم جوال سعودي مثل 0551234567.'];
    if (!isset(CITIES[$old['city']]))                  $errors['city'] = ['Choose a city from the list.', 'اختر مدينة من القائمة.'];
    if (!in_array($old['role'], ['organizer', 'supplier'], true))
                                                       $errors['role'] = ['Choose an account type.', 'اختر نوع الحساب.'];
    if ($old['role'] === 'supplier' && !in_array((int)$old['category_id'], $catIds))
                                                       $errors['category_id'] = ['Suppliers must choose their service.', 'يجب على المورد اختيار خدمته.'];
    if (strlen($password) < 8 || !preg_match('/[A-Za-z]/', $password) || !preg_match('/\d/', $password))
                                                       $errors['password'] = ['At least 8 characters with a letter and a number.', '8 أحرف على الأقل، فيها حرف ورقم.'];
    if ($password !== $confirm)                        $errors['confirm'] = ['The passwords do not match.', 'كلمتا المرور غير متطابقتين.'];

    if (!$errors) {
        $category = $old['role'] === 'supplier' ? (int)$old['category_id'] : null;
        q("INSERT INTO users (name, email, password, role, city, phone, category_id) VALUES (?,?,?,?,?,?,?)",
          'ssssssi', $old['name'], $old['email'], password_hash($password, PASSWORD_DEFAULT), $old['role'], $old['city'], $old['phone'], $category);
        session_regenerate_id(true);
        $_SESSION['user'] = row("SELECT id, name, email, role, city, phone, category_id, created_at FROM users WHERE id = ?", 'i', $db->insert_id);
        flash('Your account is ready. Welcome to Qisha!', 'حسابك جاهز، أهلًا بك في Qisha!');
        redirect($old['role'] === 'supplier' ? 'requests.php' : 'create_request.php');
    }
}

function err($errors, $f) { return isset($errors[$f]) ? t($errors[$f][0], $errors[$f][1]) : ''; }
function bad($errors, $f) { return isset($errors[$f]) ? ' bad' : ''; }

$title = 'Create an account';
$active = 'login';
require 'includes/header.php';
?>

<section class="auth">
  <div class="auth-photo">
    <img src="assets/img/sa-alula.jpg" alt="An old town alley in AlUla">
    <?= t('Organizers post once. Suppliers get real work.', 'المنظم ينشر مرة، والمورد يحصل على عمل حقيقي.', 'blockquote') ?>
  </div>
  <div class="auth-form">
    <div class="box rv">
      <h1 class="split-me" data-ar="أنشئ حسابك">Create your account</h1>
      <p class="muted"><?= t('Already have one?', 'لديك حساب؟') ?> <a href="login.php" style="color:var(--green);font-weight:600"><?= t('Log in', 'سجّل الدخول') ?></a></p>

      <?php if ($errors): ?><div class="errors" style="margin-bottom:16px"><?= isset($errors['form']) ? t($errors['form'][0], $errors['form'][1]) : t('Please fix the highlighted fields.', 'صحّح الحقول المحددة.') ?></div><?php endif; ?>

      <form class="form" method="post" action="register.php" data-validate>
        <?= csrf_field() ?>
        <div>
          <div class="roles">
            <div class="role"><input type="radio" id="r-org" name="role" value="organizer" required <?= $old['role'] === 'organizer' ? 'checked' : '' ?>>
              <label for="r-org"><?= t('I organize events', 'أنا منظم فعاليات', 'b') ?><?= t('Post requests, compare quotes', 'انشر الطلبات وقارن العروض', 'small') ?></label></div>
            <div class="role"><input type="radio" id="r-sup" name="role" value="supplier" <?= $old['role'] === 'supplier' ? 'checked' : '' ?>>
              <label for="r-sup"><?= t('I am a supplier', 'أنا مورد', 'b') ?><?= t('Send quotes, win jobs', 'أرسل العروض واربح الأعمال', 'small') ?></label></div>
          </div>
          <span class="msg" style="color:var(--red);font-weight:600;font-size:.86rem"><?= err($errors, 'role') ?></span>
        </div>
        <div class="field<?= bad($errors, 'category_id') ?>" data-show-when="role=supplier">
          <label for="category_id"><?= t('Your service', 'خدمتك') ?></label>
          <select id="category_id" name="category_id">
            <option value="" data-ar="اختر الخدمة">Choose a service</option>
            <?php foreach ($cats as $c): ?>
              <option value="<?= $c['id'] ?>" <?= (int)$old['category_id'] === (int)$c['id'] ? 'selected' : '' ?> data-ar="<?= e($c['name_ar']) ?>"><?= e($c['name_en']) ?></option>
            <?php endforeach; ?>
          </select>
          <span class="msg"><?= err($errors, 'category_id') ?></span>
        </div>
        <div class="field<?= bad($errors, 'name') ?>">
          <label for="name"><?= t('Full name or business name', 'الاسم أو اسم النشاط') ?></label>
          <input id="name" name="name" required minlength="3" maxlength="80" autocomplete="name" value="<?= e($old['name']) ?>">
          <span class="msg"><?= err($errors, 'name') ?></span>
        </div>
        <div class="form-grid">
          <div class="field<?= bad($errors, 'email') ?>">
            <label for="email"><?= t('Email', 'البريد الإلكتروني') ?></label>
            <input id="email" name="email" type="email" required maxlength="120" autocomplete="email" dir="ltr" value="<?= e($old['email']) ?>">
            <span class="msg"><?= err($errors, 'email') ?></span>
          </div>
          <div class="field<?= bad($errors, 'phone') ?>">
            <label for="phone"><?= t('Mobile', 'الجوال') ?></label>
            <input id="phone" name="phone" type="tel" required pattern="05[0-9]{8}" inputmode="numeric" maxlength="10" dir="ltr" placeholder="05XXXXXXXX" value="<?= e($old['phone']) ?>"
                   data-msg="Use a Saudi mobile number like 0551234567." data-msg-ar="استخدم رقم جوال سعودي مثل 0551234567.">
            <span class="msg"><?= err($errors, 'phone') ?></span>
          </div>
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
        <div class="form-grid">
          <div class="field<?= bad($errors, 'password') ?>">
            <label for="password"><?= t('Password', 'كلمة المرور') ?></label>
            <div class="pw"><input id="password" name="password" type="password" required minlength="8" pattern="(?=.*[A-Za-z])(?=.*\d).{8,}" autocomplete="new-password" dir="ltr"
                   data-msg="At least 8 characters with a letter and a number." data-msg-ar="8 أحرف على الأقل، فيها حرف ورقم."><button type="button"><?= t('Show', 'إظهار') ?></button></div>
            <span class="msg"><?= err($errors, 'password') ?></span>
          </div>
          <div class="field<?= bad($errors, 'confirm') ?>">
            <label for="confirm"><?= t('Repeat password', 'أعد كلمة المرور') ?></label>
            <input id="confirm" name="confirm" type="password" required data-match="#password" autocomplete="new-password" dir="ltr">
            <span class="msg"><?= err($errors, 'confirm') ?></span>
          </div>
        </div>
        <button class="btn" type="submit"><?= icon('user') ?><?= t('Create account', 'إنشاء الحساب') ?></button>
      </form>
    </div>
  </div>
</section>

<?php require 'includes/footer.php'; ?>
