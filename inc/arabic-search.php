<?php
/**
 * Arabic-aware product search: treats common letter variants as the same letter.
 *
 * أ إ آ ٱ → ا , ى ئ → ي , ة → ه , ؤ → و , and strips tashkeel and tatweel.
 *
 * @package Tawfeer
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Letter replacements applied to both the query and the stored text.
 *
 * @return array<string,string>
 */
function tawfeer_arabic_search_map() {
    return array(
        'أ' => 'ا',
        'إ' => 'ا',
        'آ' => 'ا',
        'ٱ' => 'ا',
        'ى' => 'ي',
        'ئ' => 'ي',
        'ؤ' => 'و',
        'ة' => 'ه',
        'ـ' => '',
    );
}

/**
 * Normalize Arabic text for comparison.
 *
 * @param string $text Text.
 * @return string
 */
function tawfeer_arabic_normalize($text) {
    $text = (string) $text;
    // Tashkeel (fatha, damma, kasra, shadda, sukun, tanween) and superscript alef.
    $text = preg_replace('/[\x{0610}-\x{061A}\x{064B}-\x{065F}\x{0670}\x{06D6}-\x{06ED}]/u', '', $text);
    $text = strtr($text, tawfeer_arabic_search_map());
    return trim(preg_replace('/\s+/u', ' ', $text));
}

/**
 * SQL expression that applies the same normalization to a column.
 *
 * @param string $column Safe column reference.
 * @return string
 */
function tawfeer_arabic_sql_normalize($column) {
    $sql = $column;
    foreach (tawfeer_arabic_search_map() as $from => $to) {
        $sql = "REPLACE({$sql}, '{$from}', '{$to}')";
    }
    return $sql;
}

/**
 * Whether a query is a product search that should use Arabic normalization.
 *
 * @param WP_Query $query Query.
 * @return bool
 */
function tawfeer_is_product_search($query) {
    $s = $query->get('s');
    if (!is_string($s) || trim($s) === '') {
        return false;
    }
    $type = $query->get('post_type');
    return $type === 'tawfeer_product' || (is_array($type) && in_array('tawfeer_product', $type, true));
}

/**
 * Replace the default search clause with a normalized one (all words must match).
 *
 * @param string   $search Search SQL.
 * @param WP_Query $query  Query.
 * @return string
 */
function tawfeer_arabic_posts_search($search, $query) {
    if (!tawfeer_is_product_search($query)) {
        return $search;
    }
    global $wpdb;

    $words = preg_split('/\s+/u', tawfeer_arabic_normalize($query->get('s')), -1, PREG_SPLIT_NO_EMPTY);
    if (!$words) {
        return $search;
    }

    $title   = tawfeer_arabic_sql_normalize("{$wpdb->posts}.post_title");
    $excerpt = tawfeer_arabic_sql_normalize("{$wpdb->posts}.post_excerpt");
    $content = tawfeer_arabic_sql_normalize("{$wpdb->posts}.post_content");

    $clauses = array();
    foreach ($words as $word) {
        $like      = '%' . $wpdb->esc_like($word) . '%';
        $clauses[] = $wpdb->prepare("({$title} LIKE %s OR {$excerpt} LIKE %s OR {$content} LIKE %s)", $like, $like, $like);
    }

    return ' AND (' . implode(' AND ', $clauses) . ') ';
}
add_filter('posts_search', 'tawfeer_arabic_posts_search', 10, 2);

/**
 * Relevance ordering that compares normalized title and text, so variant spellings still rank.
 *
 * @param string   $orderby ORDER BY SQL.
 * @param WP_Query $query   Query.
 * @return string
 */
function tawfeer_arabic_posts_orderby($orderby, $query) {
    if (!tawfeer_is_product_search($query) || $query->get('orderby') !== 'relevance') {
        return $orderby;
    }
    global $wpdb;

    $phrase = tawfeer_arabic_normalize($query->get('s'));
    $words  = preg_split('/\s+/u', $phrase, -1, PREG_SPLIT_NO_EMPTY);
    $title  = tawfeer_arabic_sql_normalize("{$wpdb->posts}.post_title");

    $parts   = array();
    $parts[] = $wpdb->prepare("({$title} LIKE %s)", $wpdb->esc_like($phrase) . '%');
    $parts[] = $wpdb->prepare("({$title} LIKE %s)", '%' . $wpdb->esc_like($phrase) . '%');
    if (count($words) > 1) {
        $all = array();
        foreach ($words as $word) {
            $all[] = $wpdb->prepare("{$title} LIKE %s", '%' . $wpdb->esc_like($word) . '%');
        }
        $parts[] = '(' . implode(' AND ', $all) . ')';
    }

    return 'CASE WHEN ' . implode(' THEN 3 WHEN ', $parts) . ' THEN 2 ELSE 1 END DESC, ' . "{$wpdb->posts}.post_date DESC";
}
add_filter('posts_orderby', 'tawfeer_arabic_posts_orderby', 10, 2);
