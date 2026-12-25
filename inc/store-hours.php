<?php
/**
 * Store ordering hours: schedule from settings, open/closed state, and customer messages.
 *
 * @package Tawfeer
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Week days in Egyptian order (Saturday first), keyed by settings slug.
 *
 * @return array<string,array{label:string,w:int}> w = PHP date('w') (0 = Sunday).
 */
function tawfeer_hours_days() {
    return array(
        'sat' => array('label' => 'السبت', 'w' => 6),
        'sun' => array('label' => 'الأحد', 'w' => 0),
        'mon' => array('label' => 'الاثنين', 'w' => 1),
        'tue' => array('label' => 'الثلاثاء', 'w' => 2),
        'wed' => array('label' => 'الأربعاء', 'w' => 3),
        'thu' => array('label' => 'الخميس', 'w' => 4),
        'fri' => array('label' => 'الجمعة', 'w' => 5),
    );
}

/**
 * Default hours-related settings (merged into tawfeer_default_settings()).
 *
 * @return array
 */
function tawfeer_hours_default_settings() {
    $out = array(
        'hours_enabled'        => 1,
        'hours_paused'         => 0,
        'hours_closed_message' => 'تقدر تضيف للسلة في أي وقت. إتمام الطلب متاح {hours} بتوقيت مصر.',
        'hours_paused_message' => 'استقبال الطلبات متوقف مؤقتًا. تقدر تضيف للسلة وتكمل الطلب أول ما نرجع.',
    );
    foreach (array_keys(tawfeer_hours_days()) as $day) {
        $out['hours_' . $day . '_on']    = 1;
        $out['hours_' . $day . '_open']  = '10:00';
        $out['hours_' . $day . '_close'] = '00:00';
    }
    return $out;
}

/**
 * Sanitize an "HH:MM" value.
 *
 * @param mixed  $value    Raw value.
 * @param string $fallback Used when invalid.
 * @return string
 */
function tawfeer_hours_sanitize_time($value, $fallback) {
    $value = trim((string) $value);
    if (preg_match('/^([01]?\d|2[0-3]):([0-5]\d)$/', $value, $m)) {
        return sprintf('%02d:%02d', (int) $m[1], (int) $m[2]);
    }
    return $fallback;
}

/**
 * "HH:MM" to minutes since midnight.
 *
 * @param string $time Time.
 * @return int
 */
function tawfeer_hours_minutes($time) {
    list($h, $m) = array_map('intval', explode(':', $time . ':0'));
    return $h * 60 + $m;
}

/**
 * Current time in the store timezone.
 *
 * @return DateTime
 */
function tawfeer_hours_now() {
    try {
        return new DateTime('now', new DateTimeZone('Africa/Cairo'));
    } catch (Exception $e) {
        return new DateTime('now');
    }
}

/**
 * Weekly schedule from settings.
 *
 * Close <= open means the window runs past midnight into the next day; open == close means 24 hours.
 *
 * @return array<string,array{on:bool,open:int,close:int,open_str:string,close_str:string}>
 */
function tawfeer_hours_schedule() {
    $s   = tawfeer_get_settings();
    $out = array();
    foreach (array_keys(tawfeer_hours_days()) as $day) {
        $open  = tawfeer_hours_sanitize_time($s['hours_' . $day . '_open'], '10:00');
        $close = tawfeer_hours_sanitize_time($s['hours_' . $day . '_close'], '00:00');
        $out[$day] = array(
            'on'        => !empty($s['hours_' . $day . '_on']),
            'open'      => tawfeer_hours_minutes($open),
            'close'     => tawfeer_hours_minutes($close),
            'open_str'  => $open,
            'close_str' => $close,
        );
    }
    return $out;
}

/**
 * Settings slug for a PHP date('w') value.
 *
 * @param int $w Day of week (0 = Sunday).
 * @return string
 */
function tawfeer_hours_day_slug($w) {
    foreach (tawfeer_hours_days() as $slug => $day) {
        if ($day['w'] === (int) $w) {
            return $slug;
        }
    }
    return 'sat';
}

/**
 * Whether the store accepts orders at a given moment, by schedule only.
 *
 * @param DateTime $at Moment in store timezone.
 * @return bool
 */
function tawfeer_hours_open_at($at) {
    $schedule  = tawfeer_hours_schedule();
    $minute    = (int) $at->format('G') * 60 + (int) $at->format('i');
    $today     = $schedule[tawfeer_hours_day_slug((int) $at->format('w'))];
    $yesterday = $schedule[tawfeer_hours_day_slug(((int) $at->format('w') + 6) % 7)];

    if ($today['on']) {
        if ($today['open'] === $today['close']) {
            return true;
        }
        if ($today['close'] > $today['open'] && $minute >= $today['open'] && $minute < $today['close']) {
            return true;
        }
        if ($today['close'] < $today['open'] && $minute >= $today['open']) {
            return true;
        }
    }
    // Spill-over from yesterday's window that crossed midnight.
    if ($yesterday['on'] && $yesterday['close'] < $yesterday['open'] && $minute < $yesterday['close']) {
        return true;
    }
    return false;
}

/**
 * Whether the store currently accepts orders.
 *
 * @return bool
 */
function tawfeer_is_store_open() {
    $s = tawfeer_get_settings();
    if (!empty($s['hours_paused'])) {
        return false;
    }
    if (empty($s['hours_enabled'])) {
        return true;
    }
    return tawfeer_hours_open_at(tawfeer_hours_now());
}

