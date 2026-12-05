<?php
/**
 * Media optimizer — convert eligible uploads to WebP via Imagick
 * and lightly recompress when over the configured size threshold.
 *
 * @package Tawfeer
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Whether Imagick exists and can write WebP.
 */
function tawfeer_media_imagick_ready() {
    static $ready = null;
    if ($ready !== null) {
        return $ready;
    }

    $ready = false;

    if (!extension_loaded('imagick') || !class_exists('Imagick')) {
        return $ready;
    }

    if (!class_exists('WP_Image_Editor_Imagick', false)) {
        require_once ABSPATH . WPINC . '/class-wp-image-editor.php';
        require_once ABSPATH . WPINC . '/class-wp-image-editor-imagick.php';
    }

    if (!class_exists('WP_Image_Editor_Imagick') || !WP_Image_Editor_Imagick::test()) {
        return $ready;
    }

    try {
        if (method_exists('WP_Image_Editor_Imagick', 'supports_mime_type')
            && WP_Image_Editor_Imagick::supports_mime_type('image/webp')
        ) {
            $ready = true;
            return $ready;
        }
        $formats = Imagick::queryFormats('WEBP');
        $ready   = !empty($formats);
    } catch (Exception $e) {
        $ready = false;
    }

    return $ready;
}

/**
 * Media optimizer settings (merged with theme defaults).
 */
function tawfeer_media_settings() {
    $s = tawfeer_get_settings();
    return array(
        'enabled'         => !empty($s['media_optimize_enabled']),
        'convert_webp'    => !empty($s['media_convert_webp']),
        'threshold_kb'    => max(50, (int) ($s['media_size_threshold_kb'] ?? 512)),
        'quality'         => min(95, max(85, (int) ($s['media_webp_quality'] ?? 90))),
        'max_dimension'   => max(0, (int) ($s['media_max_dimension'] ?? 2048)),
    );
}

/**
 * MIME types eligible for WebP conversion / optimization.
 */
function tawfeer_media_eligible_mimes() {
    return array(
        'image/jpeg',
        'image/jpg',
        'image/png',
        'image/webp',
    );
}

/**
 * MIME types that must never be converted or recompressed.
 */
function tawfeer_media_skip_mimes() {
    return array(
        'image/svg+xml',
        'image/gif',
        'image/x-icon',
        'image/vnd.microsoft.icon',
        'application/pdf',
    );
}

/**
 * Whether the upload was started from the SEO settings screen (OG image).
 *
 * async-upload.php keeps the settings page as HTTP referer when using wp.media.
 *
 * @return bool
 */
function tawfeer_media_upload_from_seo_settings() {
    $ref = isset($_SERVER['HTTP_REFERER']) ? wp_unslash($_SERVER['HTTP_REFERER']) : '';
    if ($ref === '') {
        return false;
    }
    if (strpos($ref, 'page=tawfeer-settings') === false) {
        return false;
    }
    return strpos($ref, 'tab=seo') !== false;
}

/**
 * Whether the current upload/edit request must keep the original format (no WebP).
 *
 * Used for the default OG share image (JPG required by some social crawlers).
 *
 * @param int $attachment_id Optional attachment ID.
 * @return bool
 */
function tawfeer_media_skip_webp($attachment_id = 0) {
    if (!empty($GLOBALS['tawfeer_skip_webp'])) {
        return true;
    }
    if (!empty($_REQUEST['tawfeer_skip_webp'])) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        return true;
    }
    if (tawfeer_media_upload_from_seo_settings()) {
        return true;
    }
    $attachment_id = absint($attachment_id);
    if ($attachment_id && get_post_meta($attachment_id, '_tawfeer_skip_webp', true)) {
        return true;
    }
    return false;
}

/**
 * Force the skip flag as early as possible in the upload lifecycle.
 *
 * @param array $file File array.
 * @return array
 */
function tawfeer_media_skip_webp_prefilter($file) {
    if (tawfeer_media_skip_webp()) {
        $GLOBALS['tawfeer_skip_webp'] = true;
    }
    return $file;
}
add_filter('wp_handle_upload_prefilter', 'tawfeer_media_skip_webp_prefilter');

/**
 * Mark an attachment so future regenerations never convert it to WebP.
 *
 * @param int $attachment_id Attachment ID.
 */
function tawfeer_media_mark_skip_webp($attachment_id) {
    $attachment_id = absint($attachment_id);
    if ($attachment_id) {
        update_post_meta($attachment_id, '_tawfeer_skip_webp', 1);
    }
}

/**
 * Persist skip flag when media is uploaded from the OG image picker.
 *
 * @param int $attachment_id Attachment ID.
 */
