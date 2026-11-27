define([
    'jquery',
    'Magento_Customer/js/customer-data',
    'Magento_ReCaptchaFrontendUi/js/registry',
    'mage/translate'
], function ($, customerData, recaptchaRegistry, $t) {
    'use strict';

    /**
     * Login state comes from customer-data because the product page HTML is cached for everyone.
     */
    return function (config, element) {
        var $form = $(element),
            $emailField = $form.find('[data-role="email-field"]'),
            $loginRequired = $form.find('[data-role="login-required"]'),
            $actions = $form.find('[data-role="actions"]'),
            $message = $form.find('[data-role="message"]'),
            customer = customerData.get('customer');

        function render(data) {
            var loggedIn = !!(data && data.firstname);

            $emailField.toggle(!loggedIn && config.allowGuests);
            $loginRequired.toggle(!loggedIn && !config.allowGuests);
            $actions.toggle(loggedIn || config.allowGuests);
        }

        function showMessage(text, success) {
            $message
                .text(text)
                .attr('class', 'message ' + (success ? 'success' : 'error'))
                .show();
        }

        // reCAPTCHA tokens are single-use, so a failed attempt needs a fresh one.
        function resetRecaptcha() {
            var index = recaptchaRegistry.ids().indexOf(config.recaptchaId);

            if (index === -1 || !window.grecaptcha) {
                return;
            }
            window.grecaptcha.reset(recaptchaRegistry.captchaList()[index]);
            if (recaptchaRegistry.tokenFields()[index]) {
                recaptchaRegistry.tokenFields()[index].value = '';
            }
        }

        render(customer());
        customer.subscribe(render);

        $form.on('submit', function (event) {
            var $button = $form.find('button[type="submit"]');

            event.preventDefault();
            $button.prop('disabled', true);

            $.ajax({
                url: $form.attr('action'),
                type: 'POST',
                data: $form.serialize(),
                dataType: 'json'
            }).done(function (response) {
                showMessage(response.message, response.success);
                if (response.success) {
                    $form.find('[data-role="fields"]').hide();
                } else {
                    resetRecaptcha();
                }
            }).fail(function () {
                showMessage($t('Something went wrong. Please try again later.'), false);
                resetRecaptcha();
            }).always(function () {
                $button.prop('disabled', false);
            });
        });
    };
});
