<?php
/** Import verified ingredient data without replacing an editor's existing list. */
if (PHP_SAPI !== 'cli') exit;
require dirname(__DIR__) . '/wp-load.php';
$data = json_decode(file_get_contents(dirname(__DIR__) . '/data/product-inci-verified.json'), true, 512, JSON_THROW_ON_ERROR);
foreach ($data['skus'] as $sku) {
    $product = wc_get_product(wc_get_product_id_by_sku($sku));
    if (!$product) throw new RuntimeException('Missing product SKU ' . $sku);
    $existing = (string) $product->get_meta('_kleer_inci_list');
    if ($existing !== '' && $existing !== $data['inci']) throw new RuntimeException('Existing INCI differs; review SKU ' . $sku);
    $product->update_meta_data('_kleer_inci_list', $data['inci']);
    $product->update_meta_data('_kleer_inci_source', $data['source']);
    $product->update_meta_data('_kleer_inci_verified_on', $data['verified_on']);
    $product->save();
    echo $sku . ' ' . get_permalink($product->get_id()) . PHP_EOL;
}
