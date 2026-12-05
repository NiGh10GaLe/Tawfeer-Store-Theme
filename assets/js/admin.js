(function ($) {
  'use strict';

  function bindMedia(root) {
    root = root || document;
    $(root).find('.tawfeer-upload-btn').off('click.tawfeer').on('click.tawfeer', function (e) {
      e.preventDefault();
      var $btn = $(this);
      var $field = $btn.closest('.tawfeer-media-field');
      var target = $btn.data('target');
      var $input = target ? $(target) : $field.find('input[type="hidden"]').first();
      var $preview = $field.find('.tawfeer-media-preview');
      var $remove = $field.find('.tawfeer-remove-btn');

      var frame = wp.media({
        title: 'اختيار صورة',
        button: { text: 'استخدام هذه الصورة' },
        multiple: false
      });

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
    bindMedia(document);
    if ($.fn.wpColorPicker) {
      $('.tawfeer-color').wpColorPicker();
    }
  });
})(jQuery);
