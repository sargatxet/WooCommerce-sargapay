(function () {
    'use strict';

    if (
        !window.wc ||
        !window.wc.wcBlocksRegistry ||
        !window.wc.wcSettings ||
        !window.wp ||
        !window.wp.element
    ) {
        return;
    }

    var registerPaymentMethod = window.wc.wcBlocksRegistry.registerPaymentMethod;
    var getSetting = window.wc.wcSettings.getSetting;
    var createElement = window.wp.element.createElement;
    var decodeEntities =
        window.wp.htmlEntities && window.wp.htmlEntities.decodeEntities
            ? window.wp.htmlEntities.decodeEntities
            : function (str) {
                  return str;
              };

    var settings = getSetting('sargapay_cardano_data', {});
    var defaultLabel = 'Pay with Cardano (ADA)';
    var labelText = decodeEntities(settings.title || defaultLabel) || defaultLabel;
    var descriptionText = decodeEntities(
        settings.description ||
            'Pay directly on the Cardano blockchain using any CIP-30 wallet or QR code.'
    );
    var iconUrl = settings.icon || '';

    var Content = function () {
        return createElement(
            'div',
            { style: { fontSize: '0.92em', lineHeight: 1.5 } },
            descriptionText
        );
    };

    var Label = function (props) {
        var PaymentMethodLabel = props.components.PaymentMethodLabel;
        var labelNode = createElement(PaymentMethodLabel, { text: labelText });
        if (!iconUrl) {
            return labelNode;
        }
        return createElement(
            'span',
            {
                style: {
                    display: 'inline-flex',
                    alignItems: 'center',
                    gap: '8px',
                },
            },
            labelNode,
            createElement('img', {
                src: iconUrl,
                alt: 'Cardano ADA',
                style: { height: '20px', width: 'auto', verticalAlign: 'middle' },
            })
        );
    };

    registerPaymentMethod({
        name: 'sargapay_cardano',
        label: createElement(Label, null),
        content: createElement(Content, null),
        edit: createElement(Content, null),
        canMakePayment: function () {
            return true;
        },
        ariaLabel: labelText,
        supports: {
            features: Array.isArray(settings.supports) ? settings.supports : ['products'],
        },
    });
})();