function tawfeer_media_mark_skip_webp_on_upload($attachment_id) {
    if (tawfeer_media_skip_webp()) {
        tawfeer_media_mark_skip_webp($attachment_id);
    }
}
add_action('add_attachment', 'tawfeer_media_mark_skip_webp_on_upload');

/**
 * Skip WebP output formats while generating sizes for protected attachments.
 *
 * @param array $sizes          Sizes.
 * @param array $metadata       Metadata.
 * @param int   $attachment_id  Attachment ID.
 * @return array
 */
function tawfeer_media_skip_webp_during_sizes($sizes, $metadata, $attachment_id) {
    if (tawfeer_media_skip_webp($attachment_id)) {
        $GLOBALS['tawfeer_skip_webp'] = true;
    }
    return $sizes;
}
add_filter('intermediate_image_sizes_advanced', 'tawfeer_media_skip_webp_during_sizes', 10, 3);

/**
 * Clear the temporary skip flag after metadata generation.
 *
 * @param array $metadata      Metadata.
 * @param int   $attachment_id Attachment ID.
 * @return array
 */
function tawfeer_media_clear_skip_webp_flag($metadata, $attachment_id) {
    // Keep request-level skips active for the whole upload request.
    if (!empty($_REQUEST['tawfeer_skip_webp']) || tawfeer_media_upload_from_seo_settings()) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        return $metadata;
    }
    unset($GLOBALS['tawfeer_skip_webp']);
    return $metadata;
}
add_filter('wp_generate_attachment_metadata', 'tawfeer_media_clear_skip_webp_flag', 999, 2);

/**
 * Prefer Imagick for all WP image edits.
 *
 * @param array $editors Editors.
 * @return array
 */
function tawfeer_prefer_imagick_editor($editors) {
    if (tawfeer_media_imagick_ready()) {
        return array('WP_Image_Editor_Imagick', 'WP_Image_Editor_GD');
    }
    return $editors;
}
add_filter('wp_image_editors', 'tawfeer_prefer_imagick_editor');

/**
 * Force generated intermediate sizes to WebP when conversion is on.
 *
 * @param array $formats Map of input mime => output mime.
 * @return array
 */
function tawfeer_image_editor_output_format($formats) {
    $settings = tawfeer_media_settings();
    if (!$settings['enabled'] || !$settings['convert_webp'] || !tawfeer_media_imagick_ready()) {
        return $formats;
    }
    if (tawfeer_media_skip_webp()) {
        return $formats;
    }
    $formats['image/jpeg'] = 'image/webp';
    $formats['image/jpg']  = 'image/webp';
    $formats['image/png']  = 'image/webp';
    $formats['image/webp'] = 'image/webp';
    return $formats;
}
add_filter('image_editor_output_format', 'tawfeer_image_editor_output_format');

/**
 * Apply configured quality to the image editor (including WebP).
 *
 * @param int    $quality Quality 0–100.
 * @param string $mime    Mime type being saved.
 * @return int
 */
function tawfeer_editor_set_quality($quality, $mime = '') {
    $settings = tawfeer_media_settings();
    if (!$settings['enabled'] || !tawfeer_media_imagick_ready()) {
        return $quality;
    }
    if ($mime === '' || strpos((string) $mime, 'image/') === 0) {
        return (int) $settings['quality'];
    }
    return $quality;
}
add_filter('wp_editor_set_quality', 'tawfeer_editor_set_quality', 10, 2);
add_filter('jpeg_quality', function ($quality) {
    return tawfeer_editor_set_quality($quality, 'image/jpeg');
});

/**
 * Detect multi-frame / animated images with Imagick.
 *
 * @param string $file Absolute path.
 * @return bool
 */
function tawfeer_media_is_animated($file) {
    if (!class_exists('Imagick') || !is_readable($file)) {
        return false;
    }
    try {
        $img = new Imagick($file);
        $frames = $img->getNumberImages();
        $img->clear();
        $img->destroy();
        return $frames > 1;
    } catch (Exception $e) {
        return false;
    }
}

/**
 * Build a unique .webp path next to the source file.
 *
 * @param string $file Absolute path.
 * @return string
 */
function tawfeer_media_webp_path($file) {
    $dir  = trailingslashit(dirname($file));
    $base = pathinfo($file, PATHINFO_FILENAME);
    $dest = $dir . $base . '.webp';
    $i    = 1;
    while (file_exists($dest) && realpath($dest) !== realpath($file)) {
        $dest = $dir . $base . '-' . $i . '.webp';
        $i++;
    }
    return $dest;
}

