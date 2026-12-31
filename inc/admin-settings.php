<?php
/**
 * Store settings page (Settings API).
 *
 * @package Tawfeer
 */

if (!defined('ABSPATH')) {
    exit;
}

function tawfeer_register_settings_menu() {
    add_menu_page(
        'إعدادات متجر توفير',
        'إعدادات توفير',
        'manage_options',
        'tawfeer-settings',
        'tawfeer_render_settings_page',
        'dashicons-store',
        58
    );
}
add_action('admin_menu', 'tawfeer_register_settings_menu');

function tawfeer_register_settings() {
    register_setting('tawfeer_settings_group', 'tawfeer_settings', 'tawfeer_sanitize_settings');
}
add_action('admin_init', 'tawfeer_register_settings');

function tawfeer_sanitize_settings($input) {
    $defaults = tawfeer_default_settings();
    $out      = tawfeer_get_settings();
    if (!is_array($input)) {
        return $out;
    }

    $out['logo_id']         = isset($input['logo_id']) ? absint($input['logo_id']) : 0;
    foreach (array_keys(tawfeer_color_fields()) as $color_key) {
        if (!isset($input[$color_key])) {
            continue;
        }
        $color = sanitize_hex_color($input[$color_key]);
        $out[$color_key] = $color ? $color : $defaults[$color_key];
    }
    $out['phone']           = isset($input['phone']) ? sanitize_text_field($input['phone']) : $defaults['phone'];
    $out['whatsapp']        = isset($input['whatsapp']) ? sanitize_text_field($input['whatsapp']) : $defaults['whatsapp'];
    $out['copyright_text']  = isset($input['copyright_text']) ? sanitize_text_field($input['copyright_text']) : $defaults['copyright_text'];
    if ($out['copyright_text'] === '') {
        $out['copyright_text'] = $defaults['copyright_text'];
    }
    $out['country']         = isset($input['country']) ? sanitize_text_field($input['country']) : $defaults['country'];
    $out['governorate']     = isset($input['governorate']) ? sanitize_text_field($input['governorate']) : $defaults['governorate'];
    $out['village']         = isset($input['village']) ? sanitize_text_field($input['village']) : $defaults['village'];
    $out['shipping_fee']    = isset($input['shipping_fee']) ? floatval($input['shipping_fee']) : 20;
    $out['shipping_note']   = isset($input['shipping_note']) ? sanitize_textarea_field($input['shipping_note']) : $defaults['shipping_note'];
    $out['orders_email']    = isset($input['orders_email']) ? sanitize_email($input['orders_email']) : $defaults['orders_email'];
    $out['smtp_host']       = isset($input['smtp_host']) ? sanitize_text_field($input['smtp_host']) : '';
    $out['smtp_port']       = isset($input['smtp_port']) ? sanitize_text_field($input['smtp_port']) : '587';
    $out['smtp_encryption'] = isset($input['smtp_encryption']) ? sanitize_text_field($input['smtp_encryption']) : 'tls';
    $out['smtp_user']       = isset($input['smtp_user']) ? sanitize_text_field($input['smtp_user']) : '';
    if (isset($input['smtp_pass']) && $input['smtp_pass'] !== '') {
        $out['smtp_pass'] = (string) $input['smtp_pass'];
    }
    $out['smtp_from_email']   = isset($input['smtp_from_email']) ? sanitize_email($input['smtp_from_email']) : $defaults['smtp_from_email'];
    $out['smtp_from_name']    = isset($input['smtp_from_name']) ? sanitize_text_field($input['smtp_from_name']) : $defaults['smtp_from_name'];
    $out['seo_home_title']    = isset($input['seo_home_title']) ? sanitize_text_field($input['seo_home_title']) : $defaults['seo_home_title'];
    $out['seo_home_desc']     = isset($input['seo_home_desc']) ? sanitize_textarea_field($input['seo_home_desc']) : $defaults['seo_home_desc'];
    $out['seo_home_keywords'] = isset($input['seo_home_keywords']) ? sanitize_text_field($input['seo_home_keywords']) : $defaults['seo_home_keywords'];
    $out['seo_og_image']      = isset($input['seo_og_image']) ? absint($input['seo_og_image']) : 0;
    if ($out['seo_og_image'] && function_exists('tawfeer_media_mark_skip_webp')) {
        tawfeer_media_mark_skip_webp($out['seo_og_image']);
    }

    $out['media_optimize_enabled']  = !empty($input['media_optimize_enabled']) ? 1 : 0;
    $out['media_convert_webp']      = !empty($input['media_convert_webp']) ? 1 : 0;
    $out['media_size_threshold_kb'] = isset($input['media_size_threshold_kb']) ? max(50, absint($input['media_size_threshold_kb'])) : (int) $defaults['media_size_threshold_kb'];
    $out['media_webp_quality']      = isset($input['media_webp_quality']) ? min(95, max(85, absint($input['media_webp_quality']))) : (int) $defaults['media_webp_quality'];
    $out['media_max_dimension']     = isset($input['media_max_dimension']) ? max(0, absint($input['media_max_dimension'])) : (int) $defaults['media_max_dimension'];

    if (isset($input['topbar_enabled'])) {
        $out['topbar_enabled'] = !empty($input['topbar_enabled']) ? 1 : 0;
    }

    $hours_defaults = tawfeer_hours_default_settings();
    foreach (array('hours_enabled', 'hours_paused') as $key) {
        if (isset($input[$key])) {
            $out[$key] = !empty($input[$key]) ? 1 : 0;
        }
    }
    foreach (array('hours_closed_message', 'hours_paused_message') as $key) {
        if (isset($input[$key])) {
            $out[$key] = sanitize_textarea_field($input[$key]);
            if (trim($out[$key]) === '') {
                $out[$key] = $hours_defaults[$key];
            }
        }
    }
    foreach (array_keys(tawfeer_hours_days()) as $day) {
        if (isset($input['hours_' . $day . '_on'])) {
            $out['hours_' . $day . '_on'] = !empty($input['hours_' . $day . '_on']) ? 1 : 0;
        }
        foreach (array('open', 'close') as $edge) {
            $key = 'hours_' . $day . '_' . $edge;
            if (isset($input[$key])) {
                $out[$key] = tawfeer_hours_sanitize_time($input[$key], $hours_defaults[$key]);
            }
        }
    }

    foreach (array_keys(tawfeer_color_fields()) as $color_key) {
        if (empty($out[$color_key]) || !sanitize_hex_color($out[$color_key])) {
            $out[$color_key] = $defaults[$color_key];
        }
    }

    return $out;
}

