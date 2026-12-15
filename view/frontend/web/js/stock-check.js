/**
 * OneShell pincode stock check.
 * On click: ask this Magento server for a fresh signed popup link, then show the
 * OneShell-hosted popup in a Magento modal. The secret key never reaches the browser.
 */
define([
    'jquery',
    'mage/translate',
    'Magento_Ui/js/modal/modal'
], function ($, $t) {
    'use strict';

    return function (config, element) {
        var $button = $(element),
            $modal = $('<div class="oneshell-stockcheck-modal"></div>'),
            iframe = null,
            modalReady = false;

        function initModal() {
            if (modalReady) {
                return;
            }
            $modal.modal({
                type: 'popup',
                title: config.title || $t('Check availability'),
                modalClass: 'oneshell-stockcheck-popup',
                responsive: true,
                innerScroll: true,
                buttons: [],
                closed: function () {
                    $modal.empty();
                    iframe = null;
                }
            });
            modalReady = true;
        }

        // The popup tells us its height so it never shows an inner scrollbar.
        window.addEventListener('message', function (event) {
            if (!iframe || event.origin !== config.apiOrigin || event.source !== iframe.contentWindow) {
                return;
            }
            var data = event.data || {};
            if (data.type === 'oneshell-stockcheck-height' && typeof data.height === 'number') {
                iframe.style.height = Math.min(Math.max(data.height + 4, 200), 900) + 'px';
            }
        });

        function showError() {
            initModal();
            $modal.empty().append(
                $('<p class="oneshell-stockcheck-error"></p>')
                    .text($t('Sorry, we could not check availability right now. Please try again.'))
            );
            $modal.modal('openModal');
        }

        $button.on('click', function () {
            $button.prop('disabled', true);
            $.ajax({
                url: config.linkUrl,
                type: 'GET',
                data: { product: config.productId },
                dataType: 'json',
                cache: false
            }).done(function (response) {
                if (!response || !response.url) {
                    showError();
                    return;
                }
                initModal();
                iframe = document.createElement('iframe');
                iframe.className = 'oneshell-stockcheck-frame';
                iframe.title = config.title || $t('Check availability');
                iframe.src = response.url;
                iframe.setAttribute('referrerpolicy', 'no-referrer');
                $modal.empty().append(iframe);
                $modal.modal('openModal');
            }).fail(showError).always(function () {
                $button.prop('disabled', false);
            });
        });
    };
});