/**
 * Optimize an uploaded image file: convert to WebP and recompress over threshold.
 *
 * @param array $upload Upload data from wp_handle_upload.
 * @return array
 */
function tawfeer_optimize_upload($upload) {
    if (!empty($upload['error']) || empty($upload['file']) || empty($upload['type'])) {
        return $upload;
    }

    $settings = tawfeer_media_settings();
    if (!$settings['enabled'] || !tawfeer_media_imagick_ready()) {
        return $upload;
    }

    // Keep original format for OG / protected uploads (JPG required).
    if (tawfeer_media_skip_webp()) {
        return $upload;
    }

    $file = $upload['file'];
    $type = strtolower((string) $upload['type']);

    if (in_array($type, tawfeer_media_skip_mimes(), true)) {
        return $upload;
    }
    if (!in_array($type, tawfeer_media_eligible_mimes(), true)) {
        return $upload;
    }
    if (!is_readable($file) || tawfeer_media_is_animated($file)) {
        return $upload;
    }

    // Only process files inside uploads.
    $uploads = wp_get_upload_dir();
    if (!empty($uploads['error'])) {
        return $upload;
    }
    $basedir = wp_normalize_path($uploads['basedir']);
    $norm    = wp_normalize_path($file);
    if (strpos($norm, $basedir) !== 0) {
        return $upload;
    }

    $threshold = (int) $settings['threshold_kb'] * 1024;
    $size      = @filesize($file);
    $size      = $size ? (int) $size : 0;
    $convert   = $settings['convert_webp'];
    $max_dim   = (int) $settings['max_dimension'];

    // Already WebP, under size limit, and within max dimension — leave untouched.
    if ($type === 'image/webp' && $size <= $threshold) {
        if ($max_dim <= 0) {
            return $upload;
        }
        $meta = @getimagesize($file);
        if ($meta && !empty($meta[0]) && !empty($meta[1]) && $meta[0] <= $max_dim && $meta[1] <= $max_dim) {
            return $upload;
        }
    }

    $editor = wp_get_image_editor($file, array('methods' => array('save', 'resize')));
    if (is_wp_error($editor)) {
        return $upload;
    }

    $editor->set_quality((int) $settings['quality']);

    // Shrink oversized dimensions when over the size threshold, or when clearly huge.
    if ($max_dim > 0) {
        $dims = $editor->get_size();
        if (!empty($dims['width']) && !empty($dims['height'])) {
            $w = (int) $dims['width'];
            $h = (int) $dims['height'];
            if (($w > $max_dim || $h > $max_dim) && ($size > $threshold || $w > $max_dim * 1.5 || $h > $max_dim * 1.5)) {
                $editor->resize($max_dim, $max_dim, false);
            }
        }
    }

    $dest = ($convert && $type !== 'image/webp') ? tawfeer_media_webp_path($file) : $file;

    // First save (convert and/or re-encode at high quality).
    $saved = $editor->save($dest, $convert ? 'image/webp' : $type);
    if (is_wp_error($saved) || empty($saved['path'])) {
        return $upload;
    }

    $new_file = $saved['path'];
    $new_type = !empty($saved['mime-type']) ? $saved['mime-type'] : ($convert ? 'image/webp' : $type);

    // If still over threshold, resize-to-max (if not yet) then re-save once more at same high quality.
    $new_size = @filesize($new_file);
    $new_size = $new_size ? (int) $new_size : 0;
    if ($new_size > $threshold) {
        $editor2 = wp_get_image_editor($new_file);
        if (!is_wp_error($editor2)) {
            $editor2->set_quality((int) $settings['quality']);
            if ($max_dim > 0) {
                $dims = $editor2->get_size();
                if (!empty($dims['width']) && !empty($dims['height']) && ($dims['width'] > $max_dim || $dims['height'] > $max_dim)) {
                    $editor2->resize($max_dim, $max_dim, false);
                }
            }
            $saved2 = $editor2->save($new_file, $new_type);
            if (!is_wp_error($saved2) && !empty($saved2['path'])) {
                $new_file = $saved2['path'];
                if (!empty($saved2['mime-type'])) {
                    $new_type = $saved2['mime-type'];
                }
            }
        }
    }

    // Remove original non-webp when we converted to a different path.
    if ($new_file !== $file && file_exists($file)) {
        @unlink($file);
    }

    $upload['file'] = $new_file;
    $upload['type'] = $new_type;
    $upload['url']  = str_replace(basename($upload['url']), wp_basename($new_file), $upload['url']);

    return $upload;
}
add_filter('wp_handle_upload', 'tawfeer_optimize_upload');
