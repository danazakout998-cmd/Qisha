<?php
/* =====================================================================
   request_details.php — one request and its quotes
   Who can do what on this page:
     visitor    -> read the request and the quotes
     supplier   -> send a quote (Create), change it (Update), withdraw it (Delete)
                   only for requests in the supplier's own service category
     owner      -> approve one quote, cancel the request, edit it
     admin      -> everything the owner can do + delete the request for good
   Every action is a POST with a CSRF token, checked again here on the server.
   ===================================================================== */
require 'config.php';
$user = current_user();
$id = (int)($_GET['id'] ?? 0);

$req = row("SELECT r.*, c.name_en, c.name_ar, c.image, u.name AS owner_name, u.city AS owner_city
            FROM requests r
            JOIN categories c ON c.id = r.category_id
            JOIN users u ON u.id = r.user_id
            WHERE r.id = ?", 'i', $id);

$isOwner    = $req && $user && $user['id'] == $req['user_id'];
$isAdmin    = $user && $user['role'] === 'admin';
$canManage  = $isOwner || $isAdmin;
$isSupplier = $user && $user['role'] === 'supplier';
$myQuote    = ($req && $isSupplier) ? row("SELECT * FROM quotes WHERE request_id = ? AND supplier_id = ?", 'ii', $id, $user['id']) : null;
$rightService = $req && $isSupplier && (int)$user['category_id'] === (int)$req['category_id'];

$errors = [];          // field => [English, Arabic]
$old = ['price' => '', 'delivery_days' => '', 'message' => ''];

// ---- Check the three quote fields (same rules as the JavaScript) ----
function validate_quote(&$old) {
    $err = [];
    $old['price'] = trim($_POST['price'] ?? '');
    $old['delivery_days'] = trim($_POST['delivery_days'] ?? '');
    $old['message'] = trim($_POST['message'] ?? '');
    if ($old['price'] === '' || !is_numeric($old['price']) || $old['price'] < 1 || $old['price'] > 1000000) {
        $err['price'] = ['Enter a price between 1 and 1,000,000 SAR.', 'أدخل سعرًا بين 1 و1,000,000 ر.س.'];
    }
    if (!ctype_digit($old['delivery_days']) || $old['delivery_days'] < 1 || $old['delivery_days'] > 90) {
        $err['delivery_days'] = ['Delivery must be 1 to 90 days.', 'يجب أن تكون مدة التنفيذ من 1 إلى 90 يومًا.'];
    }
    $len = mb_strlen($old['message']);
    if ($len < 10 || $len > 500) {
        $err['message'] = ['Write 10 to 500 characters about what is included.', 'اكتب من 10 إلى 500 حرف عمّا يشمله العرض.'];
    }
    return $err;
}

// =================== Handle actions (POST) ===================
if ($req && $_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_ok()) {
        flash('Your session expired. Please try again.', 'انتهت الجلسة، حاول مرة أخرى.', 'error');
        redirect("request_details.php?id=$id");
    }
    $action = $_POST['action'] ?? '';
    $open = $req['status'] === 'open';

    // ---- Supplier sends a new quote (CREATE) ----
    if ($action === 'add_quote' && $isSupplier && $rightService && $open && !$myQuote) {
        $errors = validate_quote($old);
        if (!$errors) {
            q("INSERT INTO quotes (request_id, supplier_id, price, delivery_days, message) VALUES (?,?,?,?,?)",
              'iidis', $id, $user['id'], $old['price'], $old['delivery_days'], $old['message']);
            flash('Your quote was sent. The organizer will see it right away.', 'تم إرسال عرضك، وسيراه المنظم فورًا.');
            redirect("request_details.php?id=$id#quotes");
        }
    }
    // ---- Supplier changes their pending quote (UPDATE) ----
    elseif ($action === 'edit_quote' && $myQuote && $myQuote['status'] === 'pending' && $open) {
        $errors = validate_quote($old);
        if (!$errors) {
            q("UPDATE quotes SET price = ?, delivery_days = ?, message = ? WHERE id = ? AND supplier_id = ?",
              'disii', $old['price'], $old['delivery_days'], $old['message'], $myQuote['id'], $user['id']);
            flash('Your quote was updated.', 'تم تحديث عرضك.');
            redirect("request_details.php?id=$id#quotes");
        }
    }
    // ---- Supplier withdraws their quote, or admin removes any quote (DELETE) ----
    elseif ($action === 'delete_quote') {
        $qid = (int)($_POST['quote_id'] ?? 0);
        $quote = row("SELECT * FROM quotes WHERE id = ? AND request_id = ?", 'ii', $qid, $id);
        $mine = $quote && $user && $quote['supplier_id'] == $user['id'] && $quote['status'] === 'pending';
        if ($quote && ($mine || $isAdmin)) {
            q("DELETE FROM quotes WHERE id = ?", 'i', $qid);
            flash('The quote was removed.', 'تم حذف العرض.');
        } else {
            flash('You cannot remove that quote.', 'لا يمكنك حذف هذا العرض.', 'error');
        }
        redirect("request_details.php?id=$id#quotes");
    }
    // ---- Owner or admin approves one quote; the others are rejected and the request closes ----
    elseif ($action === 'approve' && $canManage && $open) {
        $qid = (int)($_POST['quote_id'] ?? 0);
        if (row("SELECT id FROM quotes WHERE id = ? AND request_id = ?", 'ii', $qid, $id)) {
            $db->begin_transaction();     // all three updates succeed together or not at all
            q("UPDATE quotes SET status = 'accepted' WHERE id = ?", 'i', $qid);
            q("UPDATE quotes SET status = 'rejected' WHERE request_id = ? AND id <> ?", 'ii', $id, $qid);
            q("UPDATE requests SET status = 'closed' WHERE id = ?", 'i', $id);
            $db->commit();
            flash('Quote approved. The supplier\'s phone number is now visible to you.', 'تم اعتماد العرض، ويظهر لك الآن رقم المورد.');
        }
        redirect("request_details.php?id=$id#quotes");
    }
    // ---- Owner or admin cancels an open request ----
    elseif ($action === 'cancel' && $canManage && $open) {
        q("UPDATE requests SET status = 'cancelled' WHERE id = ?", 'i', $id);
        flash('The request was cancelled.', 'تم إلغاء الطلب.');
        redirect("request_details.php?id=$id");
    }
    // ---- Only the admin can delete a request for good (its quotes go with it) ----
    elseif ($action === 'delete_request' && $isAdmin) {
        q("DELETE FROM requests WHERE id = ?", 'i', $id);
        flash('The request and its quotes were deleted.', 'تم حذف الطلب وعروضه.');
        redirect('requests.php');
    }
    elseif (!$errors) {
        flash('That action is not allowed.', 'هذا الإجراء غير مسموح.', 'error');
        redirect("request_details.php?id=$id");
    }
}

