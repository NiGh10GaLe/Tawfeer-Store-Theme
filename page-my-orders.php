<?php
/**
 * Template Name: طلباتي
 * Customer orders page.
 *
 * @package Tawfeer
 */
get_header();

$statuses = tawfeer_order_statuses();

if (!is_user_logged_in()) :
    ?>
    <section class="tf-orders">
        <div class="tf-container">
            <h1 class="tf-page-title"><?php tawfeer_the_icon('package', array('size' => 26)); ?> <span>طلباتي</span></h1>
            <div class="tf-empty tf-empty--page">
                <?php tawfeer_the_icon('log-in', array('class' => 'tf-empty__icon', 'size' => 40)); ?>
                <p class="tf-muted">سجّل دخولك برقم الموبايل عشان تشوف طلباتك.</p>
                <div class="tf-orders__auth-actions">
                    <a class="tf-btn tf-btn--primary" href="<?php echo esc_url(tawfeer_get_page_url('login')); ?>">
                        <?php tawfeer_the_icon('log-in', array('size' => 18)); ?>
                        <span>تسجيل الدخول</span>
                    </a>
                    <a class="tf-btn tf-btn--ghost" href="<?php echo esc_url(tawfeer_get_page_url('register')); ?>">
                        <?php tawfeer_the_icon('user-plus', array('size' => 18)); ?>
                        <span>إنشاء حساب</span>
                    </a>
                </div>
            </div>
        </div>
    </section>
    <?php
else :
    $orders = get_posts(array(
        'post_type'      => 'tawfeer_order',
        'post_status'    => 'publish',
        'posts_per_page' => 50,
        'meta_key'       => '_tawfeer_customer_id',
        'meta_value'     => get_current_user_id(),
        'orderby'        => 'date',
        'order'          => 'DESC',
    ));
    ?>
    <section class="tf-orders">
        <div class="tf-container">
            <div class="tf-orders__header">
                <h1 class="tf-page-title"><?php tawfeer_the_icon('package', array('size' => 26)); ?> <span>طلباتي</span></h1>
                <div class="tf-orders__header-actions">
                    <a class="tf-btn tf-btn--ghost" href="<?php echo esc_url(tawfeer_get_page_url('account')); ?>">
                        <?php tawfeer_the_icon('user-cog', array('size' => 16)); ?>
                        <span>حسابي</span>
                    </a>
                    <button type="button" class="tf-btn tf-btn--ghost" id="tf-logout-btn">
                        <?php tawfeer_the_icon('log-out', array('size' => 16)); ?>
                        <span>خروج</span>
                    </button>
                </div>
            </div>
            <?php if (isset($_GET['order'])) : ?>
                <div class="tf-alert tf-alert--success tf-alert--spaced">
                    <?php tawfeer_the_icon('check-circle', array('size' => 18)); ?>
                    <span>تم استلام طلبك رقم #<?php echo esc_html(sanitize_text_field(wp_unslash($_GET['order']))); ?> بنجاح.</span>
                </div>
            <?php endif; ?>

            <?php if (empty($orders)) : ?>
                <div class="tf-empty tf-empty--page">
                    <?php tawfeer_the_icon('package-open', array('class' => 'tf-empty__icon', 'size' => 40)); ?>
                    <p class="tf-muted">لسه ما عملتش أي طلبات.</p>
                    <a class="tf-btn tf-btn--primary" href="<?php echo esc_url(home_url('/')); ?>">
                        <?php tawfeer_the_icon('store', array('size' => 18)); ?>
                        <span>تسوق الآن</span>
                    </a>
                </div>
            <?php else : ?>
                <div class="tf-orders__list">
                    <?php foreach ($orders as $order) :
                        $order_no = (string) get_post_meta($order->ID, '_tawfeer_order_number', true);
                        $status   = get_post_meta($order->ID, '_tawfeer_status', true) ?: 'received';
                        if (!isset($statuses[$status])) {
                            $status = 'received';
                        }
                        $items = tawfeer_get_order_items($order->ID);
                        $count = 0;
                        foreach ($items as $item) {
                            $count += isset($item['qty']) ? (int) $item['qty'] : 0;
                        }
                        ?>
                        <article class="tf-order-card">
                            <div class="tf-order-card__head">
                                <div class="tf-order-card__id">
                                    <strong>#<?php echo esc_html($order_no); ?></strong>
                                    <span class="tf-muted"><?php echo esc_html(get_the_date('Y/m/d — H:i', $order)); ?></span>
                                </div>
                                <span class="tf-status" style="background:<?php echo esc_attr($statuses[$status]['color']); ?>">
                                    <?php echo esc_html($statuses[$status]['label']); ?>
                                </span>
                            </div>
                            <div class="tf-order-card__meta">
                                <span class="tf-inline-icon"><?php tawfeer_the_icon('shopping-basket', array('size' => 14)); ?> <?php echo esc_html((string) $count); ?> صنف</span>
                                <strong class="tf-order-card__total"><?php echo esc_html(tawfeer_money((float) get_post_meta($order->ID, '_tawfeer_total', true))); ?></strong>
                            </div>
                            <div class="tf-order-card__actions">
                                <a class="tf-btn tf-btn--primary tf-order-card__cta" href="<?php echo esc_url(tawfeer_get_order_url($order_no)); ?>">
                                    <?php tawfeer_the_icon('map', array('size' => 15)); ?>
                                    <span>عرض التفاصيل والتتبع</span>
                                </a>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </section>
    <?php
endif;

get_footer();
