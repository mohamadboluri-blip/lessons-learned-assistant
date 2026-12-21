<?php
/* Lessons-learned assistant: one-time setup. Creates the tables and the two keys.
   After the first successful run it refuses to run again and shows no keys. */
declare(strict_types=1);
require __DIR__ . '/lib.php';
header('Content-Type: text/html; charset=utf-8');
header('X-Robots-Tag: noindex');
$h = fn($s) => htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
$out = ''; $ok = false;
try {
  $db = llt_db();
  foreach (llt_tables() as $q) $db->exec($q);
  if (llt_meta('team_key') !== null) {
    $out = '<p>نصب قبلاً انجام شده است. برای امنیت، کلیدها دوباره نشان داده نمی‌شوند.</p><p>اگر کلید مدیر را گم کرده‌اید، در cPanel وارد phpMyAdmin شوید و ردیف <code>admin_hash</code> را از جدول <code>llt_meta</code> پاک کنید؛ بعد همین صفحه را دوباره باز کنید تا فقط کلید مدیر تازه ساخته شود.</p>';
    if (llt_meta('admin_hash') === null) {
      $ak = llt_key(24); llt_set_meta('admin_hash', hash('sha256', $ak));
      $out = '<p>کلید مدیر تازه ساخته شد:</p><p class="k">' . $h($ak) . '</p><p>آن را جایی امن نگه دارید.</p>';
    }
  } else {
    $tk = llt_key(10); $ak = llt_key(24);
    $db->beginTransaction();
    llt_set_meta('rev', '0'); llt_set_meta('schema', (string)LLT_SCHEMA);
    llt_set_meta('team_key', $tk); llt_set_meta('admin_hash', hash('sha256', $ak));
    llt_set_meta('installed', (string)time());
    $db->commit();
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    $dir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
    $base = ($https ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . $dir . '/';
    $link = $base . '?pilot=1&k=' . $tk;
    $ok = true;
    $out = '<p class="good">نصب با موفقیت انجام شد.</p>'
      . '<h2>۱. لینک پایلوت برای همکاران</h2><p>این لینک را برای هر نفر بفرستید. کلید تیم داخل آن است و بدون آن کسی نمی‌تواند درس‌ها را ببیند یا چیزی ثبت کند.</p><p class="k">' . $h($link) . '</p>'
      . '<h2>۲. کلید مدیر (فقط برای شما)</h2><p>در برنامه، بخش مدیر › «سرور» این کلید را یک بار وارد کنید تا بتوانید گزارش‌ها را بگیرید، درس هر کسی را ویرایش یا حذف کنید و نسخه‌ی پشتیبان کامل بگیرید. به کسی ندهید.</p><p class="k">' . $h($ak) . '</p>'
      . '<p class="warn">این صفحه فقط همین یک بار این کلیدها را نشان می‌دهد. همین حالا هر دو را جایی امن یادداشت کنید.</p>';
  }
} catch (Throwable $e) {
  $out = '<p class="bad">اتصال به دیتابیس برقرار نشد. نام دیتابیس، نام کاربر و رمز را در فایل <code>config.php</code> بررسی کنید و مطمئن شوید کاربر به دیتابیس اضافه شده و همه‌ی دسترسی‌ها (ALL PRIVILEGES) را دارد.</p><p dir="ltr"><small>' . $h(get_class($e)) . '</small></p>';
}
?><!doctype html><html lang="fa" dir="rtl"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>نصب سرور دستیار درس‌آموخته‌ها</title>
<style>body{font-family:Tahoma,Vazirmatn,sans-serif;max-width:720px;margin:40px auto;padding:0 16px;line-height:1.9;color:#1b2430}h1{font-size:22px}h2{font-size:17px;margin-top:26px}.k{direction:ltr;text-align:left;font:15px/1.6 monospace;background:#eef4fc;border:1px solid #b8cfee;border-radius:8px;padding:10px 12px;word-break:break-all;user-select:all}.good{color:#1a7f37;font-weight:bold}.bad{color:#b42318}.warn{background:#fff4e5;border:1px solid #f0c27a;border-radius:8px;padding:10px 12px}code{background:#f1f1f1;padding:1px 4px;border-radius:4px}</style></head>
<body><h1>نصب سرور دستیار درس‌آموخته‌ها</h1><?= $out ?></body></html>
