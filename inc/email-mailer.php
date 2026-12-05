<?php
/**
 * SMTP + RTL order email template.
 *
 * @package Tawfeer
 */

if (!defined('ABSPATH')) {
    exit;
}

function tawfeer_phpmailer_init($phpmailer) {
    $s = tawfeer_get_settings();
    if (empty($s['smtp_host'])) {
        return;
    }

    $phpmailer->isSMTP();
    $phpmailer->Host       = $s['smtp_host'];
    $phpmailer->Port       = (int) $s['smtp_port'];
    $phpmailer->SMTPAuth   = !empty($s['smtp_user']);
    $phpmailer->Username   = $s['smtp_user'];
    $phpmailer->Password   = $s['smtp_pass'];
    $phpmailer->From       = $s['smtp_from_email'] ?: $s['orders_email'];
    $phpmailer->FromName   = $s['smtp_from_name'] ?: 'متجر توفير';
    $phpmailer->CharSet    = 'UTF-8';

    if ($s['smtp_encryption'] === 'ssl') {
        $phpmailer->SMTPSecure = 'ssl';
    } elseif ($s['smtp_encryption'] === 'tls') {
        $phpmailer->SMTPSecure = 'tls';
    } else {
        $phpmailer->SMTPSecure = '';
        $phpmailer->SMTPAutoTLS = false;
    }
}
add_action('phpmailer_init', 'tawfeer_phpmailer_init');

function tawfeer_build_order_email_html($order_id) {
    $s          = tawfeer_get_settings();
    $order_no   = get_post_meta($order_id, '_tawfeer_order_number', true);
    $first      = get_post_meta($order_id, '_tawfeer_first_name', true);
    $last       = get_post_meta($order_id, '_tawfeer_last_name', true);
    $phone      = get_post_meta($order_id, '_tawfeer_phone', true);
    $address    = get_post_meta($order_id, '_tawfeer_address', true);
    $village    = get_post_meta($order_id, '_tawfeer_village', true);
    $gov        = get_post_meta($order_id, '_tawfeer_governorate', true);
    $subtotal   = (float) get_post_meta($order_id, '_tawfeer_subtotal', true);
    $shipping   = (float) get_post_meta($order_id, '_tawfeer_shipping', true);
    $total      = (float) get_post_meta($order_id, '_tawfeer_total', true);
    $items_json = get_post_meta($order_id, '_tawfeer_items', true);
    $items      = json_decode((string) $items_json, true);
    if (!is_array($items)) {
        $items = array();
    }

    $logo = tawfeer_logo_url();
    $date = get_the_date('Y/m/d H:i', $order_id);

    $rows = '';
    foreach ($items as $item) {
        $rows .= '<tr>'
            . '<td style="padding:10px;border-bottom:1px solid #e2e8f0;">' . esc_html($item['name']) . (!empty($item['unit']) ? ' <small>(' . esc_html($item['unit']) . ')</small>' : '') . '</td>'
            . '<td style="padding:10px;border-bottom:1px solid #e2e8f0;text-align:center;">' . intval($item['qty']) . '</td>'
            . '<td style="padding:10px;border-bottom:1px solid #e2e8f0;text-align:left;">' . esc_html(tawfeer_money($item['line'])) . '</td>'
            . '</tr>';
    }

    return '<!DOCTYPE html><html lang="ar" dir="rtl"><head><meta charset="UTF-8"><title>طلب جديد</title></head>
    <body style="margin:0;background:#f8fafc;font-family:Tahoma,Arial,sans-serif;color:#0f172a;">
    <table width="100%" cellpadding="0" cellspacing="0" style="background:#f8fafc;padding:24px 12px;">
      <tr><td align="center">
        <table width="600" cellpadding="0" cellspacing="0" style="background:#ffffff;border-radius:14px;overflow:hidden;border:1px solid #e2e8f0;">
          <tr><td style="background:#1a4d56;padding:20px;text-align:center;">
            <img src="' . esc_url($logo) . '" alt="توفير" width="88" style="border-radius:50%;display:block;margin:0 auto 10px;">
            <div style="color:#fff;font-size:20px;font-weight:bold;">طلب جديد من متجر توفير</div>
          </td></tr>
          <tr><td style="padding:22px;">
            <p style="margin:0 0 8px;"><strong>رقم الطلب:</strong> #' . esc_html($order_no) . '</p>
            <p style="margin:0 0 8px;"><strong>التاريخ:</strong> ' . esc_html($date) . '</p>
            <p style="margin:0 0 8px;"><strong>العميل:</strong> ' . esc_html($first . ' ' . $last) . '</p>
            <p style="margin:0 0 8px;"><strong>الهاتف:</strong> <a href="tel:' . esc_attr($phone) . '">' . esc_html($phone) . '</a></p>
            <p style="margin:0 0 16px;"><strong>العنوان:</strong> ' . esc_html($address) . ' — ' . esc_html($village) . '، ' . esc_html($gov) . '</p>
            <table width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;">
              <tr style="background:#f1f5f9;">
                <th style="padding:10px;text-align:right;">المنتج</th>
                <th style="padding:10px;">الكمية</th>
                <th style="padding:10px;text-align:left;">الإجمالي</th>
              </tr>
              ' . $rows . '
            </table>
            <p style="margin:16px 0 4px;">المجموع الفرعي: <strong>' . esc_html(tawfeer_money($subtotal)) . '</strong></p>
            <p style="margin:0 0 4px;">رسوم التوصيل: <strong>' . esc_html(tawfeer_money($shipping)) . '</strong></p>
            <p style="margin:0 0 4px;font-size:18px;">الإجمالي النهائي: <strong style="color:#c4783a;">' . esc_html(tawfeer_money($total)) . '</strong></p>
            <p style="margin:12px 0 0;color:#64748b;">الدفع عند الاستلام (COD)</p>
          </td></tr>
          <tr><td style="background:#f8fafc;padding:14px;text-align:center;color:#64748b;font-size:13px;">
            متجر توفير — ' . esc_html($s['village']) . '، ' . esc_html($s['governorate']) . '<br>
            هاتف: ' . esc_html($s['phone']) . '
          </td></tr>
        </table>
      </td></tr>
    </table>
    </body></html>';
}

function tawfeer_send_order_email($order_id) {
    $s        = tawfeer_get_settings();
    $to       = $s['orders_email'] ?: get_option('admin_email');
    $order_no = get_post_meta($order_id, '_tawfeer_order_number', true);
    $subject  = sprintf('طلب جديد #%s — متجر توفير', $order_no);
    $headers  = array(
        'Content-Type: text/html; charset=UTF-8',
        'Reply-To: ' . (get_post_meta($order_id, '_tawfeer_phone', true) ?: $to),
    );

    return wp_mail($to, $subject, tawfeer_build_order_email_html($order_id), $headers);
}

function tawfeer_send_test_email() {
    $s       = tawfeer_get_settings();
    $to      = $s['orders_email'] ?: get_option('admin_email');
    $subject = 'بريد تجريبي — متجر توفير';
    $body    = '<div dir="rtl" style="font-family:Tahoma,Arial,sans-serif;padding:20px;">هذا بريد تجريبي للتأكد من إعدادات SMTP لمتجر توفير.</div>';
    $headers = array('Content-Type: text/html; charset=UTF-8');
    return wp_mail($to, $subject, $body, $headers);
}