// Pre-fill the edit form with the supplier's current quote
if ($myQuote && !$errors) {
    $old = ['price' => (float)$myQuote['price'], 'delivery_days' => $myQuote['delivery_days'], 'message' => $myQuote['message']];
}

$quotes = $req ? rows("SELECT q.*, u.name, u.city, u.phone FROM quotes q JOIN users u ON u.id = q.supplier_id
                       WHERE q.request_id = ? ORDER BY q.price ASC", 'i', $id) : [];
$pendingPrices = array_column(array_filter($quotes, fn($q) => $q['status'] !== 'rejected'), 'price');
$best = $pendingPrices ? min($pendingPrices) : null;

// Shows a field's error message under the input
function field_error($errors, $name) {
    return isset($errors[$name]) ? t($errors[$name][0], $errors[$name][1]) : '';
}

$title = $req ? $req['title'] : 'Request not found';
$active = 'requests';
require 'includes/header.php';
?>

<?php if (!$req): ?>
  <section class="page wrap" style="text-align:center">
    <?= t('This request does not exist', 'هذا الطلب غير موجود', 'h1', ' style="font-size:2.2rem;margin-bottom:12px"') ?>
    <?= t('It may have been deleted. Have a look at the open requests instead.', 'ربما تم حذفه. تصفح الطلبات المفتوحة بدلًا من ذلك.', 'p', ' class="muted"') ?>
    <a class="btn" href="requests.php"><?= icon('list') ?><?= t('Open requests', 'الطلبات المفتوحة') ?></a>
  </section>
<?php else: ?>

<section class="page-hero">
  <div class="wrap">
    <nav class="crumbs" aria-label="Breadcrumb">
      <a href="index.php"><?= t('Home', 'الرئيسية') ?></a> / <a href="requests.php"><?= t('Requests', 'الطلبات') ?></a> / RFQ-<?= str_pad($req['id'], 4, '0', STR_PAD_LEFT) ?>
    </nav>
    <div style="display:flex;gap:8px;margin-bottom:12px" class="rv"><?= t($req['name_en'], $req['name_ar'], 'span', ' class="tag"') ?><?= status_pill($req['status']) ?></div>
    <h1 class="split-me"><?= e($req['title']) ?></h1>
  </div>
</section>
<div class="cren down" aria-hidden="true"></div>

<section class="page wrap detail">
  <div>
    <div class="facts-grid rv">
      <div><?= t('Budget', 'الميزانية', 'small') ?><b><?= sar($req['budget']) ?></b></div>
      <div><?= t('City', 'المدينة', 'small') ?><b><?= city($req['city']) ?></b></div>
      <div><?= t('Quantity', 'الكمية', 'small') ?><b><?= number_format($req['quantity']) ?></b></div>
      <div><?= t('Deadline', 'الموعد النهائي', 'small') ?><b><?= date('j M Y', strtotime($req['deadline'])) ?></b></div>
    </div>
    <?= t('Details', 'التفاصيل', 'h2', ' style="font-size:1.4rem;margin-bottom:8px"') ?>
    <p class="rv"><?= nl2br(e($req['description'])) ?></p>

    <div class="quotes-head" id="quotes">
      <h2><?= t('Quotes', 'العروض') ?> <span class="muted">(<?= count($quotes) ?>)</span></h2>
      <?php if (count($quotes) > 1): ?>
      <div class="sort" role="group" aria-label="Sort quotes">
        <button class="chip on" type="button" data-sort="price"><?= t('Lowest price', 'الأقل سعرًا') ?></button>
        <button class="chip" type="button" data-sort="days"><?= t('Fastest', 'الأسرع') ?></button>
      </div>
      <?php endif; ?>
    </div>

    <?php if (!$quotes): ?>
      <div class="panel empty"><?= t('No quotes yet. Suppliers usually reply within a day.', 'لا توجد عروض بعد. عادةً يرد الموردون خلال يوم.') ?></div>
    <?php endif; ?>

    <div class="qlist" id="qlist" data-reveal=".qitem">
      <?php foreach ($quotes as $q):
          $isBest = $req['status'] === 'open' && $q['price'] == $best && count($quotes) > 1; ?>
        <article class="qitem <?= $q['status'] ?><?= $isBest ? ' best' : '' ?>" data-price="<?= (float)$q['price'] ?>" data-days="<?= (int)$q['delivery_days'] ?>">
          <div>
            <h3><?= e($q['name']) ?> <?= status_pill($q['status']) ?><?php if ($isBest): ?><?= t('Best price', 'أفضل سعر', 'span', ' class="best-badge"') ?><?php endif; ?></h3>
            <p><?= e($q['message']) ?></p>
            <?php if ($q['status'] === 'accepted' && $canManage): ?>
              <p><b><?= t('Contact:', 'للتواصل:') ?></b> <a href="tel:<?= e($q['phone']) ?>" dir="ltr"><?= e($q['phone']) ?></a></p>
            <?php endif; ?>
          </div>
          <div class="qside">
            <span class="price"><?= sar($q['price']) ?></span>
            <small><?= icon('pin') ?> <?= city($q['city']) ?> · <?= $q['delivery_days'] ?> <?= t('days', 'أيام') ?></small>
          </div>
          <?php if (($canManage && $req['status'] === 'open') || $isAdmin): ?>
            <div class="acts">
              <?php if ($canManage && $req['status'] === 'open'): ?>
                <form method="post" data-confirm="Approve this quote? The other quotes will be rejected." data-confirm-ar="اعتماد هذا العرض؟ سيتم رفض بقية العروض.">
                  <?= csrf_field() ?><input type="hidden" name="action" value="approve"><input type="hidden" name="quote_id" value="<?= $q['id'] ?>">
                  <button class="btn sm" type="submit"><?= icon('check') ?><?= t('Approve', 'اعتماد') ?></button>
                </form>
              <?php endif; ?>
              <?php if ($isAdmin): ?>
                <form method="post" data-confirm="Delete this quote?" data-confirm-ar="حذف هذا العرض؟">
                  <?= csrf_field() ?><input type="hidden" name="action" value="delete_quote"><input type="hidden" name="quote_id" value="<?= $q['id'] ?>">
                  <button class="btn sm ghost" type="submit"><?= icon('trash') ?><?= t('Delete', 'حذف') ?></button>
                </form>
              <?php endif; ?>
            </div>
          <?php endif; ?>
        </article>
      <?php endforeach; ?>
    </div>
  </div>

  <!-- ========== Side column: owner + actions for the current user ========== -->
  <aside class="side">
    <div class="panel owner-box">
      <span class="avatar"><?= e(mb_substr($req['owner_name'], 0, 1)) ?></span>
      <div><?= t('Posted by', 'نشره', 'small', ' class="muted" style="display:block"') ?><b><?= e($req['owner_name']) ?></b><br><small class="muted"><?= date('j M Y', strtotime($req['created_at'])) ?></small></div>
    </div>

    <?php if ($req['status'] !== 'open'): ?>
      <div class="note"><?= $req['status'] === 'closed'
          ? t('This request is closed: a quote has been approved.', 'هذا الطلب مغلق: تم اعتماد أحد العروض.')
          : t('This request was cancelled by the organizer.', 'ألغى المنظم هذا الطلب.') ?></div>

    <?php elseif (!$user): ?>
      <div class="panel">
        <?= t('Are you a supplier?', 'هل أنت مورد؟', 'h3') ?>
        <?= t('Log in to send your price for this request.', 'سجّل الدخول لترسل سعرك لهذا الطلب.', 'p', ' class="muted"') ?>
        <a class="btn" style="width:100%" href="login.php?next=<?= urlencode("request_details.php?id=$id") ?>"><?= icon('login') ?><?= t('Log in to quote', 'سجّل الدخول لتقديم عرض') ?></a>
      </div>

    <?php elseif ($isSupplier && !$rightService): ?>
      <div class="note"><?= t('Only suppliers in this service can quote here. Your account is for a different service.',
                              'يمكن فقط لموردي هذه الخدمة تقديم عروض هنا، وحسابك لخدمة أخرى.') ?></div>

    <?php elseif ($isSupplier && $myQuote && $myQuote['status'] !== 'pending'): ?>
      <div class="note"><?= t('Your quote was already reviewed.', 'تمت مراجعة عرضك مسبقًا.') ?></div>

    <?php elseif ($isSupplier): ?>
      <!-- Quote form: Create a new quote, or Update the one you sent -->
      <div class="panel">
        <h3><?= $myQuote ? t('Update your quote', 'عدّل عرضك') : t('Send your quote', 'أرسل عرضك') ?></h3>
        <?= t('The organizer sees your price, delivery time and note.', 'يرى المنظم السعر ومدة التنفيذ وملاحظتك.', 'p', ' class="muted"') ?>
        <?php if ($errors): ?><div class="errors" style="margin-bottom:14px"><?= t('Please fix the fields below.', 'صحّح الحقول التالية.') ?></div><?php endif; ?>
        <form class="form" method="post" action="request_details.php?id=<?= $id ?>#quotes" data-validate>
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="<?= $myQuote ? 'edit_quote' : 'add_quote' ?>">
          <div class="field<?= isset($errors['price']) ? ' bad' : '' ?>">
            <label for="price"><?= t('Your price (SAR)', 'سعرك (ر.س)') ?></label>
            <input id="price" name="price" type="number" min="1" max="1000000" step="0.01" required value="<?= e($old['price']) ?>">
            <span class="msg"><?= field_error($errors, 'price') ?></span>
          </div>
          <div class="field<?= isset($errors['delivery_days']) ? ' bad' : '' ?>">
            <label for="delivery_days"><?= t('Delivery time (days)', 'مدة التنفيذ (أيام)') ?></label>
            <input id="delivery_days" name="delivery_days" type="number" min="1" max="90" step="1" required value="<?= e($old['delivery_days']) ?>">
            <span class="msg"><?= field_error($errors, 'delivery_days') ?></span>
          </div>
          <div class="field<?= isset($errors['message']) ? ' bad' : '' ?>">
            <label for="message"><?= t('What is included', 'ماذا يشمل العرض') ?></label>
            <textarea id="message" name="message" minlength="10" maxlength="500" required placeholder="e.g. 2 hosts, coffee, premium dates, setup and cleanup" data-ar-ph="مثال: مضيفان، قهوة، تمر فاخر، تجهيز وتنظيف"><?= e($old['message']) ?></textarea>
            <span class="counter"></span>
            <span class="msg"><?= field_error($errors, 'message') ?></span>
          </div>
          <button class="btn" type="submit"><?= icon('check') ?><?= $myQuote ? t('Save changes', 'حفظ التعديلات') : t('Send quote', 'إرسال العرض') ?></button>
        </form>
        <?php if ($myQuote): ?>
          <form method="post" style="margin-top:10px" data-confirm="Withdraw your quote?" data-confirm-ar="سحب عرضك؟">
            <?= csrf_field() ?><input type="hidden" name="action" value="delete_quote"><input type="hidden" name="quote_id" value="<?= $myQuote['id'] ?>">
            <button class="btn ghost" type="submit"><?= icon('trash') ?><?= t('Withdraw my quote', 'سحب عرضي') ?></button>
          </form>
        <?php endif; ?>
      </div>

    <?php elseif (!$canManage): ?>
      <div class="note"><?= t('Only suppliers can send quotes. Organizers can post their own requests.', 'فقط الموردون يمكنهم تقديم العروض، ويمكن للمنظمين نشر طلباتهم.') ?>
        <p style="margin:10px 0 0"><a class="btn sm" href="create_request.php"><?= icon('plus') ?><?= t('Post a request', 'أضف طلبًا') ?></a></p></div>
    <?php endif; ?>

    <?php if ($canManage): ?>
      <div class="panel">
        <?= t('Manage this request', 'إدارة الطلب', 'h3') ?>
        <div class="form-actions" style="margin-top:12px">
          <?php if ($req['status'] === 'open'): ?>
            <a class="btn line sm" href="create_request.php?id=<?= $id ?>"><?= icon('edit') ?><?= t('Edit', 'تعديل') ?></a>
            <form method="post" data-confirm="Cancel this request? Suppliers will not be able to quote anymore." data-confirm-ar="إلغاء هذا الطلب؟ لن يتمكن الموردون من تقديم عروض.">
              <?= csrf_field() ?><input type="hidden" name="action" value="cancel">
              <button class="btn ghost sm" type="submit"><?= t('Cancel request', 'إلغاء الطلب') ?></button>
            </form>
          <?php else: ?>
            <span class="muted"><?= t('Closed and cancelled requests cannot be edited.', 'لا يمكن تعديل الطلبات المغلقة أو الملغاة.') ?></span>
          <?php endif; ?>
        </div>
      </div>
    <?php endif; ?>

    <?php if ($isAdmin): ?>
      <div class="panel danger-zone">
        <?= t('Admin', 'الإدارة', 'h3') ?>
        <?= t('Deleting removes the request and all its quotes for good.', 'الحذف يزيل الطلب وكل عروضه نهائيًا.', 'p', ' class="muted"') ?>
        <form method="post" data-confirm="Delete this request and all its quotes? This cannot be undone." data-confirm-ar="حذف الطلب وكل عروضه؟ لا يمكن التراجع.">
          <?= csrf_field() ?><input type="hidden" name="action" value="delete_request">
          <button class="btn danger sm" type="submit"><?= icon('trash') ?><?= t('Delete request', 'حذف الطلب') ?></button>
        </form>
      </div>
    <?php endif; ?>
  </aside>
</section>
<?php endif; ?>

<?php require 'includes/footer.php'; ?>
