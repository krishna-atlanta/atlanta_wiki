<?php
$pdo = new PDO('mysql:host=localhost;dbname=atlanta_local_db', 'root', '', [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
]);

echo "=== RECORD COUNTS BEFORE ===" . PHP_EOL;
$tables = ['wiki_category', 'wiki_subcategory', 'wiki_content', 'products', 'product_categories', 'pro_image'];
foreach ($tables as $t) {
    $c = (int) $pdo->query("SELECT COUNT(*) FROM `$t`")->fetchColumn();
    echo "$t: $c" . PHP_EOL;
}

echo PHP_EOL . "=== DESCRIBE PRO_IMAGE ===" . PHP_EOL;
print_r($pdo->query("DESCRIBE pro_image")->fetchAll());

echo PHP_EOL . "=== WIKI CONTENT STATUS BREAKDOWN ===" . PHP_EOL;
$statusRows = $pdo->query("SELECT status, COUNT(*) as cnt FROM wiki_content GROUP BY status")->fetchAll();
foreach ($statusRows as $r) {
    echo "Status " . ($r['status'] ?? 'NULL') . ": " . $r['cnt'] . PHP_EOL;
}

echo PHP_EOL . "=== AUDITING PRODUCT IMAGES ===" . PHP_EOL;
$products = $pdo->query("SELECT id, pro_name, image FROM products")->fetchAll();
$missingProductImg = 0;
$validProductImg = 0;
$nullProductImg = 0;
$prodImagesDir = __DIR__ . '/public/assets/images/products/';

foreach ($products as $p) {
    $img = trim((string)$p['image']);
    if ($img === '' || strtolower($img) === 'null') {
        $nullProductImg++;
    } else {
        $path = $prodImagesDir . $img;
        if (file_exists($path)) {
            $validProductImg++;
        } else {
            $missingProductImg++;
            echo "Missing product image for #{$p['id']} ({$p['pro_name']}): $img" . PHP_EOL;
        }
    }
}
echo "Products total: " . count($products) . " | Valid: $validProductImg | Missing: $missingProductImg | Null/Empty: $nullProductImg" . PHP_EOL;

echo PHP_EOL . "=== AUDITING PRO_IMAGE ===" . PHP_EOL;
// Let's inspect columns first
$cols = array_column($pdo->query("DESCRIBE pro_image")->fetchAll(), 'Field');
$proImages = $pdo->query("SELECT * FROM pro_image")->fetchAll();
$validProImg = 0;
$missingProImg = 0;
foreach ($proImages as $pi) {
    $img = trim((string)($pi['pro_img'] ?? $pi['image'] ?? ''));
    $path = $prodImagesDir . $img;
    if (file_exists($path)) {
        $validProImg++;
    } else {
        $missingProImg++;
        echo "Missing pro_image #{$pi['id']}: $img" . PHP_EOL;
    }
}
echo "Pro_image total: " . count($proImages) . " | Valid: $validProImg | Missing: $missingProImg" . PHP_EOL;

echo PHP_EOL . "=== AUDITING PRODUCT CATEGORY IMAGES ===" . PHP_EOL;
$catImagesDir = __DIR__ . '/public/assets/images/product_category/';
$cats = $pdo->query("SELECT id, name, features_img FROM product_categories")->fetchAll();
$validCatImg = 0;
$missingCatImg = 0;
foreach ($cats as $c) {
    $img = trim((string)$c['features_img']);
    $path = $catImagesDir . $img;
    if (file_exists($path)) {
        $validCatImg++;
        echo "Category #{$c['id']} ({$c['name']}): $img (FOUND)" . PHP_EOL;
    } else {
        $missingCatImg++;
        echo "Category #{$c['id']} ({$c['name']}): $img (MISSING at $path)" . PHP_EOL;
    }
}
echo "Categories total: " . count($cats) . " | Valid: $validCatImg | Missing: $missingCatImg" . PHP_EOL;

echo PHP_EOL . "=== POTENTIALLY UNUSED/ORPHANED FILES IN PRODUCT IMAGES DIR ===" . PHP_EOL;
$allProdFiles = is_dir($prodImagesDir) ? scandir($prodImagesDir) : [];
$referencedProdFiles = [];
foreach ($products as $p) {
    if (!empty($p['image']) && strtolower(trim($p['image'])) !== 'null') {
        $referencedProdFiles[strtolower(trim($p['image']))] = true;
    }
}
foreach ($proImages as $pi) {
    $img = trim((string)($pi['pro_img'] ?? $pi['image'] ?? ''));
    if (!empty($img)) {
        $referencedProdFiles[strtolower($img)] = true;
    }
}

$orphanedCount = 0;
foreach ($allProdFiles as $f) {
    if ($f === '.' || $f === '..') continue;
    if (!isset($referencedProdFiles[strtolower($f)])) {
        $orphanedCount++;
    }
}
echo "Files in products dir: " . (count($allProdFiles) - 2) . " | Referenced: " . count($referencedProdFiles) . " | Unreferenced/Orphaned: $orphanedCount" . PHP_EOL;

echo PHP_EOL . "=== POTENTIALLY UNUSED/ORPHANED FILES IN CATEGORY IMAGES DIR ===" . PHP_EOL;
$allCatFiles = is_dir($catImagesDir) ? scandir($catImagesDir) : [];
$referencedCatFiles = [];
foreach ($cats as $c) {
    if (!empty($c['features_img'])) {
        $referencedCatFiles[strtolower(trim($c['features_img']))] = true;
    }
}
$catOrphanedCount = 0;
foreach ($allCatFiles as $f) {
    if ($f === '.' || $f === '..') continue;
    if (!isset($referencedCatFiles[strtolower($f)])) {
        $catOrphanedCount++;
    }
}
echo "Files in category dir: " . (count($allCatFiles) - 2) . " | Referenced: " . count($referencedCatFiles) . " | Unreferenced/Orphaned: $catOrphanedCount" . PHP_EOL;
