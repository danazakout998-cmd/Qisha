<?php
/* =====================================================================
   config.php — included at the top of every page.
   1) connects to the database with MySQLi
   2) starts the session (who is logged in)
   3) small helper functions used everywhere
   ===================================================================== */

// ---------- 1. Database settings (XAMPP defaults) ----------
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');          // XAMPP's root user has no password by default
define('DB_NAME', 'qisha_db');
define('DB_PORT', 3306);

// Make MySQLi throw exceptions instead of printing warnings on the page
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    $db = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME, DB_PORT);
    $db->set_charset('utf8mb4');   // so Arabic text is stored and shown correctly
} catch (mysqli_sql_exception $e) {
    http_response_code(500);
    exit('<p style="font-family:sans-serif;padding:40px">Could not connect to the database. '
       . 'Start MySQL in the XAMPP control panel and import <b>database/qisha_db.sql</b> in phpMyAdmin.</p>');
}

// ---------- 2. Session ----------
session_start();

// ---------- 3. Helpers ----------

// Escape text before printing it in HTML (stops XSS attacks)
function e($text) {
    return htmlspecialchars((string)$text, ENT_QUOTES, 'UTF-8');
}

// Run a prepared statement. Example: q("SELECT * FROM users WHERE id=?", "i", $id)
// Prepared statements keep user input separate from SQL, which stops SQL injection.
function q($sql, $types = '', ...$params) {
    global $db;
    $stmt = $db->prepare($sql);
    if ($types !== '') {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    return $stmt;
}

// Get all rows of a SELECT as an array
function rows($sql, $types = '', ...$params) {
    return q($sql, $types, ...$params)->get_result()->fetch_all(MYSQLI_ASSOC);
}

// Get the first row of a SELECT (or null)
function row($sql, $types = '', ...$params) {
    return rows($sql, $types, ...$params)[0] ?? null;
}

// The logged-in user (array) or null for visitors
function current_user() {
    return $_SESSION['user'] ?? null;
}

// Send the browser to another page and stop
function redirect($url) {
    header('Location: ' . $url);
    exit;
}

// Only let logged-in users (optionally with certain roles) see a page
function require_login($roles = []) {
    $user = current_user();
    if (!$user) {
        flash('Please log in first.', 'سجّل الدخول أولًا.', 'error');
        redirect('login.php?next=' . urlencode($_SERVER['REQUEST_URI']));
    }
    if ($roles && !in_array($user['role'], $roles, true)) {
        flash('You do not have permission to open that page.', 'ليست لديك صلاحية لفتح هذه الصفحة.', 'error');
        redirect('index.php');
    }
    return $user;
}

// One-time message shown at the top of the next page (e.g. "Request posted")
function flash($en, $ar, $type = 'success') {
    $_SESSION['flash'] = ['en' => $en, 'ar' => $ar, 'type' => $type];
}

// CSRF protection: every form sends a secret token that only our pages know
function csrf_field() {
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(16));
    }
    return '<input type="hidden" name="csrf" value="' . $_SESSION['csrf'] . '">';
}
function csrf_ok() {
    return isset($_POST['csrf'], $_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $_POST['csrf']);
}

// Cities we serve: English => Arabic
const CITIES = [
    'Riyadh' => 'الرياض', 'Jeddah' => 'جدة', 'Dammam' => 'الدمام',
    'Makkah' => 'مكة', 'AlUla' => 'العلا', 'Abha' => 'أبها',
];

// Status labels: English => Arabic
const STATUS_AR = [
    'open' => 'مفتوح', 'closed' => 'مغلق', 'cancelled' => 'ملغى',
    'pending' => 'قيد المراجعة', 'accepted' => 'مقبول', 'rejected' => 'مرفوض',
];

// A bilingual text: English inside, Arabic in data-ar (the JS swaps them)
function t($en, $ar, $tag = 'span', $attrs = '') {
    return "<$tag data-ar=\"" . e($ar) . "\"$attrs>" . e($en) . "</$tag>";
}

