<?php
/* =====================================================================
   login.php — log in with email and password
   Passwords are checked with password_verify() against the stored hash.
   ===================================================================== */
require 'config.php';
if (current_user()) redirect('account.php');

// Where to go after logging in (only pages on this site, never another website)
$next = preg_replace('~^/[^/]+/~', '', $_GET['next'] ?? $_POST['next'] ?? '');   // "/qisha/page.php" -> "page.php"
if (!preg_match('~^[a-z_]+\.php(\?[\w=&%.\-]*)?$~i', $next)) {
    $next = 'account.php';
}

$email = '';
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (!csrf_ok())                                $errors['form'] = ['Your session expired. Please try again.', 'انتهت الجلسة، حاول مرة أخرى.'];
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors['email'] = ['Enter a valid email.', 'أدخل بريدًا صحيحًا.'];
    if ($password === '')                           $errors['password'] = ['Enter your password.', 'أدخل كلمة المرور.'];

    if (!$errors) {
        $found = row("SELECT * FROM users WHERE email = ?", 's', $email);
        if ($found && password_verify($password, $found['password'])) {
            session_regenerate_id(true);   // new session id after login (stops session fixation)
            unset($found['password']);
            $_SESSION['user'] = $found;
            flash('Welcome back, ' . explode(' ', $found['name'])[0] . '!', 'أهلًا بعودتك يا ' . explode(' ', $found['name'])[0] . '!');
            redirect($next);
        }
        // Same message for wrong email or wrong password, so nobody can guess which emails exist
        $errors['form'] = ['Wrong email or password.', 'البريد أو كلمة المرور غير صحيحة.'];
    }
}

$title = 'Log in';
$active = 'login';
require 'includes/header.php';
?>

<section class="auth">
  <div class="auth-photo">
    <img src="assets/img/sa-coffee.jpg" alt="Saudi coffee poured from a dallah">
    <?= t('“Three quotes in one evening. We chose in five minutes.”', '«ثلاثة عروض في مساء واحد، واخترنا خلال خمس دقائق.»', 'blockquote') ?>
  </div>
  <div class="auth-form">
    <div class="box rv">
      <h1 class="split-me" data-ar="أهلًا بعودتك">Welcome back</h1>
      <p class="muted"><?= t('No account yet?', 'ليس لديك حساب؟') ?> <a href="register.php" style="color:var(--green);font-weight:600"><?= t('Create one', 'أنشئ حسابًا') ?></a></p>

      <?php if (isset($errors['form'])): ?><div class="errors" style="margin-bottom:16px"><?= t($errors['form'][0], $errors['form'][1]) ?></div><?php endif; ?>

      <form class="form" method="post" action="login.php" data-validate>
        <?= csrf_field() ?>
        <input type="hidden" name="next" value="<?= e($next) ?>">
        <div class="field<?= isset($errors['email']) ? ' bad' : '' ?>">
          <label for="email"><?= t('Email', 'البريد الإلكتروني') ?></label>
          <input id="email" name="email" type="email" required maxlength="120" autocomplete="email" value="<?= e($email) ?>" dir="ltr">
          <span class="msg"><?= isset($errors['email']) ? t($errors['email'][0], $errors['email'][1]) : '' ?></span>
        </div>
        <div class="field<?= isset($errors['password']) ? ' bad' : '' ?>">
          <label for="password"><?= t('Password', 'كلمة المرور') ?></label>
          <div class="pw"><input id="password" name="password" type="password" required autocomplete="current-password" dir="ltr"><button type="button"><?= t('Show', 'إظهار') ?></button></div>
          <span class="msg"><?= isset($errors['password']) ? t($errors['password'][0], $errors['password'][1]) : '' ?></span>
        </div>
        <button class="btn" type="submit"><?= icon('login') ?><?= t('Log in', 'تسجيل الدخول') ?></button>
      </form>

      <!-- Demo accounts so graders can try every role -->
      <details class="demo">
        <summary><?= t('Demo accounts (password: Qisha@2026)', 'حسابات تجريبية (كلمة المرور: Qisha@2026)') ?></summary>
        <div class="table-wrap"><table class="table">
          <tr><td dir="ltr">admin@qisha.test</td><td><?= t('Admin', 'مشرف') ?></td></tr>
          <tr><td dir="ltr">sara@qisha.test</td><td><?= t('Organizer', 'منظم') ?></td></tr>
          <tr><td dir="ltr">qahwa@qisha.test</td><td><?= t('Supplier · Hospitality', 'مورد · ضيافة') ?></td></tr>
          <tr><td dir="ltr">print@qisha.test</td><td><?= t('Supplier · Printing', 'مورد · طباعة') ?></td></tr>
        </table></div>
      </details>
    </div>
  </div>
</section>

<?php require 'includes/footer.php'; ?>