function tawfeer_render_settings_page() {
    if (!current_user_can('manage_options')) {
        return;
    }

    $s     = tawfeer_get_settings();
    $tab   = isset($_GET['tab']) ? sanitize_key($_GET['tab']) : 'brand';
    $tabs  = array(
        'brand'    => 'الهوية والتواصل',
        'shipping' => 'النطاق والتوصيل',
        'hours'    => 'مواعيد العمل',
        'smtp'     => 'البريد و SMTP',
        'seo'      => 'السيو',
        'media'    => 'معالجة الصور',
    );

    if (isset($_GET['tawfeer_test_mail']) && check_admin_referer('tawfeer_test_mail')) {
        $sent = tawfeer_send_test_email();
        echo $sent
            ? '<div class="notice notice-success"><p>تم إرسال بريد تجريبي بنجاح.</p></div>'
            : '<div class="notice notice-error"><p>فشل إرسال البريد التجريبي. راجع إعدادات SMTP.</p></div>';
    }

    $logo_url = !empty($s['logo_id']) ? wp_get_attachment_image_url((int) $s['logo_id'], 'medium') : '';
    $og_url   = !empty($s['seo_og_image']) ? wp_get_attachment_image_url((int) $s['seo_og_image'], 'medium') : '';
    ?>
    <div class="wrap">
        <h1>إعدادات متجر توفير</h1>
        <h2 class="nav-tab-wrapper">
            <?php foreach ($tabs as $key => $label) : ?>
                <a href="<?php echo esc_url(admin_url('admin.php?page=tawfeer-settings&tab=' . $key)); ?>" class="nav-tab <?php echo $tab === $key ? 'nav-tab-active' : ''; ?>"><?php echo esc_html($label); ?></a>
            <?php endforeach; ?>
        </h2>

        <form method="post" action="options.php">
            <?php settings_fields('tawfeer_settings_group'); ?>

            <?php if ($tab === 'brand') : ?>
                <table class="form-table">
                    <tr>
                        <th>شعار الموقع</th>
                        <td>
                            <div class="tawfeer-media-field">
                                <input type="hidden" name="tawfeer_settings[logo_id]" id="tawfeer_logo_id" value="<?php echo esc_attr($s['logo_id']); ?>">
                                <img src="<?php echo esc_url($logo_url); ?>" class="tawfeer-media-preview" style="<?php echo $logo_url ? '' : 'display:none;'; ?>max-width:120px;border-radius:12px;margin-bottom:8px;">
                                <p>
                                    <button type="button" class="button tawfeer-upload-btn" data-target="#tawfeer_logo_id">رفع / اختيار الشعار</button>
                                    <button type="button" class="button tawfeer-remove-btn" data-target="#tawfeer_logo_id" style="<?php echo $logo_url ? '' : 'display:none;'; ?>">إزالة</button>
                                </p>
                            </div>
                        </td>
                    </tr>
                    <?php foreach (tawfeer_color_fields() as $color_key => $color_field) : ?>
                    <tr>
                        <th><?php echo esc_html($color_field['label']); ?></th>
                        <td>
                            <input type="text" class="tawfeer-color" name="tawfeer_settings[<?php echo esc_attr($color_key); ?>]" value="<?php echo esc_attr(tawfeer_setting_color($color_key)); ?>">
                            <?php if (!empty($color_field['hint'])) : ?>
                                <p class="description"><?php echo esc_html($color_field['hint']); ?></p>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <tr>
                        <th>هاتف خدمة العملاء</th>
                        <td><input type="text" class="regular-text" name="tawfeer_settings[phone]" value="<?php echo esc_attr($s['phone']); ?>"></td>
                    </tr>
                    <tr>
                        <th>واتساب</th>
                        <td><input type="text" class="regular-text" name="tawfeer_settings[whatsapp]" value="<?php echo esc_attr($s['whatsapp']); ?>"></td>
                    </tr>
                    <tr>
                        <th>نص الحقوق (الفوتر)</th>
                        <td>
                            <input type="text" class="large-text" name="tawfeer_settings[copyright_text]" value="<?php echo esc_attr($s['copyright_text']); ?>">
                            <p class="description">يظهر في أسفل الفوتر. استخدم <code>{year}</code> لعرض السنة الحالية تلقائياً.</p>
                        </td>
                    </tr>
                </table>
            <?php elseif ($tab === 'shipping') : ?>
                <table class="form-table">
                    <tr><th>الدولة</th><td><input type="text" class="regular-text" name="tawfeer_settings[country]" value="<?php echo esc_attr($s['country']); ?>"></td></tr>
                    <tr><th>المحافظة</th><td><input type="text" class="regular-text" name="tawfeer_settings[governorate]" value="<?php echo esc_attr($s['governorate']); ?>"></td></tr>
                    <tr><th>القرية</th><td><input type="text" class="regular-text" name="tawfeer_settings[village]" value="<?php echo esc_attr($s['village']); ?>"></td></tr>
                    <tr><th>رسوم التوصيل (ج.م)</th><td><input type="number" step="0.01" name="tawfeer_settings[shipping_fee]" value="<?php echo esc_attr($s['shipping_fee']); ?>"></td></tr>
                    <tr>
                        <th>الشريط العلوي</th>
                        <td>
                            <label>
                                <input type="hidden" name="tawfeer_settings[topbar_enabled]" value="0">
                                <input type="checkbox" name="tawfeer_settings[topbar_enabled]" value="1" <?php checked(!empty($s['topbar_enabled'])); ?>>
                                إظهار نص التنبيه كشريط متحرك أعلى المتجر
                            </label>
                            <p class="description">الزائر يقدر يقفله، ومش هيظهر له تاني إلا لو غيّرت النص.</p>
                        </td>
                    </tr>
                    <tr><th>نص تنبيه التوصيل</th><td><textarea class="large-text" rows="3" name="tawfeer_settings[shipping_note]"><?php echo esc_textarea($s['shipping_note']); ?></textarea><p class="description">بيظهر في الشريط العلوي وفي صفحة إتمام الطلب.</p></td></tr>
                </table>
            <?php elseif ($tab === 'hours') : ?>
                <?php
                $store_open = tawfeer_is_store_open();
                $now_label  = tawfeer_hours_now()->format('H:i');
                ?>
                <div class="notice inline <?php echo $store_open ? 'notice-success' : 'notice-warning'; ?>" style="margin:16px 0;">
                    <p>
                        <strong><?php echo $store_open ? 'الطلب متاح الآن.' : 'الطلب غير متاح الآن.'; ?></strong>
                        الساعة دلوقتي <?php echo esc_html($now_label); ?> بتوقيت مصر.
                        <?php if (!$store_open) : ?>
                            <br>الرسالة اللي بتظهر للعميل: «<?php echo esc_html(tawfeer_store_closed_message()); ?>»
                        <?php endif; ?>
                    </p>
                </div>
                <table class="form-table">
                    <tr>
                        <th>نظام مواعيد العمل</th>
                        <td>
                            <label>
                                <input type="hidden" name="tawfeer_settings[hours_enabled]" value="0">
                                <input type="checkbox" name="tawfeer_settings[hours_enabled]" value="1" <?php checked(!empty($s['hours_enabled'])); ?>>
                                تفعيل مواعيد العمل
                            </label>
                            <p class="description">لو متعطّل، إتمام الطلب متاح في أي وقت طول اليوم.</p>
                        </td>
                    </tr>
                    <tr>
                        <th>إيقاف الطلبات مؤقتًا</th>
                        <td>
                            <label>
                                <input type="hidden" name="tawfeer_settings[hours_paused]" value="0">
                                <input type="checkbox" name="tawfeer_settings[hours_paused]" value="1" <?php checked(!empty($s['hours_paused'])); ?>>
                                إيقاف إتمام الطلب الآن (للإجازات أو الطوارئ)
                            </label>
                            <p class="description">بيقفل الطلب فورًا بغض النظر عن المواعيد، لحد ما تشيل العلامة. العميل يقدر يضيف للسلة عادي.</p>
                        </td>
                    </tr>
                    <tr>
                        <th>المواعيد الأسبوعية</th>
                        <td>
                            <table class="widefat striped" style="max-width:560px;" id="tawfeer-hours-table">
                                <thead>
                                    <tr><th>اليوم</th><th>متاح</th><th>من</th><th>إلى</th></tr>
                                </thead>
                                <tbody>
                                    <?php foreach (tawfeer_hours_days() as $slug => $day) : ?>
                                        <tr data-day="<?php echo esc_attr($slug); ?>">
                                            <td><strong><?php echo esc_html($day['label']); ?></strong></td>
                                            <td>
                                                <input type="hidden" name="tawfeer_settings[hours_<?php echo esc_attr($slug); ?>_on]" value="0">
                                                <input type="checkbox" data-field="on" name="tawfeer_settings[hours_<?php echo esc_attr($slug); ?>_on]" value="1" <?php checked(!empty($s['hours_' . $slug . '_on'])); ?>>
                                            </td>
                                            <td><input type="time" data-field="open" name="tawfeer_settings[hours_<?php echo esc_attr($slug); ?>_open]" value="<?php echo esc_attr($s['hours_' . $slug . '_open']); ?>"></td>
                                            <td><input type="time" data-field="close" name="tawfeer_settings[hours_<?php echo esc_attr($slug); ?>_close]" value="<?php echo esc_attr($s['hours_' . $slug . '_close']); ?>"></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                            <p><button type="button" class="button" id="tawfeer-hours-copy">تطبيق مواعيد السبت على كل الأيام</button></p>
                            <p class="description">
                                شيل علامة «متاح» عشان تخلي اليوم إجازة.
                                لو وقت «إلى» أصغر من «من» (مثلًا من 6 مساءً إلى 2 صباحًا)، المواعيد بتكمل لبعد نص الليل.
                                «إلى» 12:00 ص يعني لحد نص الليل. لو «من» و«إلى» نفس الوقت يبقى اليوم متاح 24 ساعة.
                            </p>
                            <p class="description">ملخص المواعيد للعميل: «<?php echo esc_html(tawfeer_hours_summary()); ?>»</p>
                        </td>
                    </tr>
                    <tr>
                        <th>رسالة خارج المواعيد</th>
                        <td>
                            <textarea class="large-text" rows="3" name="tawfeer_settings[hours_closed_message]"><?php echo esc_textarea($s['hours_closed_message']); ?></textarea>
                            <p class="description">
                                <code>{hours}</code> = ملخص المواعيد (مثلًا «يوميًا من 10 صباحًا إلى 12 منتصف الليل»)،
                                <code>{next}</code> = إمتى الطلب يفتح (مثلًا «بكرة 10 صباحًا»).
                            </p>
                        </td>
                    </tr>
                    <tr>
                        <th>رسالة الإيقاف المؤقت</th>
                        <td><textarea class="large-text" rows="3" name="tawfeer_settings[hours_paused_message]"><?php echo esc_textarea($s['hours_paused_message']); ?></textarea></td>
                    </tr>
                </table>
                <script>
                (function () {
                    var btn = document.getElementById('tawfeer-hours-copy');
                    var table = document.getElementById('tawfeer-hours-table');
                    if (!btn || !table) return;
                    btn.addEventListener('click', function () {
                        var rows = table.querySelectorAll('tbody tr');
                        var src = rows[0];
                        rows.forEach(function (row, i) {
                            if (!i) return;
                            row.querySelector('[data-field="on"]').checked = src.querySelector('[data-field="on"]').checked;
                            row.querySelector('[data-field="open"]').value = src.querySelector('[data-field="open"]').value;
                            row.querySelector('[data-field="close"]').value = src.querySelector('[data-field="close"]').value;
                        });
                    });
                })();
                </script>
            <?php elseif ($tab === 'smtp') : ?>
                <table class="form-table">
                    <tr><th>بريد استقبال الطلبات</th><td><input type="email" class="regular-text" name="tawfeer_settings[orders_email]" value="<?php echo esc_attr($s['orders_email']); ?>"></td></tr>
                    <tr><th>SMTP Host</th><td><input type="text" class="regular-text" name="tawfeer_settings[smtp_host]" value="<?php echo esc_attr($s['smtp_host']); ?>"></td></tr>
                    <tr><th>Port</th><td><input type="text" class="small-text" name="tawfeer_settings[smtp_port]" value="<?php echo esc_attr($s['smtp_port']); ?>"></td></tr>
                    <tr>
                        <th>Encryption</th>
                        <td>
                            <select name="tawfeer_settings[smtp_encryption]">
                                <option value="tls" <?php selected($s['smtp_encryption'], 'tls'); ?>>TLS</option>
                                <option value="ssl" <?php selected($s['smtp_encryption'], 'ssl'); ?>>SSL</option>
                                <option value="none" <?php selected($s['smtp_encryption'], 'none'); ?>>None</option>
                            </select>
                        </td>
                    </tr>
                    <tr><th>Username</th><td><input type="text" class="regular-text" name="tawfeer_settings[smtp_user]" value="<?php echo esc_attr($s['smtp_user']); ?>"></td></tr>
                    <tr><th>Password</th><td><input type="password" class="regular-text" name="tawfeer_settings[smtp_pass]" value="" placeholder="اتركه فارغاً للإبقاء على الحالي"></td></tr>
                    <tr><th>From Email</th><td><input type="email" class="regular-text" name="tawfeer_settings[smtp_from_email]" value="<?php echo esc_attr($s['smtp_from_email']); ?>"></td></tr>
                    <tr><th>From Name</th><td><input type="text" class="regular-text" name="tawfeer_settings[smtp_from_name]" value="<?php echo esc_attr($s['smtp_from_name']); ?>"></td></tr>
                </table>
                <p>
                    <a class="button" href="<?php echo esc_url(wp_nonce_url(admin_url('admin.php?page=tawfeer-settings&tab=smtp&tawfeer_test_mail=1'), 'tawfeer_test_mail')); ?>">إرسال بريد تجريبي</a>
                </p>
            <?php elseif ($tab === 'seo') : ?>
                <table class="form-table">
                    <tr><th>عنوان الصفحة الرئيسية</th><td><input type="text" class="large-text" name="tawfeer_settings[seo_home_title]" value="<?php echo esc_attr($s['seo_home_title']); ?>"></td></tr>
                    <tr><th>الوصف التعريفي</th><td><textarea class="large-text" rows="3" name="tawfeer_settings[seo_home_desc]"><?php echo esc_textarea($s['seo_home_desc']); ?></textarea></td></tr>
                    <tr><th>الكلمات المفتاحية</th><td><input type="text" class="large-text" name="tawfeer_settings[seo_home_keywords]" value="<?php echo esc_attr($s['seo_home_keywords']); ?>"></td></tr>
                    <tr>
                        <th>صورة المشاركة الافتراضية</th>
                        <td>
                            <div class="tawfeer-media-field">
                                <input type="hidden" name="tawfeer_settings[seo_og_image]" id="tawfeer_og_image" value="<?php echo esc_attr($s['seo_og_image']); ?>">
                                <img src="<?php echo esc_url($og_url); ?>" class="tawfeer-media-preview" style="<?php echo $og_url ? '' : 'display:none;'; ?>max-width:160px;border-radius:8px;margin-bottom:8px;">
                                <p>
                                    <button type="button" class="button tawfeer-upload-btn" data-target="#tawfeer_og_image" data-skip-webp="1">اختيار صورة</button>
                                    <button type="button" class="button tawfeer-remove-btn" data-target="#tawfeer_og_image" style="<?php echo $og_url ? '' : 'display:none;'; ?>">إزالة</button>
                                </p>
                                <p class="description">ارفع JPG من تبويب السيو ده (رفع جديد من نفس الشاشة). التحويل لـ WebP متعطّل هنا عمداً. لو صورة قديمة اتحولت قبل كده، ارفعها من هنا تاني بعد التحديث ثم احفظ.</p>
                            </div>
                        </td>
                    </tr>
                </table>
            <?php else : ?>
                <?php
                $imagick_ok = function_exists('tawfeer_media_imagick_ready') && tawfeer_media_imagick_ready();
                ?>
                <table class="form-table">
                    <tr>
                        <th>حالة السيرفر</th>
                        <td>
                            <?php if ($imagick_ok) : ?>
                                <span style="color:#008a20;font-weight:600;">Imagick متاح ويدعم WebP — النظام جاهز.</span>
                            <?php else : ?>
                                <span style="color:#b32d2e;font-weight:600;">Imagick أو دعم WebP غير متاح. الرفع سيعمل بسلوك ووردبريس الافتراضي بدون تحويل.</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <tr>
                        <th>تفعيل معالجة الصور</th>
                        <td>
                            <label>
                                <input type="hidden" name="tawfeer_settings[media_optimize_enabled]" value="0">
                                <input type="checkbox" name="tawfeer_settings[media_optimize_enabled]" value="1" <?php checked(!empty($s['media_optimize_enabled'])); ?>>
                                تفعيل التحويل والضغط عند رفع الوسائط
                            </label>
                        </td>
                    </tr>
                    <tr>
                        <th>التحويل إلى WebP</th>
                        <td>
                            <label>
                                <input type="hidden" name="tawfeer_settings[media_convert_webp]" value="0">
                                <input type="checkbox" name="tawfeer_settings[media_convert_webp]" value="1" <?php checked(!empty($s['media_convert_webp'])); ?>>
                                استبدال JPEG/PNG بـ WebP (بما فيها الصور الأصغر من حد الحجم)
                            </label>
                            <p class="description">لا يتم تحويل SVG أو GIF أو الصور المتحركة.</p>
                        </td>
                    </tr>
                    <tr>
                        <th>حد الحجم للضغط (KB)</th>
                        <td>
                            <input type="number" min="50" step="1" class="small-text" name="tawfeer_settings[media_size_threshold_kb]" value="<?php echo esc_attr($s['media_size_threshold_kb']); ?>">
                            <p class="description">إذا تجاوز الملف هذا الحد بعد التحويل يُعاد ترميزه بجودة عالية، مع احترام أقصى بُعد إن وُجد.</p>
                        </td>
                    </tr>
                    <tr>
                        <th>جودة WebP</th>
                        <td>
                            <input type="number" min="85" max="95" step="1" class="small-text" name="tawfeer_settings[media_webp_quality]" value="<?php echo esc_attr($s['media_webp_quality']); ?>">
                            <p class="description">من 85 إلى 95 — الافتراضي 90 (فقدان بسيط جداً).</p>
                        </td>
                    </tr>
                    <tr>
                        <th>أقصى بُعد للصورة (px)</th>
                        <td>
                            <input type="number" min="0" step="1" class="small-text" name="tawfeer_settings[media_max_dimension]" value="<?php echo esc_attr($s['media_max_dimension']); ?>">
                            <p class="description">0 = بدون تصغير أبعاد. القيمة الافتراضية 2048 تقلل الصور الضخمة مع الحفاظ على الجودة.</p>
                        </td>
                    </tr>
                </table>
            <?php endif; ?>

            <?php
            // Persist fields from other tabs so saving one tab doesn't wipe others.
            $media_keys = array('media_optimize_enabled', 'media_convert_webp', 'media_size_threshold_kb', 'media_webp_quality', 'media_max_dimension');
            foreach ($s as $key => $val) {
                if ($tab === 'brand' && in_array($key, array_merge(array('logo_id', 'phone', 'whatsapp', 'copyright_text'), array_keys(tawfeer_color_fields())), true)) {
                    continue;
                }
                if ($tab === 'shipping' && in_array($key, array('country', 'governorate', 'village', 'shipping_fee', 'shipping_note', 'topbar_enabled'), true)) {
                    continue;
                }
                if ($tab === 'hours' && strpos($key, 'hours_') === 0) {
                    continue;
                }
                if ($tab === 'smtp' && in_array($key, array('orders_email', 'smtp_host', 'smtp_port', 'smtp_encryption', 'smtp_user', 'smtp_pass', 'smtp_from_email', 'smtp_from_name'), true)) {
                    continue;
                }
                if ($tab === 'seo' && in_array($key, array('seo_home_title', 'seo_home_desc', 'seo_home_keywords', 'seo_og_image'), true)) {
                    continue;
                }
                if ($tab === 'media' && in_array($key, $media_keys, true)) {
                    continue;
                }
                if ($key === 'smtp_pass') {
                    continue;
                }
                printf('<input type="hidden" name="tawfeer_settings[%s]" value="%s">', esc_attr($key), esc_attr((string) $val));
            }
            ?>

            <?php submit_button('حفظ الإعدادات'); ?>
        </form>
    </div>
    <?php
}
