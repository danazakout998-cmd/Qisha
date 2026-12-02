<?php
/* =====================================================================
   requests.php — Browse requests (Retrieve)
   Anyone can search and filter by service, city and status.
   All filters are read from the address (GET) and checked on the server.
   ===================================================================== */
require 'config.php';

$cats = rows("SELECT id, name_en, name_ar, image FROM categories ORDER BY id");
$catIds = array_column($cats, 'id');

// ---- Read and validate the filters (never trust what is in the address) ----
$search   = trim($_GET['q'] ?? '');
$category = (int)($_GET['category'] ?? 0);
$cityF    = $_GET['city'] ?? '';
$status   = $_GET['status'] ?? 'open';
$sort     = $_GET['sort'] ?? 'new';
$errors   = [];

if (mb_strlen($search) > 60) { $errors[] = ['Search must be 60 characters or less.', 'يجب ألا يزيد البحث عن 60 حرفًا.']; $search = ''; }
if ($category && !in_array($category, $catIds)) { $category = 0; }
if ($cityF !== '' && !isset(CITIES[$cityF])) { $cityF = ''; }
if (!in_array($status, ['open', 'closed', 'all'], true)) { $status = 'open'; }
$sorts = ['new' => 'r.created_at DESC, r.id DESC', 'budget' => 'r.budget DESC', 'deadline' => 'r.deadline ASC'];
if (!isset($sorts[$sort])) { $sort = 'new'; }

// ---- Build the query from the filters that were chosen ----
$sql = "SELECT r.*, c.name_en, c.name_ar, c.image,
               (SELECT COUNT(*) FROM quotes q WHERE q.request_id = r.id) AS n
        FROM requests r JOIN categories c ON c.id = r.category_id WHERE r.status <> 'cancelled'";
$types = ''; $params = [];
if ($search !== '')   { $sql .= " AND (r.title LIKE ? OR r.description LIKE ?)"; $types .= 'ss'; $params[] = "%$search%"; $params[] = "%$search%"; }
if ($category)        { $sql .= " AND r.category_id = ?"; $types .= 'i'; $params[] = $category; }
if ($cityF !== '')    { $sql .= " AND r.city = ?";        $types .= 's'; $params[] = $cityF; }
if ($status !== 'all'){ $sql .= " AND r.status = ?";      $types .= 's'; $params[] = $status; }
$sql .= " ORDER BY " . $sorts[$sort];   // safe: the value comes from our own list above
$list = rows($sql, $types, ...$params);

$title = 'Requests';
$active = 'requests';
require 'includes/header.php';
?>

<section class="page-hero">
  <div class="wrap">
    <nav class="crumbs" aria-label="Breadcrumb"><a href="index.php"><?= t('Home', 'الرئيسية') ?></a> / <?= t('Requests', 'الطلبات') ?></nav>
    <h1 class="split-me" data-ar="الطلبات">Requests</h1>
    <?= t('Everything organizers need right now. Suppliers: open a request to send your quote.',
          'كل ما يحتاجه المنظمون الآن. أيها المورد: افتح الطلب لترسل عرضك.', 'p', ' class="rv"') ?>
  </div>
</section>
<div class="cren down" aria-hidden="true"></div>

<section class="page wrap">
  <?php if ($errors): ?><div class="errors"><?php foreach ($errors as $er) echo t($er[0], $er[1], 'p'); ?></div><?php endif; ?>

  <!-- Filters: sent with GET so the result can be bookmarked or shared -->
  <form class="filters" method="get" action="requests.php" data-validate>
    <div class="field grow">
      <label for="q"><?= t('Search', 'بحث') ?></label>
      <input id="q" name="q" type="search" maxlength="60" value="<?= e($search) ?>" placeholder="e.g. coffee, banners" data-ar-ph="مثال: قهوة، لوحات">
      <span class="msg"></span>
    </div>
    <div class="field">
      <label for="category"><?= t('Service', 'الخدمة') ?></label>
      <select id="category" name="category">
        <option value="0" data-ar="كل الخدمات">All services</option>
        <?php foreach ($cats as $c): ?>
          <option value="<?= $c['id'] ?>" <?= $category == $c['id'] ? 'selected' : '' ?> data-ar="<?= e($c['name_ar']) ?>"><?= e($c['name_en']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="field">
      <label for="city"><?= t('City', 'المدينة') ?></label>
      <select id="city" name="city">
        <option value="" data-ar="كل المدن">All cities</option>
        <?php foreach (CITIES as $en => $arName): ?>
          <option value="<?= e($en) ?>" <?= $cityF === $en ? 'selected' : '' ?> data-ar="<?= e($arName) ?>"><?= e($en) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="field">
      <label for="status"><?= t('Status', 'الحالة') ?></label>
      <select id="status" name="status">
        <option value="open" <?= $status === 'open' ? 'selected' : '' ?> data-ar="مفتوحة">Open</option>
        <option value="closed" <?= $status === 'closed' ? 'selected' : '' ?> data-ar="مغلقة">Closed</option>
        <option value="all" <?= $status === 'all' ? 'selected' : '' ?> data-ar="الكل">All</option>
      </select>
    </div>
    <button class="btn" type="submit"><?= icon('search') ?><?= t('Search', 'بحث') ?></button>
  </form>

  <div class="result-line">
    <span><b><?= count($list) ?></b> <?= t('requests found', 'طلبًا') ?></span>
    <span>
      <?= t('Sort:', 'ترتيب:') ?>
      <?php
      $sortNames = ['new' => ['Newest', 'الأحدث'], 'budget' => ['Highest budget', 'الميزانية الأعلى'], 'deadline' => ['Deadline soon', 'الأقرب موعدًا']];
      foreach ($sortNames as $k => $n):
          $qs = http_build_query(['q' => $search, 'category' => $category, 'city' => $cityF, 'status' => $status, 'sort' => $k]); ?>
        <a class="chip<?= $sort === $k ? ' on' : '' ?>" href="requests.php?<?= e($qs) ?>"><?= t($n[0], $n[1]) ?></a>
      <?php endforeach; ?>
    </span>
  </div>

  <?php if (!$list): ?>
    <div class="panel empty">
      <?= t('No requests match these filters.', 'لا توجد طلبات تطابق هذا البحث.', 'p') ?>
      <a class="btn line" href="requests.php"><?= t('Clear filters', 'مسح الفلاتر') ?></a>
    </div>
  <?php else: ?>
    <div class="grid-cards" data-reveal=".rcard">
      <?php foreach ($list as $r): ?>
        <a class="rcard" href="request_details.php?id=<?= $r['id'] ?>">
          <div class="rcard-img">
            <img src="assets/img/<?= e($r['image']) ?>" alt="" loading="lazy">
          </div>
          <div class="rcard-body">
            <div class="rcard-top">
              <?= t($r['name_en'], $r['name_ar'], 'span', ' class="eyebrow"') ?>
              <?php if ($r['status'] !== 'open'): ?><?= status_pill($r['status']) ?><?php endif; ?>
            </div>
            <h3><?= e($r['title']) ?></h3>
            <div class="facts">
              <span><?= icon('pin') ?><?= city($r['city']) ?></span>
              <span><?= icon('clock') ?><?= date('j M Y', strtotime($r['deadline'])) ?></span>
              <span><?= icon('list') ?><?= quotes_label($r['n']) ?></span>
            </div>
            <div class="rcard-foot">
              <span class="muted"><?= t('Budget', 'الميزانية') ?></span>
              <span class="price"><?= sar($r['budget']) ?></span>
            </div>
          </div>
        </a>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</section>

<?php require 'includes/footer.php'; ?>
