<?php
/* Template Name: Trang Chủ KLEER */
get_header();

$shop_url  = function_exists('wc_get_page_permalink') ? wc_get_page_permalink('shop') : home_url('/shop/');
$quiz_url  = home_url('/quiz/');
$theme_uri = get_template_directory_uri();
$routine_labels = ['makeup_remover' => 'Tẩy trang', 'cleanser' => 'Làm sạch', 'toner' => 'Toner', 'serum' => 'Serum', 'treatment' => 'Đặc trị', 'moisturizer' => 'Dưỡng ẩm', 'sunscreen' => 'Chống nắng'];
$skin_labels = ['combination' => 'Da hỗn hợp', 'dry' => 'Da khô', 'normal' => 'Da thường', 'oily' => 'Da dầu', 'sensitive' => 'Da nhạy cảm'];

$cards = [];
if (function_exists('wc_get_products') && class_exists('\\Kleer\\Support\\ProductCardPresenter')) {
    $products = wc_get_products([
        'status'  => 'publish',
        'limit'   => 12,
        'visibility' => 'visible',
        'orderby' => 'meta_value_num',
        'meta_key' => 'total_sales',
        'order'   => 'DESC',
    ]);

    if (is_array($products)) {
        foreach ($products as $product) {
            if ($product instanceof WC_Product) {
                $cards[] = \Kleer\Support\ProductCardPresenter::present($product);
            }
        }
    }
}

/**
 * Render một thẻ sản phẩm Hai Tông Màu chuẩn Apple Store.
 */
$render_card = static function (array $card, string $class = 'rf-recommcard-33') use ($shop_url, $skin_labels, $routine_labels): void {
    $id = (int) ($card['id'] ?? 0);
    $name = (string) ($card['name'] ?? 'Sản phẩm KLEER');
    $permalink = (string) ($card['permalink'] ?? $shop_url);
    $skin_types = array_map('strval', (array) ($card['skinTypes'] ?? []));
    $concern_slugs = array_map('strval', (array) ($card['concernSlugs'] ?? []));
    $step_slug = (string) ($card['stepSlug'] ?? '');
    $price = (float) ($card['price'] ?? 0);
    $price_label = (string) ($card['priceFormatted'] ?? ('Từ ' . number_format($price, 0, ',', '.') . 'đ'));
    $image = (string) ($card['image'] ?? '');
    $is_shelf = $class === 'rf-recommcard-33';
    $eyebrow = $is_shelf ? ($routine_labels[$step_slug] ?? ($card['step'] ?? 'Chăm sóc da')) : ($card['bestsellerTag'] ?? 'CÔNG THỨC NỔI BẬT');
    ?>
    <article
        class="<?php echo esc_attr($class); ?>"
        style="--card-top-bg:<?php echo esc_attr((string) ($card['cardTopBg'] ?? '#d4e6d8')); ?>;--card-bottom-bg:<?php echo esc_attr((string) ($card['cardBottomBg'] ?? '#73957c')); ?>;--card-accent:<?php echo esc_attr((string) ($card['cardAccent'] ?? '#1c4627')); ?>"
        data-product-id="<?php echo esc_attr((string) $id); ?>"
        data-name="<?php echo esc_attr($name); ?>"
        data-price="<?php echo esc_attr((string) $price); ?>"
        data-skin-types="<?php echo esc_attr(implode(' ', $skin_types)); ?>"
        data-step="<?php echo esc_attr($step_slug); ?>"
        data-concern="<?php echo esc_attr(implode(' ', $concern_slugs)); ?>"
    >
        <div class="apple-card__info">
            <span class="apple-card__eyebrow"><?php echo esc_html((string) $eyebrow); ?></span>
            <h3 class="apple-card__title">
                <a href="<?php echo esc_url($permalink); ?>" title="<?php echo esc_attr($name); ?>"><?php echo esc_html($name); ?></a>
            </h3>
            <div class="apple-card__meta-row">
                <span class="apple-card__skin-chip"><?php echo esc_html(strtr((string) ($card['skinLabel'] ?? 'Mọi loại da'), $skin_labels)); ?></span>
                <span class="apple-card__price-top"><?php echo esc_html($price_label); ?></span>
            </div>
            <p class="apple-card__sensory"><?php echo esc_html((string) ($card['sensory'] ?? '')); ?></p>
        </div>
        <div class="apple-card__stage">
            <?php if ($image !== '') : ?>
                <a href="<?php echo esc_url($permalink); ?>"><img class="apple-card__img" src="<?php echo esc_url($image); ?>" alt="<?php echo esc_attr((string) ($card['imageAlt'] ?? $name)); ?>" loading="lazy" decoding="async" width="400" height="400"></a>
            <?php endif; ?>
            <span class="apple-card__inci-pill"><?php echo esc_html((string) ($card['inciBadge'] ?? 'Chiết xuất thực vật')); ?></span>
            <?php if ($id > 0) : ?>
                <button
                    type="button"
                    class="apple-card__circle-btn"
                    data-add-cart="<?php echo esc_attr((string) $id); ?>"
                    aria-label="<?php echo esc_attr(sprintf('Thêm %s vào Routine', $name)); ?>"
                >
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                        <path d="M12 5v14M5 12h14" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                    </svg>
                </button>
            <?php else : ?>
                <a class="apple-card__circle-btn" href="<?php echo esc_url($shop_url); ?>" aria-label="<?php echo esc_attr(sprintf('Xem %s', $name)); ?>">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                        <path d="M12 5v14M5 12h14" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                    </svg>
                </a>
            <?php endif; ?>
        </div>
    </article>
    <?php
};

