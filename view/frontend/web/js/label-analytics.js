define([
    'jquery'
], function ($) {
    'use strict';

    return function () {
        $('.razecode-label-link, .razecode-label-item').each(function () {
            var $el = $(this);
            var labelId = $el.data('label-id');
            var productId = $el.data('product-id');
            var trackUrl = $el.data('track-url');

            if (!labelId || !productId || !trackUrl) {
                return;
            }

            $.post(trackUrl, {
                label_id: labelId,
                product_id: productId,
                event_type: 'impression'
            });

            $el.on('click', function () {
                $.post(trackUrl, {
                    label_id: labelId,
                    product_id: productId,
                    event_type: 'click'
                });
            });
        });
    };
});
