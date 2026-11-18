/**
 * SMCstylus Woo Product Tab Manager – admin script for the Product Tabs screen.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   GPL-2.0-or-later, see the LICENSE file
 * @link      https://github.com/smcstylus/wp-plugin-woo-product-tab-manager
 */

(function ($) {
    'use strict';

    $(function () {
        $('.smc-wptm-sortable').sortable({
            handle: '.smc-wptm-drag',
            axis: 'y'
        });

        $('.smc-wptm-delete').on('click', function (event) {
            if (!window.confirm($(this).data('confirm') || 'Delete this product tab?')) {
                event.preventDefault();
            }
        });

        function syncMode() {
            var mode = $('#smc-wptm-mode').val();
            $('.smc-wptm-template-row').toggle(mode === 'template');
            $('.smc-wptm-builtin-row').toggle(mode === 'builtin');
            $('.smc-wptm-content-row').toggle(mode === 'content' || mode === 'shortcode');
            $('.smc-wptm-widget-row').toggle(mode === 'content');
            $('.smc-wptm-external-content-row').toggle(mode === 'template' || mode === 'builtin');
            $('.smc-wptm-mode-help p').hide();
            $('.smc-wptm-help-' + mode).show();
        }
        $('#smc-wptm-mode').on('change', syncMode);
        syncMode();

        function normalizeRemixClasses(value) {
            var classes = value.split(/\s+/).filter(Boolean);
            var style = null;

            if (classes.indexOf('ri-solid') !== -1 || classes.indexOf('ri-fill') !== -1) {
                style = 'fill';
            } else if (classes.indexOf('ri-line') !== -1) {
                style = 'line';
            }

            classes = classes.filter(function (className) {
                return ['ri-solid', 'ri-line', 'ri-fill'].indexOf(className) === -1;
            });

            for (var index = 0; index < classes.length; index++) {
                var className = classes[index];
                var hasRemixPrefix = className.indexOf('ri-') === 0;
                var hasStyleSuffix = /-(?:line|fill)$/.test(className);
                var isBareRemix = /^[a-z0-9]+(?:-[a-z0-9]+)*(?:-(?:line|fill))?$/i.test(className);

                if (className === 'ri-fw' || className.indexOf('fa-') === 0 || (!hasRemixPrefix && !style && !hasStyleSuffix)) {
                    continue;
                }

                if (!hasRemixPrefix && isBareRemix) {
                    className = 'ri-' + className;
                }

                if (style && className.indexOf('ri-') === 0) {
                    className = className.replace(/-(?:line|fill)$/, '') + '-' + style;
                }

                classes[index] = className;
                break;
            }

            return classes.join(' ');
        }

        function syncIconPreview() {
            var classes = ($('#smc-wptm-icon').val() || '').replace(/[^A-Za-z0-9 _-]/g, '').trim();
            classes = normalizeRemixClasses(classes);
            var $preview = $('.smc-wptm-icon-preview').empty();
            if (classes) {
                $('<i>', { 'class': classes, 'aria-hidden': 'true' }).appendTo($preview);
            }
        }
        $('#smc-wptm-icon').on('input', syncIconPreview);
        syncIconPreview();

        var $conditions = $('#smc-wptm-conditions');
        var nextIndex = parseInt($conditions.data('next-index'), 10) || 0;
        $('#smc-wptm-add-condition').on('click', function () {
            var html = $('#smc-wptm-condition-template').html().replace(/__INDEX__/g, nextIndex++);
            $conditions.append(html);
        });
        $conditions.on('click', '.smc-wptm-remove-condition', function () {
            $(this).closest('.smc-wptm-condition-row').remove();
        });
    });
}(jQuery));
