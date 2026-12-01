<?php
// Auditoria de SEO (roda pela tarefa agendada): php seo_audit.php -> _blog/seo-audit.txt
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
@set_time_limit(900);
const BASE = 'https://maxd20.com.br';
function get($u) { $ch = curl_init($u); curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 25, CURLOPT_USERAGENT => 'Mozilla/5.0 (compatible; Googlebot/2.1; +http://www.google.com/bot.html)']); $t = microtime(true); $b = (string)curl_exec($ch); $r = [curl_getinfo($ch, CURLINFO_HTTP_CODE), $b, (int)((microtime(true) - $t) * 1000)]; curl_close($ch); return $r; }
[$c, $sm] = get(BASE . '/sitemap.xml');
preg_match_all('#<loc>(.*?)</loc>#', $sm, $m);
$urls = array_unique(array_map(fn($u) => html_entity_decode($u), $m[1]));
$out = ['Auditoria SEO ' . date('c') . ' · URLs no sitemap: ' . count($urls), ''];
[$c, $rb] = get(BASE . '/robots.txt'); $out[] = "robots.txt ($c):\n" . trim($rb); $out[] = '';
$titles = []; $descs = []; $prob = [];
foreach ($urls as $u) {
  [$code, $b, $ms] = get($u);
  $p = parse_url($u, PHP_URL_PATH) ?: '/';
  preg_match('#<title>(.*?)</title>#s', $b, $t); $title = trim(html_entity_decode($t[1] ?? ''));
  preg_match('#<meta name="description" content="([^"]*)"#', $b, $d); $desc = html_entity_decode($d[1] ?? '');
  preg_match('#<link rel="canonical" href="([^"]*)"#', $b, $cn); $can = $cn[1] ?? '';
  $h1 = preg_match_all('#<h1[\s>]#i', $b);
  preg_match_all('#<img\b[^>]*>#i', $b, $imgs); $semAlt = 0; foreach ($imgs[0] as $i) if (!preg_match('#\salt="[^"]+"#', $i) && !preg_match('#alt=""#', $i)) $semAlt++;
  preg_match_all('#"@type":\s*"([A-Za-z]+)"#', $b, $ty); $types = implode(',', array_unique($ty[1]));
  $og = preg_match('#property="og:image"#', $b) ? 'og' : '';
  $noindex = preg_match('#name="robots" content="[^"]*noindex#', $b) ? ' NOINDEX' : '';
  $words = str_word_count(strip_tags(preg_replace('#<(script|style)\b.*?</\1>#si', '', $b)));
  $issues = [];
  if ($code !== 200) $issues[] = "status $code";
  if (!$title) $issues[] = 'sem title'; elseif (mb_strlen($title) > 65) $issues[] = 'title longo (' . mb_strlen($title) . ')'; elseif (mb_strlen($title) < 25) $issues[] = 'title curto';
  if (!$desc) $issues[] = 'sem description'; elseif (mb_strlen($desc) > 165) $issues[] = 'description longa (' . mb_strlen($desc) . ')'; elseif (mb_strlen($desc) < 70) $issues[] = 'description curta';
  if (!$can) $issues[] = 'sem canonical'; elseif (rtrim($can, '/') !== rtrim($u, '/')) $issues[] = "canonical diferente ($can)";
  if ($h1 !== 1) $issues[] = "h1=$h1";
  if ($semAlt) $issues[] = "$semAlt img sem alt";
  if (!$og) $issues[] = 'sem og:image';
  if ($noindex) $issues[] = 'noindex';
  if ($ms > 1500) $issues[] = "lento {$ms}ms";
  $titles[$title][] = $p; $descs[$desc][] = $p;
  $out[] = sprintf("%d %4dms %-70s | %s | words=%d | schema=%s%s", $code, $ms, $p, mb_substr($title, 0, 60), $words, $types, $issues ? "\n      ⚠ " . implode(' · ', $issues) : '');
  if ($issues) $prob[$p] = $issues;
}
$out[] = ''; $out[] = '== DUPLICADOS ==';
foreach ($titles as $t => $ps) if (count($ps) > 1) $out[] = "title repetido em " . implode(', ', $ps) . ": $t";
foreach ($descs as $d => $ps) if (count($ps) > 1 && $d) $out[] = "description repetida em " . implode(', ', $ps);
// páginas que não estão no sitemap mas deveriam
$out[] = ''; $out[] = '== RESUMO ==';
$out[] = 'URLs com algum aviso: ' . count($prob) . ' de ' . count($urls);
$cnt = []; foreach ($prob as $is) foreach ($is as $i) { $k = preg_replace('/\s*\(.*\)|\d+ms|\d+ /', '', $i); $cnt[$k] = ($cnt[$k] ?? 0) + 1; }
arsort($cnt); foreach ($cnt as $k => $n) $out[] = "  $n × $k";
file_put_contents(dirname(__DIR__) . '/_blog/seo-audit.txt', implode("\n", $out) . "\n");