/**
 * Human Arabic time, e.g. "10 صباحًا", "5:30 مساءً", "12 منتصف الليل".
 *
 * @param string $time "HH:MM".
 * @return string
 */
function tawfeer_hours_format_time($time) {
    $min = tawfeer_hours_minutes($time);
    $h   = intdiv($min, 60);
    $m   = $min % 60;
    if ($h === 0 && $m === 0) {
        return '12 منتصف الليل';
    }
    if ($h === 12 && $m === 0) {
        return '12 ظهرًا';
    }
    if ($h < 12) {
        $period = $h < 5 && $h > 0 ? 'بعد منتصف الليل' : 'صباحًا';
    } elseif ($h < 17) {
        $period = 'ظهرًا';
    } else {
        $period = 'مساءً';
    }
    $h12 = $h % 12 === 0 ? 12 : $h % 12;
    return ($m ? sprintf('%d:%02d', $h12, $m) : (string) $h12) . ' ' . $period;
}

/**
 * Window text for one day, e.g. "من 10 صباحًا إلى 12 منتصف الليل".
 *
 * @param array $day Schedule entry.
 * @return string
 */
function tawfeer_hours_window_label($day) {
    if ($day['open'] === $day['close']) {
        return 'طوال اليوم';
    }
    return 'من ' . tawfeer_hours_format_time($day['open_str']) . ' إلى ' . tawfeer_hours_format_time($day['close_str']);
}

/**
 * Summary of the weekly schedule, e.g. "يوميًا من 10 صباحًا إلى 12 منتصف الليل".
 *
 * @return string
 */
function tawfeer_hours_summary() {
    $days     = tawfeer_hours_days();
    $schedule = tawfeer_hours_schedule();
    $groups   = array();
    $off      = array();

    foreach ($schedule as $slug => $day) {
        if (!$day['on']) {
            $off[] = $days[$slug]['label'];
            continue;
        }
        $label = tawfeer_hours_window_label($day);
        $groups[$label][] = $days[$slug]['label'];
    }

    if (!$groups) {
        return '';
    }
    if (count($groups) === 1 && !$off) {
        return 'يوميًا ' . key($groups);
    }

    $parts = array();
    foreach ($groups as $label => $names) {
        $parts[] = implode(' و', $names) . ' ' . $label;
    }
    $text = implode('، ', $parts);
    if ($off) {
        $text .= ' (' . implode(' و', $off) . ' إجازة)';
    }
    return $text;
}

/**
 * Next moment ordering opens, as Arabic text ("النهارده 10 صباحًا", "بكرة ...", "يوم الجمعة ...").
 *
 * @return string Empty when the schedule never opens.
 */
function tawfeer_hours_next_opening() {
    $days     = tawfeer_hours_days();
    $schedule = tawfeer_hours_schedule();
    $now      = tawfeer_hours_now();
    $minute   = (int) $now->format('G') * 60 + (int) $now->format('i');

    for ($offset = 0; $offset <= 7; $offset++) {
        $w    = ((int) $now->format('w') + $offset) % 7;
        $slug = tawfeer_hours_day_slug($w);
        $day  = $schedule[$slug];
        if (!$day['on'] || ($offset === 0 && $day['open'] <= $minute)) {
            continue;
        }
        $time = tawfeer_hours_format_time($day['open_str']);
        if ($offset === 0) {
            return 'النهارده ' . $time;
        }
        if ($offset === 1) {
            return 'بكرة ' . $time;
        }
        return 'يوم ' . $days[$slug]['label'] . ' ' . $time;
    }
    return '';
}

/**
 * Legacy shape used by templates and the front-end payload.
 *
 * @return array{timezone:string,label:string}
 */
function tawfeer_store_hours() {
    return array(
        'timezone' => 'Africa/Cairo',
        'label'    => tawfeer_hours_summary(),
    );
}

/**
 * Message shown to customers while ordering is unavailable.
 *
 * @return string
 */
function tawfeer_store_closed_message() {
    $s = tawfeer_get_settings();
    if (!empty($s['hours_paused'])) {
        $msg = trim((string) $s['hours_paused_message']);
        return $msg !== '' ? $msg : tawfeer_hours_default_settings()['hours_paused_message'];
    }
    $msg = trim((string) $s['hours_closed_message']);
    if ($msg === '') {
        $msg = tawfeer_hours_default_settings()['hours_closed_message'];
    }
    return trim(strtr($msg, array(
        '{hours}' => tawfeer_hours_summary(),
        '{next}'  => tawfeer_hours_next_opening(),
    )));
}

/**
 * Closed-hours alert. Always rendered (hidden while open) so the cart refresh can toggle it on cached pages.
 */
function tawfeer_the_store_hours_notice() {
    $open = tawfeer_is_store_open();
    echo '<div class="tf-alert tf-alert--closed" role="status" data-tf-store-notice' . ($open ? ' hidden' : '') . '>';
    tawfeer_the_icon('clock', array('size' => 18));
    echo '<span data-tf-store-notice-text>' . esc_html($open ? '' : tawfeer_store_closed_message()) . '</span>';
    echo '</div>';
}

/**
 * Purge the page cache after hours settings change so cached pages pick up the new state.
 */
function tawfeer_hours_purge_cache() {
    if (function_exists('rocket_clean_domain')) {
        rocket_clean_domain();
    }
}
add_action('update_option_tawfeer_settings', 'tawfeer_hours_purge_cache');