// Money like 4,850 SAR
function sar($n) {
    return number_format((float)$n) . ' ' . t('SAR', 'ر.س');
}

// City name in both languages
function city($c) {
    return t($c, CITIES[$c] ?? $c);
}

// "1 quote" / "3 quotes" (Arabic: عرض، عرضان، 3 عروض، 11 عرضًا)
function quotes_label($n) {
    $n = (int)$n;
    $ar = $n == 1 ? 'عرض واحد' : ($n == 2 ? 'عرضان' : ($n >= 3 && $n <= 10 ? "$n عروض" : "$n عرضًا"));
    return t($n . ' ' . ($n == 1 ? 'quote' : 'quotes'), $ar);
}

// Status pill
function status_pill($s) {
    return t(ucfirst($s), STATUS_AR[$s] ?? $s, 'span', ' class="pill pill-' . e($s) . '"');
}

// The four-diamond logo mark (inline SVG). $id lets the loader animate each diamond.
function logo_svg($size = 34) {
    return '<svg class="mark" viewBox="0 0 40 40" width="' . $size . '" height="' . $size . '" aria-hidden="true">'
         . '<path d="M20 1.6 28.4 10 20 18.4 11.6 10Z" fill="#0b6b3a"/>'
         . '<path d="M10 11.6 18.4 20 10 28.4 1.6 20Z" fill="#0b6b3a"/>'
         . '<path d="M20 21.6 28.4 30 20 38.4 11.6 30Z" fill="#0b6b3a"/>'
         . '<path d="M30 11.6 38.4 20 30 28.4 21.6 20Z" fill="#c9973f"/></svg>';
}

// Small line icons used next to links and buttons (inline SVG, no image files needed)
function icon($name) {
    $paths = [
        'home'   => '<path d="M3 11 12 4l9 7"/><path d="M5 10v10h14V10"/>',
        'list'   => '<path d="M8 6h13M8 12h13M8 18h13"/><path d="M3.5 6h.01M3.5 12h.01M3.5 18h.01"/>',
        'store'  => '<path d="M3 9 5 4h14l2 5"/><path d="M3 9h18v2a3 3 0 0 1-6 0 3 3 0 0 1-6 0 3 3 0 0 1-6 0Z"/><path d="M5 13v7h14v-7"/>',
        'plus'   => '<path d="M12 5v14M5 12h14"/>',
        'user'   => '<circle cx="12" cy="8" r="4"/><path d="M4 21c1.5-4 4.5-6 8-6s6.5 2 8 6"/>',
        'logout' => '<path d="M15 4h4v16h-4"/><path d="M10 8l-4 4 4 4M6 12h11"/>',
        'shield' => '<path d="M12 3 4 6v6c0 4.5 3.4 8 8 9 4.6-1 8-4.5 8-9V6Z"/><path d="m9 12 2 2 4-4"/>',
        'globe'  => '<circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3c3 3.5 3 14.5 0 18M12 3c-3 3.5-3 14.5 0 18"/>',
        'arrow'  => '<path d="M5 12h14M13 6l6 6-6 6"/>',
        'pin'    => '<path d="M12 21s-7-6.2-7-12a7 7 0 0 1 14 0c0 5.8-7 12-7 12Z"/><circle cx="12" cy="9" r="2.5"/>',
        'clock'  => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
        'edit'   => '<path d="M4 20h4L19 9l-4-4L4 16Z"/>',
        'trash'  => '<path d="M4 7h16M9 7V4h6v3M6 7l1 13h10l1-13"/>',
        'check'  => '<path d="m5 12 5 5 9-10"/>',
        'login'  => '<path d="M9 4H5v16h4"/><path d="M14 8l4 4-4 4M18 12H8"/>',
        'search' => '<circle cx="11" cy="11" r="7"/><path d="m20 20-4-4"/>',
    ];
    return '<svg class="ic ic-' . $name . '" viewBox="0 0 24 24" aria-hidden="true">' . ($paths[$name] ?? '') . '</svg>';
}