if ($cards && !array_filter($products, static fn ($p) => (int) $p->get_total_sales() > 0)) {
    $products = wc_get_products(['status' => 'publish', 'limit' => 12, 'visibility' => 'visible', 'orderby' => 'date', 'order' => 'DESC']);
    usort($products, static fn ($a, $b) => ($b->get_date_created() ? $b->get_date_created()->getTimestamp() : 0) <=> ($a->get_date_created() ? $a->get_date_created()->getTimestamp() : 0));
    $cards = array_map(static fn ($p) => \Kleer\Support\ProductCardPresenter::present($p), $products);
}
$catalog_cards = [];
$selected_ids = [];
$steps = get_terms(['taxonomy' => 'pa_routine_step', 'hide_empty' => true]);
if (!is_wp_error($steps)) {
    $step_order = array_flip(array_keys($routine_labels));
    usort($steps, static fn ($a, $b) => ($step_order[$a->slug] ?? 99) <=> ($step_order[$b->slug] ?? 99));
}
if (function_exists('wc_get_products') && class_exists('\\Kleer\\Support\\ProductCardPresenter') && !is_wp_error($steps)) {
    foreach ($steps as $step) {
        $ids = get_posts(['post_type' => 'product', 'post_status' => 'publish', 'posts_per_page' => 1, 'fields' => 'ids', 'tax_query' => [['taxonomy' => 'pa_routine_step', 'field' => 'term_id', 'terms' => $step->term_id]]]);
        $candidate = $ids ? wc_get_product($ids[0]) : false;
        if ($candidate && $candidate->is_visible() && !in_array($candidate->get_id(), $selected_ids, true)) {
            $catalog_cards[] = \Kleer\Support\ProductCardPresenter::present($candidate);
            $selected_ids[] = $candidate->get_id();
        }
        if (count($catalog_cards) >= 6) { break; }
    }
}
foreach ($cards as $card) {
    if (count($catalog_cards) >= 6) { break; }
    if (!in_array($card['id'], $selected_ids, true)) { $catalog_cards[] = $card; $selected_ids[] = $card['id']; }
}
// Show a mix of routine steps rather than a shelf filled by one category.
$shelf_cards = array_slice($catalog_cards, 0, 6);
$shelf_ids = array_column($shelf_cards, 'id');
foreach ($cards as $card) {
    if (count($shelf_cards) >= 8) { break; }
    if (!in_array($card['id'], $shelf_ids, true)) {
        $shelf_cards[] = $card;
        $shelf_ids[] = $card['id'];
    }
}
?>
<main class="home" id="kleer-main">
    <div class="store-benefit-bar">
        <p>Routine đủ 3 bước. <strong>Ưu đãi 15% cho sản phẩm trong routine.</strong> <a href="#catalog-sec">Khám phá liệu trình</a></p>
    </div>

    <section class="store-motion-scene" aria-labelledby="store-title">
        <div class="store-motion-washes" aria-hidden="true"><span></span><span></span><span></span><span></span></div>
        <div class="store-masthead container">
        <div class="store-masthead__heading" data-reveal>
            <p class="store-eyebrow">KLEER · CHĂM SÓC DA CHO MỌI GIỚI</p>
            <h1 id="store-title"><span class="store-title-line">Chăm da tinh giản.</span><span class="store-title-line store-title-line--accent">Khỏe đẹp theo cách bạn.</span></h1>
            <p class="store-masthead__description">Hiểu làn da. Chọn đúng công thức. Tìm một routine vừa vặn với bạn.</p>
        </div>
        <?php get_template_part('template-parts/brand-motion'); ?>
        <a class="store-specialist" href="<?php echo esc_url($quiz_url); ?>" data-reveal>
            <span class="store-specialist__icon" aria-hidden="true"><svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round"><path d="M20 4C10 3 3 10 4 20c10 1 17-6 16-16Z"/><path d="m4 20 10-10"/></svg></span>
            <span>Chưa biết bắt đầu từ đâu?<br><strong>Khám phá làn da của bạn</strong></span>
            <svg class="store-chevron" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="m9 5 7 7-7 7"/></svg>
        </a>
        </div>
        <button type="button" class="store-motion-toggle" aria-pressed="false" aria-label="Tạm dừng hoạt ảnh" hidden>
            <svg class="motion-pause-icon" width="14" height="14" viewBox="0 0 16 16" fill="currentColor" aria-hidden="true"><rect x="4" y="3" width="2.5" height="10" rx="1"/><rect x="9.5" y="3" width="2.5" height="10" rx="1"/></svg>
            <svg class="motion-play-icon" width="14" height="14" viewBox="0 0 16 16" fill="currentColor" aria-hidden="true"><path d="m5 3 8 5-8 5Z"/></svg>
            <span class="motion-toggle-label">Tạm dừng</span>
        </button>
    </section>

    <?php if (!is_wp_error($steps) && $steps) : ?>
    <nav class="routine-chapters container" aria-label="Khám phá theo bước chăm sóc">
        <a class="routine-chapter" href="<?php echo esc_url($shop_url); ?>">
            <span class="routine-chapter__image routine-chapter__image--all" aria-hidden="true"><svg width="36" height="36" viewBox="0 0 40 40" fill="none" stroke="currentColor" stroke-width="1.5"><rect x="5" y="5" width="12" height="12" rx="4"/><rect x="23" y="5" width="12" height="12" rx="4"/><rect x="5" y="23" width="12" height="12" rx="4"/><rect x="23" y="23" width="12" height="12" rx="4"/></svg></span>
            <span>Tất cả sản phẩm</span>
        </a>
        <?php foreach (array_slice($steps, 0, 7) as $chapter) :
            $chapter_image = '';
            foreach ($catalog_cards as $chapter_card) {
                if (($chapter_card['stepSlug'] ?? '') === $chapter->slug) {
                    $chapter_image = (string) ($chapter_card['image'] ?? '');
                    break;
                }
            }
            $chapter_url = add_query_arg('routine_step', $chapter->slug, $shop_url);
        ?>
        <a class="routine-chapter" href="<?php echo esc_url($chapter_url); ?>">
            <span class="routine-chapter__image">
                <?php if ($chapter_image !== '') : ?>
                    <img src="<?php echo esc_url($chapter_image); ?>" alt="" width="88" height="88">
                <?php else : ?>
                    <svg width="30" height="44" viewBox="0 0 30 44" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><rect x="6" y="12" width="18" height="28" rx="5"/><path d="M10 12V4h10v8M11 23h8M11 28h8"/></svg>
                <?php endif; ?>
            </span>
            <span><?php echo esc_html($routine_labels[$chapter->slug] ?? $chapter->name); ?></span>
        </a>
        <?php endforeach; ?>
    </nav>
    <?php endif; ?>

    <!-- 2. TIÊU ĐỀ HAI TÔNG + THANH LỌC LOẠI DA -->
    <section class="store-intro" data-reveal>
        <div class="container">
            <div class="store-intro__row">
                <h2 class="apple-two-tone-heading">
                    Làn da của bạn. <span>Lựa chọn dành riêng cho bạn.</span>
                </h2>
            </div>

            <div class="chapternav-bar" role="group" aria-label="Lọc nhanh theo loại da">
                <button type="button" class="chapternav-pill active" data-skin-filter="all" aria-pressed="true">Tất cả</button>
                <?php $skin_terms = get_terms(['taxonomy' => 'pa_skin_type', 'hide_empty' => true]); if (!is_wp_error($skin_terms)): foreach ($skin_terms as $skin_term): ?>
                <button type="button" class="chapternav-pill" data-skin-filter="<?php echo esc_attr($skin_term->slug); ?>" aria-pressed="false"><?php echo esc_html($skin_labels[$skin_term->slug] ?? $skin_term->name); ?></button>
                <?php endforeach; endif; ?>
