/**
 * Product edit page button that runs an AI product review summary action (generate, delete) via AJAX
 * and shows the per store view result in an alert.
 */
define([
    'jquery',
    'mage/template',
    'text!MageSuite_Review/template/ai-product-review-summary-messages.html',
    'Magento_Ui/js/form/components/button',
    'Magento_Ui/js/modal/alert',
    'mage/translate',
], ($, mageTemplate, messagesTemplate, Button, alert, $t) => {
    'use strict';

    return Button.extend({
        defaults: {
            actionUrl: '',
            productId: 0,
            storeId: 0,
            requestType: 'POST',
            responseType: 'json',
            alertTitle: $t('AI Product Review Summary'),
            requestErrorMessage: $t('The request could not be completed. Please try again later.'),
        },

        /**
         * Overridden: run the summary action instead of the configured target actions.
         */
        action() {
            this.sendRequest();
        },

        /**
         * Custom: sends the action request, keeping the button disabled until it finishes.
         */
        async sendRequest() {
            this.disabled(true);

            try {
                const response = await $.ajax({
                    url: this.actionUrl,
                    type: this.requestType,
                    dataType: this.responseType,
                    showLoader: true,
                    data: {
                        form_key: window.FORM_KEY,
                        product_id: this.productId,
                        store_id: this.storeId,
                    },
                });

                this.showMessages(response.messages || []);
            } catch (error) {
                this.showMessages([this.requestErrorMessage]);
            } finally {
                this.disabled(false);
            }
        },

        /**
         * Custom: displays messages, escaped by the template, in a Magento alert modal.
         */
        showMessages(messages) {
            alert({
                title: this.alertTitle,
                content: mageTemplate(messagesTemplate)({ messages }),
            });
        },
    });
});
