<?php
// Diagnóstico (CLI): links do cabeçalho/rodapé e páginas herdadas -> _blog/diag.txt
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
$R = dirname(__DIR__); $o = [];
foreach (['assets/loja.js', 'index.html', 'api/produto_page.php', '.htaccess', 'sitemap.php', 'api/sitemap.php'] as $f) {
  if (!is_file("$R/$f")) { $o[] = "## $f (não existe)"; continue; }
  $o[] = "## $f";
  foreach (file("$R/$f") as $i => $l) if (preg_match('#/(ajuda|rotina|para|busca|quiz|colageno|promocao)\b|buscaQ|necessidade|RewriteRule#', $l)) $o[] = ($i + 1) . ': ' . mb_substr(trim($l), 0, 260);
}
$o[] = '## pastas na raiz'; foreach (scandir($R) as $d) if ($d[0] !== '.' && is_dir("$R/$d")) $o[] = $d;
file_put_contents("$R/_blog/diag.txt", implode("\n", $o) . "\n");
