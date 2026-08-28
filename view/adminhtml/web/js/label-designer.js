define([
    'jquery'
], function ($) {
    'use strict';

    function normalizeColor(value, fallback) {
        if (!value) {
            return fallback;
        }
        return value.indexOf('#') === 0 ? value : '#' + value.replace('#', '');
    }

    function updatePreview() {
        var text = $('#productlabel_label_text').val() || 'SALE';
        var textColor = normalizeColor($('#productlabel_text_color').val(), '#ffffff');
        var bgColor = normalizeColor($('#productlabel_bg_color').val(), '#e74c3c');
        var fontSize = $('#productlabel_font_size').val() || '14px';
        var shape = $('#productlabel_designer_shape').val() || 'pill';
        var position = $('#productlabel_label_position').val() || 'topleft';
        var labelType = $('#productlabel_label_type_designer').val() || 'css';

        var $badge = $('#designer-label-badge');
        var $preview = $('#designer-label-preview');

        $badge.text(text);
        $badge.attr('class', 'shape-' + shape);
        $preview.attr('class', 'designer-label-preview ' + position);

        if (labelType === 'image') {
            $badge.text('[Image Label]');
        }

        $badge.css({
            color: textColor,
            backgroundColor: bgColor,
            fontSize: fontSize,
            padding: shape === 'circle' ? '16px' : '6px 12px',
            borderRadius: shape === 'pill' ? '20px' : (shape === 'circle' ? '50%' : '3px'),
            display: 'inline-block',
            fontWeight: '700',
            minWidth: shape === 'circle' ? '48px' : 'auto',
            textAlign: 'center'
        });

        if (shape === 'ribbon') {
            $badge.css({
                borderRadius: '0',
                transform: 'rotate(-8deg)',
                boxShadow: '0 2px 4px rgba(0,0,0,.2)'
            });
        }

        var config = JSON.stringify({
            shape: shape,
            position: position,
            label_type: labelType
        });
        $('#productlabel_designer_config').val(config);
    }

    return function () {
        var fields = '#productlabel_label_text, #productlabel_text_color, #productlabel_bg_color, ' +
            '#productlabel_font_size, #productlabel_designer_shape, #productlabel_label_position, ' +
            '#productlabel_label_type_designer';

        $(fields).on('change keyup', updatePreview);

        $('.razecode-color-input').each(function () {
            var $input = $(this);
            if ($input.next('.color-picker').length) {
                return;
            }
            var $picker = $('<input type="color" class="color-picker"/>');
            $picker.val(normalizeColor($input.val(), '#ffffff'));
            $picker.insertAfter($input);
            $picker.on('input change', function () {
                $input.val($(this).val()).trigger('keyup');
            });
            $input.on('keyup', function () {
                $picker.val(normalizeColor($(this).val(), '#ffffff'));
            });
        });

        updatePreview();
    };
});
