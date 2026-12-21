<?php
/** Import verified ingredient data without replacing an editor's existing list. */
if (PHP_SAPI !== 'cli') exit;
require dirname(__DIR__) . '/wp-load.php';
$data = json_decode(file_get_contents(dirname(__DIR__) . '/data/product-inci-verified.json'), true, 512, JSON_THROW_ON_ERROR);
$entries = [];
if (isset($data['skus'], $data['inci'])) {
    $entries[] = $data;
}
foreach (($data['entries'] ?? []) as $entry) {
    if (!is_array($entry)) throw new RuntimeException('Invalid INCI entry');
    $entries[] = $entry;
}
foreach ($entries as $entry) {
    $source = (string) ($entry['source'] ?? '');
    $verifiedOn = (string) ($entry['verified_on'] ?? '');
    $inci = (string) ($entry['inci'] ?? '');
    if ($source === '' || $inci === '') throw new RuntimeException('INCI entry requires source and inci');
    foreach ($entry['skus'] as $sku) {
        $product = wc_get_product(wc_get_product_id_by_sku($sku));
        if (!$product) throw new RuntimeException('Missing product SKU ' . $sku);
        $existing = (string) $product->get_meta('_kleer_inci_list');
        if ($existing !== '' && $existing !== $inci) throw new RuntimeException('Existing INCI differs; review SKU ' . $sku);
        $product->update_meta_data('_kleer_inci_list', $inci);
        $product->update_meta_data('_kleer_inci_source', $source);
        $product->update_meta_data('_kleer_inci_verified_on', $verifiedOn);
        $product->save();
        echo $sku . ' ' . get_permalink($product->get_id()) . PHP_EOL;
    }
}
