<?php
declare(strict_types=1);

/**
 * Công bố tối thiểu 16 SKU bổ sung (nguồn: data/woocommerce_500_skus.csv)
 * để phủ đủ 6 bước × 3 mức ngân sách × 5 loại da.
 *
 * Chạy trong container PHP:
 *   docker compose exec -T php php tools/quiz/publish-curated-skus.php [--dry-run]
 *
 * Script idempotent: chỉ cập nhật sản phẩm còn thiếu trạng thái publish/visible/instock
 * hoặc lệch tên/giá/bước routine so với CSV nguồn.
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI only.');
}

$root = dirname(__DIR__, 2);
require $root . '/wp-load.php';

if (!class_exists('WooCommerce')) {
    fwrite(STDERR, "WooCommerce is not active.\n");
    exit(1);
}

$dryRun = in_array('--dry-run', $argv, true);
$csvPath = $root . '/data/woocommerce_500_skus.csv';

if (!is_readable($csvPath)) {
    fwrite(STDERR, "CSV source not found: {$csvPath}\n");
    exit(1);
}

$curatedSkus = [
    'KLR-CAB8D934',
    'KLR-817811E0',
    'KLR-CD6699F6',
    'KLR-CE44681E',
    'KLR-70C126AC',
    'KLR-7079BF51',
    'KLR-AB107E72',
    'KLR-3988BCE3',
    'KLR-5CEB460B',
    'KLR-C64C783B',
    'KLR-53B5FCCF',
    'KLR-3EB7A924',
    'KLR-D1609479',
    'KLR-79793C5B',
    'KLR-AE9D0CD3',
    'KLR-683E29A6',
];

$handle = fopen($csvPath, 'r');
if ($handle === false) {
    fwrite(STDERR, "Unable to open CSV source.\n");
    exit(1);
}

$headers = fgetcsv($handle);
$headers = array_map(static fn($h): string => preg_replace('/^\xEF\xBB\xBF/', '', (string) $h) ?? (string) $h, $headers ?: []);
$csvRows = [];
while (($row = fgetcsv($handle)) !== false) {
    if (count($row) !== count($headers)) {
        continue;
    }
    $data = array_combine($headers, $row);
    $sku = isset($data['SKU']) ? trim((string) $data['SKU']) : '';
    if ($sku !== '' && in_array($sku, $curatedSkus, true)) {
        $csvRows[$sku] = $data;
    }
}
fclose($handle);

$normalizeName = static fn(string $value): string => trim(html_entity_decode($value, ENT_QUOTES | ENT_HTML5, 'UTF-8'));

$updated = 0;
$unchanged = 0;

foreach ($curatedSkus as $sku) {
    if (!isset($csvRows[$sku])) {
        fwrite(STDERR, "SKU not found in CSV source: {$sku}\n");
        exit(1);
    }

    $row = $csvRows[$sku];
    $id = (int) wc_get_product_id_by_sku($sku);
    if ($id <= 0) {
        fwrite(STDERR, "Missing WooCommerce product for SKU: {$sku}. Run tools/import_500_skus.php first.\n");
        exit(1);
    }

    $product = wc_get_product($id);
    if (!$product) {
        fwrite(STDERR, "Unable to load product {$id} ({$sku})\n");
        exit(1);
    }

    $changed = false;

    if ($product->get_status() !== 'publish') {
        $product->set_status('publish');
        $changed = true;
    }
    if ($product->get_catalog_visibility() !== 'visible') {
        $product->set_catalog_visibility('visible');
        $changed = true;
    }
    if ($product->get_stock_status() !== 'instock') {
        $product->set_stock_status('instock');
        $changed = true;
    }

    if ($product->get_manage_stock() && (int) $product->get_stock_quantity() <= 0) {
        $csvStock = (int) ($row['Stock'] ?? 0);
        $product->set_stock_quantity($csvStock > 0 ? $csvStock : 50);
        $changed = true;
    }

    $csvName = trim((string) ($row['Name'] ?? ''));
    if ($csvName !== '' && $normalizeName((string) $product->get_name()) !== $csvName) {
        $product->set_name($csvName);
        $changed = true;
    }

    $csvRegular = trim((string) ($row['Regular price'] ?? ''));
    $csvSale = trim((string) ($row['Sale price'] ?? ''));
    if ($csvRegular !== '' && (float) $product->get_regular_price() !== (float) $csvRegular) {
        $product->set_regular_price($csvRegular);
        $changed = true;
    }
    $expectedSale = ($csvSale !== '' && (float) $csvSale > 0 && (float) $csvSale < (float) $csvRegular) ? $csvSale : '';
    if ((float) $product->get_sale_price() !== (float) $expectedSale) {
        $product->set_sale_price($expectedSale);
        $changed = true;
    }

    $expectedStep = trim((string) ($row['Taxonomy: routine_step'] ?? ''));
    $steps = wp_get_object_terms($id, 'pa_routine_step', ['fields' => 'slugs']);
    $steps = is_array($steps) ? $steps : [];
    $needsStepFix = $expectedStep !== '' && $steps !== [$expectedStep];

    if ($changed || $needsStepFix) {
        if (!$dryRun) {
            $product->save();
            if ($needsStepFix) {
                wp_set_object_terms($id, [$expectedStep], 'pa_routine_step', false);
                $attr_id = wc_attribute_taxonomy_id_by_name('routine_step');
                if ($attr_id > 0) {
                    $product = wc_get_product($id);
                    $attrs = $product->get_attributes();
                    $attr = new WC_Product_Attribute();
                    $attr->set_id($attr_id);
                    $attr->set_name('pa_routine_step');
                    $attr->set_options([$expectedStep]);
                    $attr->set_visible(true);
                    $attr->set_variation(false);
                    $attrs['pa_routine_step'] = $attr;
                    $product->set_attributes($attrs);
                    $product->save();
                }
            }
        }
        $updated++;
        echo ($dryRun ? '[dry-run] would update ' : 'updated ') . "{$sku} (id={$id})\n";
    } else {
        $unchanged++;
    }
}

if (!$dryRun) {
    if (function_exists('wc_update_product_lookup_tables')) {
        wc_update_product_lookup_tables();
    }
    if (function_exists('wc_delete_product_transients')) {
        wc_delete_product_transients();
    }

    if (class_exists(\Kleer\Support\Cache\KleerCache::class)) {
        $cache = \Kleer\Support\Cache\KleerCache::fromEnvironment();
        $cache->flush(\Kleer\Support\Cache\KleerCache::GROUP_PRODUCTS);
        $cache->flush(\Kleer\Support\Cache\KleerCache::GROUP_API);
        $cache->flushRuntime();
    }
}

echo ($dryRun ? '[dry-run] ' : '') . "source=CSV updated={$updated} unchanged={$unchanged} total=" . count($curatedSkus) . "\n";
