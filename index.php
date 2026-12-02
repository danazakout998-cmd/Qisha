<?php
/* =====================================================================
   index.php — Home page
   Shows a live request with its quotes, how Qisha works, the service
   categories, a photo band with live numbers, the latest open requests
   and a call for suppliers. All numbers and lists come from the database.
   ===================================================================== */
require 'config.php';

// The open request with the most quotes, shown on the hero card
$featured = row("SELECT r.*, c.name_en, c.name_ar, COUNT(q.id) AS n
                 FROM requests r JOIN categories c ON c.id = r.category_id
                 JOIN quotes q ON q.request_id = r.id
                 WHERE r.status = 'open'
                 GROUP BY r.id ORDER BY n DESC, r.created_at DESC LIMIT 1");
$featuredQuotes = $featured
    ? rows("SELECT q.price, q.message, u.name FROM quotes q JOIN users u ON u.id = q.supplier_id
            WHERE q.request_id = ? ORDER BY q.created_at LIMIT 3", 'i', $featured['id'])
    : [];
$bestPrice = $featuredQuotes ? min(array_column($featuredQuotes, 'price')) : 0;

// Service categories with how many open requests each one has
$cats = rows("SELECT c.*, COUNT(r.id) AS open_count
              FROM categories c LEFT JOIN requests r ON r.category_id = c.id AND r.status = 'open'
              GROUP BY c.id ORDER BY c.id");

// Latest open requests
$latest = rows("SELECT r.id, r.title, r.city, r.budget, c.name_en, c.name_ar,
                       (SELECT COUNT(*) FROM quotes q WHERE q.request_id = r.id) AS n
                FROM requests r JOIN categories c ON c.id = r.category_id
                WHERE r.status = 'open' ORDER BY r.created_at DESC, r.id DESC LIMIT 6");
$latestCities = array_unique(array_column($latest, 'city'));

// Live numbers for the photo band
$stats = row("SELECT (SELECT COUNT(*) FROM users WHERE role = 'supplier') AS suppliers,
                     (SELECT COUNT(*) FROM requests WHERE status = 'open') AS open_requests,
                     (SELECT COUNT(*) FROM quotes) AS quotes,
                     (SELECT COALESCE(SUM(price),0) FROM quotes WHERE status = 'accepted') AS approved");

$title = 'Every quote for your event';
$active = 'home';
$loader = true;
require 'includes/header.php';
?>

<!-- ========== Hero ========== -->
<section class="hero">
  <div class="hero-text">
    <?= t('Event supplies · Saudi Arabia', 'مستلزمات الفعاليات · السعودية', 'span', ' class="eyebrow rv"') ?>
    <h1 class="split-me" data-ar-html="كل عروض الأسعار لفعاليتك <em>في مكان واحد</em>">Every quote for your event, <em>in one place</em></h1>
    <?= t('From Riyadh to Jeddah: post what you need once, approved local suppliers send their prices, and you choose the best in one click.',
          'من الرياض إلى جدة: أضف طلبك مرة واحدة، ويرسل لك الموردون المعتمدون أسعارهم، وتختار الأفضل بضغطة واحدة.', 'p', ' class="lead rv"') ?>
    <div class="hero-cta rv">
      <a class="btn" href="create_request.php"><?= icon('plus') ?><?= t('Post a request', 'أضف طلبًا') ?></a>
      <a class="btn line" href="register.php?role=supplier"><?= t('Join as a supplier', 'انضم كمورد') ?></a>
    </div>
  </div>
  <div class="hero-photo">
    <img src="assets/img/sa-masmak.jpg" alt="Masmak Fort in Riyadh" fetchpriority="high">
    <?php if ($featured): ?>
    <div class="card">
      <div class="card-top">
        <span>RFQ-<?= str_pad($featured['id'], 4, '0', STR_PAD_LEFT) ?></span>
        <span><?= quotes_label($featured['n']) ?> · <?= t('due', 'ينتهي') ?> <?= date('j M', strtotime($featured['deadline'])) ?></span>
      </div>
      <div class="card-body">
        <p class="ct"><?= e($featured['title']) ?></p>
        <div class="meta"><?= t($featured['name_en'], $featured['name_ar']) ?> · <?= city($featured['city']) ?> · <?= t('up to', 'حتى') ?> <?= sar($featured['budget']) ?></div>
        <?php foreach ($featuredQuotes as $q): ?>
          <div class="q<?= $q['price'] == $bestPrice ? ' best' : '' ?>">
            <div><?= e($q['name']) ?><small><?= e(mb_strimwidth($q['message'], 0, 46, '…')) ?></small></div>
            <span class="price"><span data-count="<?= (int)$q['price'] ?>"><?= number_format($q['price']) ?></span> <?= t('SAR', 'ر.س') ?></span>
          </div>
        <?php endforeach; ?>
      </div>
      <a class="card-foot" href="request_details.php?id=<?= $featured['id'] ?>"><?= t('Compare all quotes', 'قارن كل العروض') ?> <?= icon('arrow') ?></a>
    </div>
    <?php endif; ?>
  </div>
</section>
<div class="sadu" aria-hidden="true"></div>

<!-- ========== How it works ========== -->
<section class="block wrap" id="how">
  <div class="head">
    <h2 class="split-me" data-ar="كيف تعمل المنصة">How it works</h2>
    <?= t('Three steps. No more chasing suppliers on WhatsApp.', 'ثلاث خطوات، بدون ملاحقة الموردين على الواتساب.', 'p', ' class="rv"') ?>
  </div>
  <div class="steps" data-reveal=".step">
    <div class="step"><div class="n" data-ar="١">1</div><?= t('Post your request', 'أضف طلبك', 'h3') ?><?= t('Describe the job, the quantity, your city, your budget and the deadline.', 'صف ما تحتاجه والكمية والمدينة والميزانية والموعد.', 'p') ?></div>
    <div class="step"><div class="n" data-ar="٢">2</div><?= t('Receive quotes', 'استقبل العروض', 'h3') ?><?= t('Approved suppliers for that service send a price, a delivery time and a note.', 'يرسل الموردون المعتمدون السعر ومدة التنفيذ وملاحظة.', 'p') ?></div>
    <div class="step"><div class="n" data-ar="٣">3</div><?= t('Approve the best', 'اعتمد الأفضل', 'h3') ?><?= t('Compare side by side and approve one. The rest are closed for you automatically.', 'قارن العروض واعتمد الأنسب، وتُغلق البقية تلقائيًا.', 'p') ?></div>
  </div>
</section>

<!-- ========== Services ========== -->
<section class="block wrap" style="padding-top:0">
  <div class="head">
    <h2 class="split-me" data-ar="ماذا تحتاج؟">What do you need?</h2>
    <?= t('Six services, each with approved suppliers in your city.', 'ست خدمات، ولكل منها موردون معتمدون في مدينتك.', 'p', ' class="rv"') ?>
  </div>
  <div class="services" data-reveal=".tile, .svc-list li">
    <?php foreach (array_slice($cats, 0, 2) as $c): ?>
      <a class="tile" href="requests.php?category=<?= $c['id'] ?>">
        <img src="assets/img/<?= e($c['image']) ?>" alt="" loading="lazy">
        <div class="cap"><?= t($c['name_en'], $c['name_ar'], 'h3') ?><?= t($c['open_count'] . ' open requests', $c['open_count'] . ' طلبات مفتوحة') ?></div>
      </a>
    <?php endforeach; ?>
    <ul class="svc-list">
      <?php foreach (array_slice($cats, 2) as $c): ?>
        <li><a href="requests.php?category=<?= $c['id'] ?>"><?= t($c['name_en'], $c['name_ar'], 'b') ?><small><?= $c['open_count'] ?> <?= t('open', 'مفتوح') ?> <?= icon('arrow') ?></small></a></li>
      <?php endforeach; ?>
    </ul>
  </div>
</section>

<!-- ========== Photo band with live numbers ========== -->
<section class="film" id="film">
  <img src="assets/img/sa-jeddah.jpg" alt="The Jeddah seafront and corniche" loading="lazy">
  <div class="wrap">
    <h2 class="split-me" data-ar="من الرياض إلى العلا، كل فعالية تبدأ بطلب">From Riyadh to AlUla, every event starts with a request</h2>
    <div class="stats" data-reveal="div">
      <div><b data-count="<?= $stats['suppliers'] ?>"><?= $stats['suppliers'] ?></b><?= t('approved suppliers', 'موردًا معتمدًا') ?></div>
      <div><b data-count="<?= $stats['open_requests'] ?>"><?= $stats['open_requests'] ?></b><?= t('open requests', 'طلبًا مفتوحًا') ?></div>
      <div><b data-count="<?= $stats['quotes'] ?>"><?= $stats['quotes'] ?></b><?= t('quotes sent', 'عرض سعر') ?></div>
      <div><b data-count="<?= (int)$stats['approved'] ?>"><?= number_format($stats['approved']) ?></b><?= t('SAR approved', 'ر.س تم اعتمادها') ?></div>
    </div>
  </div>
</section>

<!-- ========== Latest open requests ========== -->
<div class="cren" aria-hidden="true"></div>
<section class="block sand">
  <div class="wrap">
    <div class="head">
      <h2 class="split-me" data-ar="أحدث الطلبات">Latest requests</h2>
      <div class="chips rv" id="chips" role="group" aria-label="Filter by city">
        <button class="chip on" type="button" data-city="all"><?= t('All cities', 'كل المدن') ?></button>
        <?php foreach ($latestCities as $c): ?>
          <button class="chip" type="button" data-city="<?= e($c) ?>"><?= city($c) ?></button>
        <?php endforeach; ?>
      </div>
    </div>
    <div class="list rv" id="rows">
      <?php foreach ($latest as $r): ?>
        <div class="row" data-city="<?= e($r['city']) ?>">
          <div><b><?= e($r['title']) ?></b><small><?= city($r['city']) ?> · <?= quotes_label($r['n']) ?></small></div>
          <span class="hide-t hide-m"><?= t($r['name_en'], $r['name_ar'], 'span', ' class="tag"') ?></span>
          <span class="price hide-m"><?= sar($r['budget']) ?></span>
          <a class="btn sm" href="request_details.php?id=<?= $r['id'] ?>"><?= t('View', 'عرض') ?></a>
        </div>
      <?php endforeach; ?>
      <p class="empty" id="rows-empty" hidden><?= t('No requests in this city yet.', 'لا توجد طلبات في هذه المدينة بعد.') ?></p>
    </div>
    <p class="more"><a class="btn line" href="requests.php"><?= t('See all requests', 'كل الطلبات') ?> <?= icon('arrow') ?></a></p>
  </div>
</section>

<!-- ========== For suppliers ========== -->
<section class="block wrap">
  <div class="supply rv">
    <div class="supply-photo"><img src="assets/img/sa-alula.jpg" alt="An old town alley in AlUla" loading="lazy" data-parallax></div>
    <div class="supply-text">
      <h2 class="split-me" data-ar="هل أنت مورد؟">Are you a supplier?</h2>
      <?= t('Print shops, coffee caterers, photographers: get real requests from clubs, events and businesses near you, and send your price in a minute.',
            'مطابع، ومقدمو قهوة وضيافة، ومصورون: استقبل طلبات حقيقية من الأندية والفعاليات والشركات القريبة منك وأرسل سعرك خلال دقيقة.', 'p') ?>
      <a class="btn light" href="suppliers_guide.php"><?= t('Read the suppliers guide', 'اقرأ دليل الموردين') ?> <?= icon('arrow') ?></a>
    </div>
  </div>
</section>

<?php require 'includes/footer.php'; ?>
