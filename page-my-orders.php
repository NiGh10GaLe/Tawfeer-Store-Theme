<?php
/**
 * Template Name: طلباتي
 * Customer orders page.
 *
 * @package Tawfeer
 */
get_header();

$statuses = tawfeer_order_statuses();
$status_keys = array_keys($statuses);

if (!is_user_logged_in()) :
    ?>
    <section class="tf-orders">
        <div class="tf-container">
            <h1>طلباتي</h1>
            <p class="tf-muted">سجّل دخولك برقم التليفون عبر إتمام طلب جديد، أو تواصل معنا لو عندك طلب سابق.</p>
            <a class="tf-btn tf-btn--primary" href="<?php echo esc_url(home_url('/')); ?>">تسوق الآن</a>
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
            <h1>طلباتي</h1>
            <?php if (isset($_GET['order'])) : ?>
                <div class="tf-alert tf-alert--success">تم استلام طلبك رقم #<?php echo esc_html(sanitize_text_field(wp_unslash($_GET['order']))); ?> بنجاح.</div>
            <?php endif; ?>

            <?php if (empty($orders)) : ?>
                <p class="tf-muted">لسه ما عملتش أي طلبات.</p>
            <?php else : ?>
                <div class="tf-orders__list">
                    <?php foreach ($orders as $order) :
                        $status = get_post_meta($order->ID, '_tawfeer_status', true) ?: 'received';
                        $pos    = array_search($status, $status_keys, true);
                        if ($pos === false) {
                            $pos = 0;
                        }
                        $items = json_decode((string) get_post_meta($order->ID, '_tawfeer_items', true), true);
                        if (!is_array($items)) {
                            $items = array();
                        }
                        ?>
                        <article class="tf-order-card">
                            <div class="tf-order-card__head">
                                <strong>#<?php echo esc_html(get_post_meta($order->ID, '_tawfeer_order_number', true)); ?></strong>
                                <span><?php echo esc_html(get_the_date('Y/m/d H:i', $order)); ?></span>
                                <span class="tf-status" style="background:<?php echo esc_attr($statuses[$status]['color']); ?>"><?php echo esc_html($statuses[$status]['label']); ?></span>
                            </div>
                            <div class="tf-stepper">
                                <?php foreach ($status_keys as $i => $key) : ?>
                                    <div class="tf-step <?php echo $i <= $pos ? 'is-done' : ''; ?>">
                                        <span class="tf-step__dot"></span>
                                        <small><?php echo esc_html($statuses[$key]['label']); ?></small>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                            <ul class="tf-order-items">
                                <?php foreach ($items as $item) : ?>
                                    <li><?php echo esc_html($item['name']); ?> × <?php echo intval($item['qty']); ?></li>
                                <?php endforeach; ?>
                            </ul>
                            <div class="tf-order-card__total">الإجمالي: <?php echo esc_html(tawfeer_money((float) get_post_meta($order->ID, '_tawfeer_total', true))); ?></div>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </section>
    <?php
endif;

get_footer();
