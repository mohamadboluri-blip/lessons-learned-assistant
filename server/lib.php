<?php
/* Lessons-learned assistant: shared server code. © Mohamadboluri, all rights reserved. */
declare(strict_types=1);
const LLT_SCHEMA = 1;

function llt_cfg(): array {
  $f = __DIR__ . '/config.php';
  if (!is_file($f)) throw new RuntimeException('config.php is missing');
  $c = require $f;
  if (getenv('LLT_DSN')) $c['dsn'] = getenv('LLT_DSN');           // used only by local tests
  return $c;
}

function llt_db(): PDO {
  static $db = null;
  if ($db) return $db;
  $c = llt_cfg();
  $dsn = $c['dsn'] ?? ('mysql:host=' . $c['db_host'] . ';dbname=' . $c['db_name'] . ';charset=utf8mb4');
  $db = new PDO($dsn, $c['db_user'] ?? null, $c['db_pass'] ?? null, [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
  ]);
  return $db;
}

function llt_is_sqlite(): bool { return llt_db()->getAttribute(PDO::ATTR_DRIVER_NAME) === 'sqlite'; }

function llt_tables(): array {
  $e = llt_is_sqlite() ? '' : ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';
  return [
    "CREATE TABLE IF NOT EXISTS llt_meta (k VARCHAR(40) NOT NULL PRIMARY KEY, v TEXT NOT NULL)$e",
    "CREATE TABLE IF NOT EXISTS llt_lessons (id VARCHAR(64) NOT NULL PRIMARY KEY, pid VARCHAR(64) NOT NULL, data MEDIUMTEXT NOT NULL, deleted TINYINT NOT NULL DEFAULT 0, rev BIGINT NOT NULL, updated BIGINT NOT NULL)$e",
    "CREATE TABLE IF NOT EXISTS llt_comments (id VARCHAR(64) NOT NULL PRIMARY KEY, item VARCHAR(64) NOT NULL, pid VARCHAR(64) NOT NULL, data TEXT NOT NULL, deleted TINYINT NOT NULL DEFAULT 0, rev BIGINT NOT NULL)$e",
    "CREATE TABLE IF NOT EXISTS llt_likes (item VARCHAR(64) NOT NULL, pid VARCHAR(64) NOT NULL, name VARCHAR(120) NOT NULL, lk TINYINT NOT NULL, rev BIGINT NOT NULL, PRIMARY KEY (item, pid))$e",
    "CREATE TABLE IF NOT EXISTS llt_counts (item VARCHAR(64) NOT NULL PRIMARY KEY, h INT NOT NULL DEFAULT 0, v INT NOT NULL DEFAULT 0, u INT NOT NULL DEFAULT 0, d INT NOT NULL DEFAULT 0, rev BIGINT NOT NULL)$e",
    "CREATE TABLE IF NOT EXISTS llt_reports (pid VARCHAR(64) NOT NULL PRIMARY KEY, name VARCHAR(120) NOT NULL, data MEDIUMTEXT NOT NULL, rev BIGINT NOT NULL, updated BIGINT NOT NULL)$e",
  ];
}

function llt_meta(string $k): ?string {
  $s = llt_db()->prepare('SELECT v FROM llt_meta WHERE k=?'); $s->execute([$k]);
  $v = $s->fetchColumn(); return $v === false ? null : (string)$v;
}
function llt_set_meta(string $k, string $v): void {
  $db = llt_db();
  $s = $db->prepare('UPDATE llt_meta SET v=? WHERE k=?'); $s->execute([$v, $k]);
  if (!$s->rowCount() && llt_meta($k) === null) $db->prepare('INSERT INTO llt_meta (k,v) VALUES (?,?)')->execute([$k, $v]);
}

/* one increasing number for every change, so a client asks only for what is new */
function llt_next_rev(): int {
  $db = llt_db();
  if (!llt_is_sqlite()) { $s = $db->query("SELECT v FROM llt_meta WHERE k='rev' FOR UPDATE"); $r = (int)$s->fetchColumn(); }
  else $r = (int)llt_meta('rev');
  $r++; llt_set_meta('rev', (string)$r); return $r;
}

function llt_key(int $n): string {
  $a = 'abcdefghjkmnpqrstuvwxyz23456789'; $o = '';
  for ($i = 0; $i < $n; $i++) $o .= $a[random_int(0, strlen($a) - 1)];
  return $o;
}

function llt_s($v, int $max = 200): string {
  $v = is_scalar($v) ? (string)$v : '';
  return mb_substr($v, 0, $max, 'UTF-8');
}
