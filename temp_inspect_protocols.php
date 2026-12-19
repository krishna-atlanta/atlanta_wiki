<?php
$pdo = new PDO('mysql:host=localhost;dbname=atlanta_local_db', 'root', '', [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
]);

echo "=== CHECKING WIKI CATEGORY 2 (TECHNICAL MANUAL) ARTICLES ===" . PHP_EOL;
$cat2Articles = $pdo->query("
    SELECT wc.id, wc.pid, wc.wiki_category, wc.wiki_subcategory, wc.title, wc.slug, p.pro_name, ws.subcategory
    FROM wiki_content wc
    JOIN products p ON p.id = wc.pid
    LEFT JOIN wiki_subcategory ws ON ws.id = wc.wiki_subcategory
    WHERE wc.wiki_category = 2 AND wc.status = 1
    ORDER BY wc.pid ASC, wc.id ASC
")->fetchAll();
echo "Found " . count($cat2Articles) . " articles in Wiki Category 2 (Technical Manual):" . PHP_EOL;
foreach (array_slice($cat2Articles, 0, 30) as $a) {
    echo "  [Prod #{$a['pid']} {$a['pro_name']}] Subcat: {$a['subcategory']} | Title: {$a['title']} | Slug: {$a['slug']}" . PHP_EOL;
}

echo PHP_EOL . "=== CHECKING SUBCATEGORIES FOR WIKI CATEGORY 2 ===" . PHP_EOL;
$cat2Subs = $pdo->query("
    SELECT ws.id, ws.pid, ws.subcategory, p.pro_name
    FROM wiki_subcategory ws
    JOIN products p ON p.id = ws.pid
    WHERE ws.wiki_category = 2 AND ws.status = 1
    ORDER BY ws.pid ASC
")->fetchAll();
echo "Found " . count($cat2Subs) . " subcategories in Category 2:" . PHP_EOL;
foreach ($cat2Subs as $s) {
    echo "  [Prod #{$s['pid']} {$s['pro_name']}] Subcategory: {$s['subcategory']}" . PHP_EOL;
}
