(function ($) {
  'use strict';

  function ensureUploaderDefaults() {
    if (!window.wp || !wp.Uploader || !wp.Uploader.defaults) {
      return null;
    }
    wp.Uploader.defaults.multipart_params = wp.Uploader.defaults.multipart_params || {};
    return wp.Uploader.defaults.multipart_params;
  }

  function enableSkipWebpUploads() {
    var params = ensureUploaderDefaults();
    if (params) {
      params.tawfeer_skip_webp = '1';
    }
    window.tawfeerSkipWebpUploads = true;
  }

  function disableSkipWebpUploads() {
    var params = ensureUploaderDefaults();
    if (params) {
      delete params.tawfeer_skip_webp;
    }
    window.tawfeerSkipWebpUploads = false;
  }

  function bindSkipWebpUploader(frame) {
    enableSkipWebpUploads();

    var applyToPlupload = function () {
      if (!frame.uploader || !frame.uploader.uploader) {
        return;
      }
      var uploader = frame.uploader.uploader;
      if (typeof uploader.param === 'function') {
        uploader.param('tawfeer_skip_webp', '1');
      }
      uploader.settings = uploader.settings || {};
      uploader.settings.multipart_params = uploader.settings.multipart_params || {};
      uploader.settings.multipart_params.tawfeer_skip_webp = '1';
      uploader.bind('BeforeUpload', function (up) {
        up.settings.multipart_params = up.settings.multipart_params || {};
        up.settings.multipart_params.tawfeer_skip_webp = '1';
      });
    };

    frame.on('ready', applyToPlupload);
    frame.on('uploader:ready', applyToPlupload);
    frame.on('open', function () {
      enableSkipWebpUploads();
      applyToPlupload();
    });
    frame.on('close', function () {
      // Stay enabled on SEO settings page; otherwise clear.
      if (!(window.tawfeerAdmin && tawfeerAdmin.skipWebpOnPage)) {
        disableSkipWebpUploads();
      }
    });

    applyToPlupload();
  }

  function bindMedia(root) {
    root = root || document;
    $(root).find('.tawfeer-upload-btn').off('click.tawfeer').on('click.tawfeer', function (e) {
      e.preventDefault();
      var $btn = $(this);
      var $field = $btn.closest('.tawfeer-media-field');
      var target = $btn.data('target');
      var skipWebp = String($btn.data('skip-webp') || '') === '1' || !!(window.tawfeerAdmin && tawfeerAdmin.skipWebpOnPage);
      var $input = target ? $(target) : $field.find('input[type="hidden"]').first();
      var $preview = $field.find('.tawfeer-media-preview');
      var $remove = $field.find('.tawfeer-remove-btn');

      var frame = wp.media({
        title: 'اختيار صورة',
        button: { text: 'استخدام هذه الصورة' },
        multiple: false
      });

      if (skipWebp) {
        bindSkipWebpUploader(frame);
      }

      frame.on('select', function () {
        var attachment = frame.state().get('selection').first().toJSON();
        $input.val(attachment.id).trigger('change');
        var url = (attachment.sizes && attachment.sizes.thumbnail)
          ? attachment.sizes.thumbnail.url
          : attachment.url;
        $preview.attr('src', url).show();
        $remove.show();
      });

      frame.open();
    });

    $(root).find('.tawfeer-remove-btn').off('click.tawfeer').on('click.tawfeer', function (e) {
      e.preventDefault();
      var $btn = $(this);
      var $field = $btn.closest('.tawfeer-media-field');
      var target = $btn.data('target');
      var $input = target ? $(target) : $field.find('input[type="hidden"]').first();
      $input.val('');
      $field.find('.tawfeer-media-preview').attr('src', '').hide();
      $btn.hide();
    });
  }

  $(function () {
    if (window.tawfeerAdmin && tawfeerAdmin.skipWebpOnPage) {
      enableSkipWebpUploads();
    }
    bindMedia(document);
    if ($.fn.wpColorPicker) {
      $('.tawfeer-color').wpColorPicker();
    }
  });
})(jQuery);
