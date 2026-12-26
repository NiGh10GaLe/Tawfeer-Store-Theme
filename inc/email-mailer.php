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

    $phpmailer->CharSet     = 'UTF-8';
    $phpmailer->Encoding    = 'base64';
    $phpmailer->ContentType = 'text/html';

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

/**
 * Escape plain text for email HTML body.
 *
 * @param string $text Text.
 * @return string
 */
function tawfeer_email_text($text) {
    return esc_html(tawfeer_plain_text($text));
}

function tawfeer_build_order_email_html($order_id) {
    $s        = tawfeer_get_settings();
    $order_no = get_post_meta($order_id, '_tawfeer_order_number', true);
    $first    = get_post_meta($order_id, '_tawfeer_first_name', true);
    $last     = get_post_meta($order_id, '_tawfeer_last_name', true);
    $phone    = get_post_meta($order_id, '_tawfeer_phone', true);
    $address  = get_post_meta($order_id, '_tawfeer_address', true);
    $notes    = trim((string) get_post_meta($order_id, '_tawfeer_notes', true));
    $village  = get_post_meta($order_id, '_tawfeer_village', true);
    $gov      = get_post_meta($order_id, '_tawfeer_governorate', true);
    $subtotal = (float) get_post_meta($order_id, '_tawfeer_subtotal', true);
    $shipping = (float) get_post_meta($order_id, '_tawfeer_shipping', true);
    $total    = (float) get_post_meta($order_id, '_tawfeer_total', true);
    $items    = tawfeer_get_order_items($order_id);
    $logo     = tawfeer_logo_url();
    $date     = get_the_date('Y/m/d H:i', $order_id);
    $primary  = !empty($s['brand_primary']) ? $s['brand_primary'] : '#1a4d56';
    $accent   = !empty($s['brand_accent']) ? $s['brand_accent'] : '#c4783a';

    $rows = '';
    foreach ($items as $item) {
        $name = tawfeer_email_text($item['name']);
        if (!empty($item['unit'])) {
            $name .= ' <span style="color:#64748b;font-size:12px;">(' . tawfeer_email_text($item['unit']) . ')</span>';
        }
        $rows .= '
          <tr>
            <td class="tf-stack" style="padding:12px 10px;border-bottom:1px solid #e2e8f0;font-size:14px;line-height:1.5;color:#0f172a;">' . $name . '</td>
            <td class="tf-stack" style="padding:12px 10px;border-bottom:1px solid #e2e8f0;font-size:14px;line-height:1.5;color:#0f172a;text-align:center;width:70px;">' . (int) $item['qty'] . '</td>
            <td class="tf-stack" style="padding:12px 10px;border-bottom:1px solid #e2e8f0;font-size:14px;line-height:1.5;color:#0f172a;text-align:center;width:110px;white-space:nowrap;">' . tawfeer_email_text(tawfeer_money($item['line'])) . '</td>
          </tr>';
    }

    return '<!DOCTYPE html>
<html lang="ar" dir="rtl" xmlns="http://www.w3.org/1999/xhtml">
<head>
<meta charset="UTF-8">
<meta http-equiv="Content-Type" content="text/html; charset=UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="x-apple-disable-message-reformatting">
<meta name="format-detection" content="telephone=no,address=no,email=no,date=no,url=no">
<title>طلب جديد</title>
<!--[if mso]>
<style type="text/css">
  table, td { font-family: Arial, sans-serif !important; }
</style>
<![endif]-->
<style type="text/css">
  html, body { margin:0 !important; padding:0 !important; width:100% !important; height:100% !important; }
  body { -webkit-text-size-adjust:100%; -ms-text-size-adjust:100%; }
  table, td { border-collapse:collapse; mso-table-lspace:0pt; mso-table-rspace:0pt; }
  img { border:0; outline:none; text-decoration:none; -ms-interpolation-mode:bicubic; max-width:100%; height:auto; display:block; }
  a { text-decoration:none; }
  .tf-wrapper { width:100% !important; }
  .tf-card { width:100% !important; max-width:600px !important; }
  @media only screen and (max-width:620px) {
    .tf-pad { padding-left:12px !important; padding-right:12px !important; }
    .tf-body-pad { padding:16px 14px !important; }
    .tf-title { font-size:18px !important; }
    .tf-stack { display:block !important; width:100% !important; text-align:right !important; box-sizing:border-box !important; }
    .tf-stack-qty, .tf-stack-price { text-align:right !important; padding-top:0 !important; border-bottom:0 !important; }
    .tf-head-cell { display:none !important; }
    .tf-item-card { border:1px solid #e2e8f0 !important; border-radius:10px !important; margin-bottom:10px !important; }
  }
</style>
</head>
<body dir="rtl" style="margin:0;padding:0;width:100%;background-color:#f1f5f9;font-family:Tahoma,Arial,sans-serif;color:#0f172a;">
  <div dir="rtl" style="display:none;font-size:1px;line-height:1px;max-height:0;max-width:0;opacity:0;overflow:hidden;mso-hide:all;">
    طلب جديد #' . tawfeer_email_text($order_no) . ' من متجر توفير
  </div>

  <table role="presentation" class="tf-wrapper" width="100%" border="0" cellpadding="0" cellspacing="0" style="width:100%;background-color:#f1f5f9;margin:0;padding:0;">
    <tr>
      <td align="center" valign="top" class="tf-pad" style="padding:20px 12px;">
        <!--[if mso]>
        <table role="presentation" border="0" cellspacing="0" cellpadding="0" width="600" align="center"><tr><td>
        <![endif]-->
        <table role="presentation" class="tf-card" border="0" cellpadding="0" cellspacing="0" width="100%" style="width:100%;max-width:600px;background-color:#ffffff;border:1px solid #e2e8f0;border-radius:14px;overflow:hidden;">
          <tr>
            <td align="center" style="padding:24px 20px 18px;background-color:#ffffff;border-bottom:3px solid ' . esc_attr($primary) . ';">
              <img src="' . esc_url($logo) . '" width="72" alt="توفير" style="width:72px;height:auto;margin:0 auto 12px;background-color:#ffffff;border-radius:50%;">
              <div class="tf-title" style="font-size:20px;line-height:1.45;font-weight:700;color:' . esc_attr($primary) . ';text-align:center;">طلب جديد من متجر توفير</div>
            </td>
          </tr>

          <tr>
            <td class="tf-body-pad" dir="rtl" style="padding:22px 20px;text-align:right;direction:rtl;font-size:15px;line-height:1.7;">
              <p style="margin:0 0 8px;text-align:right;"><strong>رقم الطلب:</strong> #' . tawfeer_email_text($order_no) . '</p>
              <p style="margin:0 0 8px;text-align:right;"><strong>التاريخ:</strong> ' . tawfeer_email_text($date) . '</p>
              <p style="margin:0 0 8px;text-align:right;"><strong>العميل:</strong> ' . tawfeer_email_text(trim($first . ' ' . $last)) . '</p>
              <p style="margin:0 0 8px;text-align:right;"><strong>الهاتف:</strong> <a href="tel:' . esc_attr($phone) . '" style="color:' . esc_attr($primary) . ';direction:ltr;unicode-bidi:embed;display:inline-block;">' . tawfeer_email_text($phone) . '</a></p>
              <p style="margin:0 0 ' . ($notes !== '' ? '8' : '18') . 'px;text-align:right;"><strong>العنوان:</strong> ' . tawfeer_email_text($address) . ' — ' . tawfeer_email_text($village) . '، ' . tawfeer_email_text($gov) . '</p>
              ' . ($notes !== '' ? '<p style="margin:0 0 18px;text-align:right;"><strong>ملاحظات:</strong> ' . nl2br(tawfeer_email_text($notes)) . '</p>' : '') . '

              <table role="presentation" width="100%" border="0" cellpadding="0" cellspacing="0" style="width:100%;border:1px solid #e2e8f0;border-radius:10px;overflow:hidden;">
                <tr style="background-color:#f8fafc;">
                  <th class="tf-head-cell" align="right" style="padding:10px;font-size:13px;color:#475569;text-align:right;">المنتج</th>
                  <th class="tf-head-cell" align="center" style="padding:10px;font-size:13px;color:#475569;text-align:center;width:70px;">الكمية</th>
                  <th class="tf-head-cell" align="center" style="padding:10px;font-size:13px;color:#475569;text-align:center;width:110px;">الإجمالي</th>
                </tr>
                ' . $rows . '
              </table>

              <table role="presentation" width="100%" border="0" cellpadding="0" cellspacing="0" style="width:100%;margin-top:16px;">
                <tr>
                  <td style="padding:4px 0;font-size:15px;text-align:right;">المجموع الفرعي</td>
                  <td style="padding:4px 0;font-size:15px;text-align:left;white-space:nowrap;"><strong>' . tawfeer_email_text(tawfeer_money($subtotal)) . '</strong></td>
                </tr>
                <tr>
                  <td style="padding:4px 0;font-size:15px;text-align:right;">رسوم التوصيل</td>
                  <td style="padding:4px 0;font-size:15px;text-align:left;white-space:nowrap;"><strong>' . tawfeer_email_text(tawfeer_money($shipping)) . '</strong></td>
                </tr>
                <tr>
                  <td style="padding:10px 0 0;font-size:17px;text-align:right;border-top:1px solid #e2e8f0;"><strong>الإجمالي النهائي</strong></td>
                  <td style="padding:10px 0 0;font-size:17px;text-align:left;border-top:1px solid #e2e8f0;white-space:nowrap;"><strong style="color:' . esc_attr($accent) . ';">' . tawfeer_email_text(tawfeer_money($total)) . '</strong></td>
                </tr>
              </table>

              <p style="margin:16px 0 0;color:#64748b;font-size:14px;text-align:right;">الدفع عند الاستلام (COD)</p>
            </td>
          </tr>

          <tr>
            <td align="center" style="padding:14px 16px;background-color:#f8fafc;border-top:1px solid #e2e8f0;color:#64748b;font-size:12px;line-height:1.6;text-align:center;">
              متجر توفير — ' . tawfeer_email_text($s['village']) . '، ' . tawfeer_email_text($s['governorate']) . '<br>
              هاتف: <span style="direction:ltr;unicode-bidi:embed;display:inline-block;">' . tawfeer_email_text($s['phone']) . '</span>
            </td>
          </tr>
        </table>
        <!--[if mso]>
        </td></tr></table>
        <![endif]-->
      </td>
    </tr>
  </table>
</body>
</html>';
}

function tawfeer_send_order_email($order_id) {
    $s        = tawfeer_get_settings();
    $to       = $s['orders_email'] ?: get_option('admin_email');
    $order_no = get_post_meta($order_id, '_tawfeer_order_number', true);
    $subject  = sprintf('طلب جديد #%s — متجر توفير', $order_no);
    $headers  = array(
        'Content-Type: text/html; charset=UTF-8',
        'Content-Language: ar',
        'Reply-To: ' . (get_post_meta($order_id, '_tawfeer_phone', true) ?: $to),
    );

    return wp_mail($to, $subject, tawfeer_build_order_email_html($order_id), $headers);
}

function tawfeer_send_test_email() {
    $s       = tawfeer_get_settings();
    $to      = $s['orders_email'] ?: get_option('admin_email');
    $subject = 'بريد تجريبي — متجر توفير';
    $body    = '<div dir="rtl" style="font-family:Tahoma,Arial,sans-serif;padding:20px;text-align:right;direction:rtl;max-width:600px;margin:0 auto;">هذا بريد تجريبي للتأكد من إعدادات SMTP لمتجر توفير.</div>';
    $headers = array('Content-Type: text/html; charset=UTF-8', 'Content-Language: ar');
    return wp_mail($to, $subject, $body, $headers);
}
