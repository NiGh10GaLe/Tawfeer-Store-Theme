<?php
/**
 * Template Name: تفاصيل الطلب
 *
 * @package Tawfeer
 */
get_header();

$statuses    = tawfeer_order_statuses();
$status_keys = array_keys($statuses);
$order_no    = isset($_GET['order']) ? sanitize_text_field(wp_unslash($_GET['order'])) : '';
$order       = $order_no !== '' ? tawfeer_get_customer_order_by_number($order_no) : null;
?>

<section class="tf-orders tf-order-detail">
    <div class="tf-container">
        <?php if (!is_user_logged_in()) : ?>
            <h1 class="tf-page-title"><?php tawfeer_the_icon('package', array('size' => 22)); ?> <span>تفاصيل الطلب</span></h1>
            <div class="tf-empty tf-empty--page">
                <?php tawfeer_the_icon('log-in', array('class' => 'tf-empty__icon', 'size' => 40)); ?>
                <p class="tf-muted">سجّل دخولك عشان تشوف تفاصيل الطلب.</p>
                <a class="tf-btn tf-btn--primary" href="<?php echo esc_url(tawfeer_get_page_url('login')); ?>">
                    <?php tawfeer_the_icon('log-in', array('size' => 18)); ?>
                    <span>تسجيل الدخول</span>
                </a>
            </div>
        <?php elseif (!$order) : ?>
            <h1 class="tf-page-title"><?php tawfeer_the_icon('package', array('size' => 22)); ?> <span>تفاصيل الطلب</span></h1>
            <div class="tf-empty tf-empty--page">
                <?php tawfeer_the_icon('search-x', array('class' => 'tf-empty__icon', 'size' => 40)); ?>
                <p class="tf-muted">الطلب مش موجود أو مش تابع لحسابك.</p>
                <a class="tf-btn tf-btn--primary" href="<?php echo esc_url(tawfeer_get_page_url('my-orders')); ?>">
                    <?php tawfeer_the_icon('package', array('size' => 18)); ?>
                    <span>رجوع لطلباتي</span>
                </a>
            </div>
        <?php else :
            $status = get_post_meta($order->ID, '_tawfeer_status', true) ?: 'received';
            if (!isset($statuses[$status])) {
                $status = 'received';
            }
            $pos = array_search($status, $status_keys, true);
            if ($pos === false) {
                $pos = 0;
            }
            $items = tawfeer_get_order_items($order->ID);
            ?>
            <div class="tf-order-detail__top">
                <a class="tf-order-detail__back" href="<?php echo esc_url(tawfeer_get_page_url('my-orders')); ?>">
                    <?php tawfeer_the_icon('arrow-right', array('size' => 16)); ?>
                    <span>رجوع لطلباتي</span>
                </a>
                <h1 class="tf-page-title">
                    <?php tawfeer_the_icon('receipt', array('size' => 22)); ?>
                    <span>طلب #<?php echo esc_html((string) get_post_meta($order->ID, '_tawfeer_order_number', true)); ?></span>
                </h1>
            </div>

            <article class="tf-order-card tf-order-card--detail">
                <div class="tf-order-card__head">
                    <div class="tf-order-card__id">
                        <strong>تاريخ الطلب</strong>
                        <span class="tf-muted"><?php echo esc_html(get_the_date('Y/m/d — H:i', $order)); ?></span>
                    </div>
                    <span class="tf-status" style="background:<?php echo esc_attr($statuses[$status]['color']); ?>">
                        <?php echo esc_html($statuses[$status]['label']); ?>
                    </span>
                </div>

                <div class="tf-track">
                    <h2>تتبع الطلب</h2>
                    <ol class="tf-timeline">
                        <?php foreach ($status_keys as $i => $key) :
                            $done   = $i < $pos;
                            $active = $i === $pos;
                            $cls    = $done ? 'is-done' : '';
                            if ($active) {
                                $cls .= ' is-active';
                            }
                            ?>
                            <li class="tf-timeline__step <?php echo esc_attr(trim($cls)); ?>">
                                <span class="tf-timeline__rail" aria-hidden="true"></span>
                                <span class="tf-timeline__dot" aria-hidden="true"></span>
                                <span class="tf-timeline__content">
                                    <strong><?php echo esc_html(!empty($statuses[$key]['short']) ? $statuses[$key]['short'] : $statuses[$key]['label']); ?></strong>
                                    <?php if ($active) : ?>
                                        <small>الحالة الحالية</small>
                                    <?php elseif ($done) : ?>
                                        <small>تم</small>
                                    <?php else : ?>
                                        <small>قادم</small>
                                    <?php endif; ?>
                                </span>
                            </li>
                        <?php endforeach; ?>
                    </ol>
                </div>

                <div class="tf-order-detail__grid">
                    <section class="tf-order-panel">
                        <h3><?php tawfeer_the_icon('shopping-basket', array('size' => 16)); ?> <span>المنتجات</span></h3>
                        <ul class="tf-order-items tf-order-items--detail">
                            <?php foreach ($items as $item) : ?>
                                <li>
                                    <div class="tf-order-items__info">
                                        <strong><?php echo esc_html($item['name']); ?></strong>
                                        <span class="tf-muted">
                                            الكمية: <?php echo (int) $item['qty']; ?>
                                            <?php if (!empty($item['unit'])) : ?>
                                                — <?php echo esc_html($item['unit']); ?>
                                            <?php endif; ?>
                                        </span>
                                    </div>
                                    <strong class="tf-order-items__price"><?php echo esc_html(tawfeer_money(isset($item['line']) ? (float) $item['line'] : ((float) $item['price'] * (int) $item['qty']))); ?></strong>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                        <div class="tf-order-panel__totals">
                            <div class="tf-summary-row"><span>المجموع</span><strong><?php echo esc_html(tawfeer_money((float) get_post_meta($order->ID, '_tawfeer_subtotal', true))); ?></strong></div>
                            <div class="tf-summary-row"><span>التوصيل</span><strong><?php echo esc_html(tawfeer_money((float) get_post_meta($order->ID, '_tawfeer_shipping', true))); ?></strong></div>
                            <div class="tf-summary-row tf-summary-row--total"><span>الإجمالي</span><strong><?php echo esc_html(tawfeer_money((float) get_post_meta($order->ID, '_tawfeer_total', true))); ?></strong></div>
                        </div>
                    </section>

                    <section class="tf-order-panel">
                        <h3><?php tawfeer_the_icon('truck', array('size' => 16)); ?> <span>بيانات التوصيل</span></h3>
                        <ul class="tf-order-delivery">
                            <li>
                                <span class="tf-order-delivery__label"><?php tawfeer_the_icon('user', array('size' => 14)); ?> العميل</span>
                                <strong><?php echo esc_html(trim(get_post_meta($order->ID, '_tawfeer_first_name', true) . ' ' . get_post_meta($order->ID, '_tawfeer_last_name', true))); ?></strong>
                            </li>
                            <li>
                                <span class="tf-order-delivery__label"><?php tawfeer_the_icon('phone', array('size' => 14)); ?> الموبايل</span>
                                <strong><a href="tel:<?php echo esc_attr((string) get_post_meta($order->ID, '_tawfeer_phone', true)); ?>"><?php echo esc_html((string) get_post_meta($order->ID, '_tawfeer_phone', true)); ?></a></strong>
                            </li>
                            <li>
                                <span class="tf-order-delivery__label"><?php tawfeer_the_icon('map-pin', array('size' => 14)); ?> العنوان</span>
                                <strong><?php echo esc_html((string) get_post_meta($order->ID, '_tawfeer_address', true)); ?></strong>
                            </li>
                            <?php
                            $order_notes = trim((string) get_post_meta($order->ID, '_tawfeer_notes', true));
                            if ($order_notes !== '') :
                                ?>
                                <li>
                                    <span class="tf-order-delivery__label"><?php tawfeer_the_icon('sticky-note', array('size' => 14)); ?> ملاحظات</span>
                                    <strong><?php echo nl2br(esc_html($order_notes)); ?></strong>
                                </li>
                            <?php endif; ?>
                            <li>
                                <span class="tf-order-delivery__label"><?php tawfeer_the_icon('coins', array('size' => 14)); ?> الدفع</span>
                                <strong>عند الاستلام</strong>
                            </li>
                        </ul>
                    </section>
                </div>
            </article>
        <?php endif; ?>
    </div>
</section>

<?php get_footer(); ?>
