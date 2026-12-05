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
    $out['brand_primary']   = isset($input['brand_primary']) ? sanitize_hex_color($input['brand_primary']) : $defaults['brand_primary'];
    $out['brand_accent']    = isset($input['brand_accent']) ? sanitize_hex_color($input['brand_accent']) : $defaults['brand_accent'];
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

    if (!$out['brand_primary']) {
        $out['brand_primary'] = $defaults['brand_primary'];
    }
    if (!$out['brand_accent']) {
        $out['brand_accent'] = $defaults['brand_accent'];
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
                    <tr>
                        <th>اللون الأساسي</th>
                        <td><input type="text" class="tawfeer-color" name="tawfeer_settings[brand_primary]" value="<?php echo esc_attr($s['brand_primary']); ?>"></td>
                    </tr>
                    <tr>
                        <th>اللون الثانوي</th>
                        <td><input type="text" class="tawfeer-color" name="tawfeer_settings[brand_accent]" value="<?php echo esc_attr($s['brand_accent']); ?>"></td>
                    </tr>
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
                    <tr><th>نص تنبيه التوصيل</th><td><textarea class="large-text" rows="3" name="tawfeer_settings[shipping_note]"><?php echo esc_textarea($s['shipping_note']); ?></textarea></td></tr>
                </table>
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
                if ($tab === 'brand' && in_array($key, array('logo_id', 'brand_primary', 'brand_accent', 'phone', 'whatsapp', 'copyright_text'), true)) {
                    continue;
                }
                if ($tab === 'shipping' && in_array($key, array('country', 'governorate', 'village', 'shipping_fee', 'shipping_note'), true)) {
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
