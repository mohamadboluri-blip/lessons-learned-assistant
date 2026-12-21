<?php
/* Lessons-learned assistant: sync API. © Mohamadboluri, all rights reserved.
   Every call needs the team key (header X-Team). Admin calls also need the admin key (X-Admin).
   GET  ?a=ping            -> is the server installed
   GET  ?a=pull&since=REV  -> everything changed after REV
   POST ?a=push            -> the client's own changes (JSON body)
   GET  ?a=reports         -> all pilot reports (admin)
   GET  ?a=export          -> full backup (admin) */
declare(strict_types=1);
require __DIR__ . '/lib.php';

header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Headers: Content-Type, X-Team, X-Pid, X-Admin');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Max-Age: 86400');
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') { http_response_code(204); exit; }
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Robots-Tag: noindex');

function out(array $d, int $code = 200): void { http_response_code($code); echo json_encode($d, JSON_UNESCAPED_UNICODE); exit; }
function hdr(string $n): string { $k = 'HTTP_' . strtoupper(str_replace('-', '_', $n)); return trim((string)($_SERVER[$k] ?? '')); }

$a = (string)($_GET['a'] ?? '');
try {
  $db = llt_db();
  try { $team = llt_meta('team_key'); } catch (PDOException $e) { $team = null; }
  if ($team === null) out(['ok' => false, 'err' => 'not_installed'], 503);
  if ($a === 'ping' && hdr('X-Team') === '') out(['ok' => true, 'app' => 'llt']);
  if (!hash_equals($team, hdr('X-Team'))) out(['ok' => false, 'err' => 'team_key'], 403);
  $pid = preg_replace('/[^a-f0-9]/', '', strtolower(hdr('X-Pid')));
  $pid = substr((string)$pid, 0, 64);
  $ah = llt_meta('admin_hash');
  $admin = hdr('X-Admin') !== '' && $ah !== null && hash_equals($ah, hash('sha256', hdr('X-Admin')));

  if ($a === 'ping') out(['ok' => true, 'app' => 'llt', 'admin' => $admin, 'rev' => (int)llt_meta('rev')]);

  if ($a === 'pull') {
    $since = max(0, (int)($_GET['since'] ?? 0));
    $q = function (string $sql) use ($db, $since) { $s = $db->prepare($sql); $s->execute([$since]); return $s->fetchAll(); };
    $L = array_map(fn($r) => ['id' => $r['id'], 'pid' => $r['pid'], 'del' => (int)$r['deleted'], 'data' => $r['deleted'] ? null : json_decode($r['data'], true)],
      $q('SELECT id,pid,data,deleted FROM llt_lessons WHERE rev>? ORDER BY rev'));
    $C = array_map(fn($r) => ['id' => $r['id'], 'item' => $r['item'], 'del' => (int)$r['deleted'], 'data' => $r['deleted'] ? null : json_decode($r['data'], true)],
      $q('SELECT id,item,data,deleted FROM llt_comments WHERE rev>? ORDER BY rev'));
    $K = array_map(fn($r) => ['item' => $r['item'], 'pid' => $r['pid'], 'name' => $r['name'], 'on' => (int)$r['lk']],
      $q('SELECT item,pid,name,lk FROM llt_likes WHERE rev>? ORDER BY rev'));
    $N = array_map(fn($r) => ['item' => $r['item'], 'h' => (int)$r['h'], 'v' => (int)$r['v'], 'u' => (int)$r['u'], 'd' => (int)$r['d']],
      $q('SELECT item,h,v,u,d FROM llt_counts WHERE rev>? ORDER BY rev'));
    out(['ok' => true, 'rev' => (int)llt_meta('rev'), 'lessons' => $L, 'comments' => $C, 'likes' => $K, 'counts' => $N]);
  }

  if ($a === 'push') {
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') out(['ok' => false, 'err' => 'method'], 405);
    $raw = file_get_contents('php://input', false, null, 0, 3000000);
    $in = json_decode((string)$raw, true);
    if (!is_array($in)) out(['ok' => false, 'err' => 'body'], 400);
    if ($pid === '' && !$admin) out(['ok' => false, 'err' => 'profile'], 400);
    $rej = []; $now = (int)round(microtime(true) * 1000);
    $db->beginTransaction();
    $rev = llt_next_rev();

    $get = $db->prepare('SELECT pid FROM llt_lessons WHERE id=?');
    foreach (array_slice((array)($in['lessons'] ?? []), 0, 300) as $x) {
      $id = llt_s($x['id'] ?? '', 64); if ($id === '' || $id[0] === 's') continue;   // library lessons are not stored
      $get->execute([$id]); $own = $get->fetchColumn();
      if ($own !== false && $own !== $pid && !$admin) { $rej[] = $id; continue; }
      $del = !empty($x['del']) ? 1 : 0;
      $data = $del ? '{}' : json_encode(is_array($x['data'] ?? null) ? $x['data'] : [], JSON_UNESCAPED_UNICODE);
      if (strlen($data) > 200000) { $rej[] = $id; continue; }
      if ($own === false) $db->prepare('INSERT INTO llt_lessons (id,pid,data,deleted,rev,updated) VALUES (?,?,?,?,?,?)')->execute([$id, $pid, $data, $del, $rev, $now]);
      else $db->prepare('UPDATE llt_lessons SET data=?,deleted=?,rev=?,updated=? WHERE id=?')->execute([$data, $del, $rev, $now, $id]);
    }

    $getc = $db->prepare('SELECT pid FROM llt_comments WHERE id=?');
    foreach (array_slice((array)($in['comments'] ?? []), 0, 500) as $x) {
      $id = llt_s($x['id'] ?? '', 64); $item = llt_s($x['item'] ?? '', 64); if ($id === '' || $item === '') continue;
      $getc->execute([$id]); $own = $getc->fetchColumn();
      if ($own !== false && $own !== $pid && !$admin) { $rej[] = $id; continue; }
      $del = !empty($x['del']) ? 1 : 0;
      $d = $del ? '{}' : json_encode(['id' => $id, 'by' => llt_s($x['by'] ?? '', 120), 'unit' => llt_s($x['unit'] ?? '', 200), 'text' => llt_s($x['text'] ?? '', 4000), 'ts' => (int)($x['ts'] ?? 0)], JSON_UNESCAPED_UNICODE);
      if ($own === false) $db->prepare('INSERT INTO llt_comments (id,item,pid,data,deleted,rev) VALUES (?,?,?,?,?,?)')->execute([$id, $item, $pid, $d, $del, $rev]);
      else $db->prepare('UPDATE llt_comments SET data=?,deleted=?,rev=? WHERE id=?')->execute([$d, $del, $rev, $id]);
    }

    if ($pid !== '') {
      $getk = $db->prepare('SELECT lk FROM llt_likes WHERE item=? AND pid=?');
      foreach (array_slice((array)($in['likes'] ?? []), 0, 500) as $x) {
        $item = llt_s($x['item'] ?? '', 64); if ($item === '') continue;
        $on = !empty($x['on']) ? 1 : 0; $name = llt_s($x['name'] ?? '', 120);
        $getk->execute([$item, $pid]);
        if ($getk->fetchColumn() === false) $db->prepare('INSERT INTO llt_likes (item,pid,name,lk,rev) VALUES (?,?,?,?,?)')->execute([$item, $pid, $name, $on, $rev]);
        else $db->prepare('UPDATE llt_likes SET name=?,lk=?,rev=? WHERE item=? AND pid=?')->execute([$name, $on, $rev, $item, $pid]);
      }
    }

    $getn = $db->prepare('SELECT item FROM llt_counts WHERE item=?');
    foreach (array_slice((array)($in['counts'] ?? []), 0, 1000) as $x) {
      $item = llt_s($x['item'] ?? '', 64); if ($item === '') continue;
      $c = array_map(fn($k) => max(0, min(1000, (int)($x[$k] ?? 0))), ['h' => 'h', 'v' => 'v', 'u' => 'u', 'd' => 'd']);
      if (!array_sum($c)) continue;
      $getn->execute([$item]);
      if ($getn->fetchColumn() === false) $db->prepare('INSERT INTO llt_counts (item,h,v,u,d,rev) VALUES (?,?,?,?,?,?)')->execute([$item, $c['h'], $c['v'], $c['u'], $c['d'], $rev]);
      else $db->prepare('UPDATE llt_counts SET h=h+?,v=v+?,u=u+?,d=d+?,rev=? WHERE item=?')->execute([$c['h'], $c['v'], $c['u'], $c['d'], $rev, $item]);
    }

    if ($pid !== '' && is_array($in['report'] ?? null)) {
      $r = $in['report']; $name = llt_s($r['participant']['name'] ?? '', 120);
      $d = json_encode($r, JSON_UNESCAPED_UNICODE);
      if ($name !== '' && strlen($d) < 2500000) {
        $s = $db->prepare('UPDATE llt_reports SET name=?,data=?,rev=?,updated=? WHERE pid=?'); $s->execute([$name, $d, $rev, $now, $pid]);
        if (!$s->rowCount()) { $e = $db->prepare('SELECT pid FROM llt_reports WHERE pid=?'); $e->execute([$pid]);
          if ($e->fetchColumn() === false) $db->prepare('INSERT INTO llt_reports (pid,name,data,rev,updated) VALUES (?,?,?,?,?)')->execute([$pid, $name, $d, $rev, $now]); }
      }
    }
    $db->commit();
    out(['ok' => true, 'rev' => $rev, 'rejected' => $rej]);
  }

  if ($a === 'reports' || $a === 'export') {
    if (!$admin) out(['ok' => false, 'err' => 'admin_key'], 403);
    $R = array_map(fn($r) => json_decode($r['data'], true), $db->query('SELECT data FROM llt_reports ORDER BY updated')->fetchAll());
    if ($a === 'reports') out(['ok' => true, 'reports' => $R]);
    $all = fn($t) => $db->query("SELECT * FROM $t")->fetchAll();
    out(['ok' => true, 'kind' => 'llt-server-backup', 'exported' => gmdate('c'), 'rev' => (int)llt_meta('rev'),
      'lessons' => $all('llt_lessons'), 'comments' => $all('llt_comments'), 'likes' => $all('llt_likes'), 'counts' => $all('llt_counts'), 'reports' => $R]);
  }
  out(['ok' => false, 'err' => 'action'], 400);
} catch (Throwable $e) {
  if (isset($db) && $db->inTransaction()) $db->rollBack();
  error_log('llt api: ' . $e->getMessage());
  out(['ok' => false, 'err' => 'server'], 500);
}