</div>
        </div>
    </section>

    <!-- 3. KỆ SẢN PHẨM NỔI BẬT / BÁN CHẠY -->
    <section id="shelf-sec" class="shelf-section" data-reveal>
        <div class="container">
            <div class="shelf-header">
                <div>
                    <h2 class="shelf-header__title">
                        Những công thức nổi bật. <span class="shelf-header__subtitle">Tìm điều làn da cần.</span>
                    </h2>
                </div>

            </div>

        </div>
            <div class="rf-cards-scroller" id="shelf-scroller" tabindex="0" role="region" aria-label="Sản phẩm nổi bật, có thể cuộn ngang">
                <a class="store-editorial-card" href="<?php echo esc_url($quiz_url); ?>">
                    <img class="store-editorial-card__image" src="<?php echo esc_url($theme_uri . '/assets/images/philosophy-img.jpg'); ?>" alt="" loading="lazy" width="480" height="640">
                    <div class="store-editorial-card__content">
                        <span class="store-eyebrow">BẮT ĐẦU TỪ SỰ THẤU HIỂU</span>
                        <h3>Mỗi làn da.<br>Một routine riêng.</h3>
                        <p>6 câu hỏi để tìm ra lựa chọn phù hợp với bạn.</p>
                    </div>
                    <span class="store-editorial-card__link">Khám phá làn da <span aria-hidden="true">+</span></span>
                </a>
                <?php foreach ($shelf_cards as $card) : ?>
                    <?php $render_card($card, 'rf-recommcard-33'); ?>
                <?php endforeach; ?>
            </div>
        <div class="container shelf-controls">
                <div class="paddlenav" aria-label="Điều hướng kệ sản phẩm">
                    <button type="button" class="paddlenav-btn" id="shelf-prev" aria-label="Sản phẩm trước" aria-controls="shelf-scroller">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                            <path d="M15 5L8 12l7 7" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                    </button>
                    <button type="button" class="paddlenav-btn" id="shelf-next" aria-label="Sản phẩm tiếp theo" aria-controls="shelf-scroller">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                            <path d="M9 5l7 7-7 7" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                    </button>
                </div>
        </div>
    </section>

    <section class="store-services container" aria-labelledby="store-services-title" data-reveal>
        <h2 id="store-services-title" class="store-section-title">Thêm một chút an tâm. <span>Trong từng lựa chọn.</span></h2>
        <div class="store-services__grid">
            <a class="store-service store-service--sage" href="<?php echo esc_url($quiz_url); ?>">
                <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.4" aria-hidden="true"><path d="M12 3v4m0 10v4M3 12h4m10 0h4M5.6 5.6l2.8 2.8m7.2 7.2 2.8 2.8M5.6 18.4l2.8-2.8m7.2-7.2 2.8-2.8"/><circle cx="12" cy="12" r="4"/></svg>
                <h3>Hiểu da hơn.<br>Chọn dễ hơn.</h3><p>Skin Quiz gợi ý routine theo loại da và nhu cầu của bạn.</p><span class="store-service__link">Làm bài Skin Quiz</span>
            </a>
            <a class="store-service store-service--lavender" href="#catalog-sec">
                <span class="store-service__symbol" aria-hidden="true">15%</span>
                <h3>Đủ bước chăm sóc.<br>Thêm phần ưu đãi.</h3><p>Giảm 15% trên sản phẩm thuộc routine khi có từ 3 bước hợp lệ khác nhau.</p><span class="store-service__link">Chọn routine của bạn</span>
            </a>
            <a class="store-service store-service--blue" href="<?php echo esc_url(home_url('/contact/')); ?>">
                <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.4" stroke-linejoin="round" aria-hidden="true"><path d="m12 3 8 4v6c0 4-8 8-8 8s-8-4-8-8V7l8-4Z"/><path d="m8 12 3 3 5-6"/></svg>
                <h3>Đổi trả rõ ràng.<br>Mua sắm an tâm.</h3><p>Tìm hiểu điều kiện đổi trả trong 7 ngày và hoàn bằng mã mua hàng.</p><span class="store-service__link">Xem chính sách đổi trả</span>
            </a>
        </div>
    </section>

    <!-- 4. KHÔNG GIAN CHẨN ĐOÁN DA 6 CÂU -->
    <?php get_template_part('template-parts/quiz-sanctuary'); ?>

    <!-- 5. TRỌN BỘ LIỆU TRÌNH -->
    <section id="catalog-sec" class="catalog-section" data-reveal>
        <div class="container">
            <div class="catalog-header">
                <div>
                    <h2 class="catalog-header__title">Trọn bộ liệu trình.</h2>
                    <p class="catalog-header__subtitle">Làm sạch dịu nhẹ, cân bằng sâu và phục hồi màng ẩm tự nhiên.</p>
                </div>
            </div>

            <div class="catalog-toolbar">
                <label class="visuallyhidden" for="step-filter-select">Lọc theo bước Routine</label>
                <select id="step-filter-select" class="catalog-select">
                    <option value="">Mọi bước Routine</option>
                    <option value="makeup_remover">Tẩy trang</option>
                    <option value="cleanser">Làm sạch</option>
                    <option value="toner">Toner</option>
                    <option value="serum">Serum</option>
                    <option value="treatment">Đặc trị</option>
                    <option value="moisturizer">Dưỡng ẩm</option>
                    <option value="sunscreen">Chống nắng</option>
                </select>

                <label class="visuallyhidden" for="concern-filter-select">Lọc theo vấn đề da</label>
                <select id="concern-filter-select" class="catalog-select">
                    <option value="">Mọi vấn đề da</option>
                    <option value="acne">Mụn &amp; bít tắc</option>
                    <option value="pores">Lỗ chân lông</option>
                    <option value="dark_spots">Thâm &amp; không đều màu</option>
                    <option value="hydration">Thiếu ẩm</option>
                    <option value="aging">Lão hóa</option>
                    <option value="soothing">Kích ứng</option>
                </select>
            </div>

            <p><a href="<?php echo esc_url($shop_url); ?>">Xem tất cả sản phẩm</a></p>
            <div class="bento-grid" id="bento-catalog-grid">
                <?php foreach ($catalog_cards as $card) : ?>
                    <?php $render_card($card, 'product-card'); ?>
                <?php endforeach; ?>
                <div class="catalog-empty" id="catalog-empty" hidden>Không tìm thấy sản phẩm phù hợp với bộ lọc.</div>
            </div>
        </div>
    </section>

    <section class="store-philosophy container" aria-labelledby="store-philosophy-title" data-reveal>
        <div class="store-philosophy__visual"><img src="<?php echo esc_url($theme_uri . '/assets/images/ingredient-1.jpg'); ?>" alt="Thành phần thực vật trong chăm sóc da" loading="lazy" width="640" height="640"></div>
        <div class="store-philosophy__content">
            <p class="store-eyebrow">TINH GIẢN ĐỂ THẤU HIỂU</p>
            <h2 id="store-philosophy-title">Ít bước hơn.<br><span>Vừa vặn hơn.</span></h2>
            <p>Một routine tốt bắt đầu từ việc hiểu làn da. Khám phá cách KLEER giúp bạn chọn sản phẩm theo loại da, nhu cầu và từng bước chăm sóc.</p>
            <a class="btn" href="<?php echo esc_url(home_url('/about/')); ?>">Câu chuyện KLEER</a>
        </div>
    </section>
</main>
<?php get_footer(); ?>
