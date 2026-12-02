<?php
/* =====================================================================
   suppliers_guide.php — everything a supplier needs to know
   How it works for suppliers, tips for winning quotes, the directory of
   approved suppliers (from the database) and an FAQ.
   ===================================================================== */
require 'config.php';

// Approved suppliers with how many quotes they sent and won
$suppliers = rows("SELECT u.name, u.city, c.name_en, c.name_ar,
                          COUNT(q.id) AS sent, SUM(q.status = 'accepted') AS won
                   FROM users u
                   LEFT JOIN categories c ON c.id = u.category_id
                   LEFT JOIN quotes q ON q.supplier_id = u.id
                   WHERE u.role = 'supplier'
                   GROUP BY u.id ORDER BY won DESC, sent DESC, u.name");

$faq = [
    ['Does it cost anything to join?', 'هل التسجيل مجاني؟',
     'No. Creating a supplier account and sending quotes is free.', 'نعم، إنشاء حساب مورد وإرسال العروض مجاني.'],
    ['Which requests can I quote on?', 'على أي طلبات يمكنني تقديم عرض؟',
     'Requests in the service you chose when you registered, in any city. This keeps quotes relevant for organizers.',
     'الطلبات في الخدمة التي اخترتها عند التسجيل، في أي مدينة، حتى تبقى العروض مناسبة للمنظمين.'],
    ['Can I change my price after sending it?', 'هل يمكنني تعديل السعر بعد إرساله؟',
     'Yes, while the request is still open and your quote has not been reviewed. You can also withdraw it.',
     'نعم، ما دام الطلب مفتوحًا ولم تتم مراجعة عرضك، ويمكنك أيضًا سحبه.'],
    ['How do I know I won?', 'كيف أعرف أنني فزت بالطلب؟',
     'Your quote turns "Accepted" in My account, and the organizer can see your phone number to contact you.',
     'يتحول عرضك إلى "مقبول" في صفحة حسابي، ويظهر رقمك للمنظم ليتواصل معك.'],
    ['Who can delete requests?', 'من يستطيع حذف الطلبات؟',
     'Organizers can cancel their own requests. Only Qisha admins can delete a request for good.',
     'يمكن للمنظم إلغاء طلبه، ويمكن لمشرفي Qisha فقط حذف الطلب نهائيًا.'],
];

$title = 'Suppliers guide';
$active = 'guide';
require 'includes/header.php';
?>

<section class="page-hero">
  <div class="wrap">
    <nav class="crumbs" aria-label="Breadcrumb"><a href="index.php"><?= t('Home', 'الرئيسية') ?></a> / <?= t('Suppliers guide', 'دليل الموردين') ?></nav>
    <h1 class="split-me" data-ar-html="دليل الموردين: <em>اربح طلبات أكثر</em>">Suppliers guide: <em>win more work</em></h1>
    <?= t('Real requests from clubs, families and companies, with the budget written up front. Here is how to get the most out of Qisha.',
          'طلبات حقيقية من الأندية والعائلات والشركات، والميزانية مكتوبة من البداية. هكذا تستفيد من Qisha.', 'p', ' class="rv"') ?>
  </div>
</section>
<div class="cren down" aria-hidden="true"></div>

<!-- How it works for suppliers -->
<section class="page wrap">
  <div class="guide-grid" data-reveal=".gcard">
    <div class="gcard"><div class="num"><span data-ar="١">1</span></div><?= t('Register as a supplier', 'سجّل كمورد', 'h3') ?><?= t('Pick your service and city. It takes a minute and it is free.', 'اختر خدمتك ومدينتك، يأخذ دقيقة ومجاني.', 'p') ?></div>
    <div class="gcard"><div class="num"><span data-ar="٢">2</span></div><?= t('Quote on open requests', 'قدّم عروضك', 'h3') ?><?= t('Open any request in your service and send your price, delivery time and a short note.', 'افتح أي طلب في خدمتك وأرسل السعر ومدة التنفيذ وملاحظة قصيرة.', 'p') ?></div>
    <div class="gcard"><div class="num"><span data-ar="٣">3</span></div><?= t('Get approved, get the job', 'يُعتمد عرضك فتفوز', 'h3') ?><?= t('When the organizer approves your quote, they get your number and the job is yours.', 'عندما يعتمد المنظم عرضك يحصل على رقمك ويصبح العمل لك.', 'p') ?></div>
  </div>
</section>

<!-- Tips -->
<section class="wrap" style="padding-bottom:96px">
  <div class="split2">
    <img class="rv" src="assets/img/sa-jeddah-old.jpg" alt="Wooden roshan balconies in old Jeddah" loading="lazy">
    <div>
      <h2 class="split-me" data-ar="ما الذي يجعل العرض يفوز؟" style="font-size:clamp(1.9rem,3.4vw,2.6rem);margin-bottom:10px">What makes a quote win?</h2>
      <?= t('We looked at which quotes organizers approve. The cheapest price wins less often than you think.',
            'راجعنا العروض التي يعتمدها المنظمون، والسعر الأقل لا يفوز دائمًا كما تظن.', 'p', ' class="muted rv"') ?>
      <ul class="checks" data-reveal="li">
        <li><?= icon('check') ?><?= t('Say exactly what is included: people, items, setup and cleanup.', 'اذكر بالضبط ما يشمله العرض: الأشخاص والمواد والتجهيز والتنظيف.') ?></li>
        <li><?= icon('check') ?><?= t('Stay inside the budget. Quotes over budget are rarely approved.', 'التزم بالميزانية، فالعروض الأعلى منها نادرًا ما تُعتمد.') ?></li>
        <li><?= icon('check') ?><?= t('Reply early. The first good quote sets the bar for the rest.', 'رد مبكرًا، فأول عرض جيد يرفع المستوى للبقية.') ?></li>
        <li><?= icon('check') ?><?= t('Give a delivery time you can keep.', 'اختر مدة تنفيذ تستطيع الالتزام بها.') ?></li>
      </ul>
      <p style="margin-top:24px"><a class="btn" href="register.php?role=supplier"><?= icon('user') ?><?= t('Create a supplier account', 'أنشئ حساب مورد') ?></a></p>
    </div>
  </div>
</section>

<!-- Supplier directory (from the database) -->
<section class="block sand">
  <div class="wrap">
    <div class="head">
      <h2 class="split-me" data-ar="الموردون المعتمدون">Approved suppliers</h2>
      <?= t('Every supplier on Qisha, with how many quotes they sent and won.', 'كل موردي Qisha مع عدد العروض التي أرسلوها وفازوا بها.', 'p', ' class="rv"') ?>
    </div>
    <div class="sup-grid" data-reveal=".sup">
      <?php foreach ($suppliers as $s): ?>
        <div class="sup">
          <b><?= e($s['name']) ?></b>
          <?= $s['name_en'] ? t($s['name_en'], $s['name_ar'], 'span', ' class="tag" style="align-self:flex-start"') : '' ?>
          <small><?= icon('pin') ?><?= city($s['city']) ?></small>
          <small><?= icon('list') ?><?= (int)$s['sent'] ?> <?= t('quotes sent', 'عروض مرسلة') ?> · <?= (int)$s['won'] ?> <?= t('won', 'فاز') ?></small>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- FAQ (click a question to open it) -->
<section class="block wrap">
  <div class="head"><h2 class="split-me" data-ar="أسئلة شائعة">Questions</h2></div>
  <div class="faq rv">
    <?php foreach ($faq as $i => $f): ?>
      <div class="faq-item">
        <button class="faq-q" type="button" aria-expanded="false" aria-controls="faq<?= $i ?>"><?= t($f[0], $f[1]) ?></button>
        <div class="faq-a" id="faq<?= $i ?>"><div><?= t($f[2], $f[3], 'p') ?></div></div>
      </div>
    <?php endforeach; ?>
  </div>
</section>

<?php require 'includes/footer.php'; ?>
