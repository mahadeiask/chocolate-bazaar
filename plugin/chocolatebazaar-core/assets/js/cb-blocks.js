(function () {
  var registry = window.wc && window.wc.wcBlocksRegistry;
  var wcSettings = window.wc && window.wc.wcSettings;
  if (!registry || !wcSettings || !window.wp || !window.wp.element) { return; }

  var el = window.wp.element.createElement;
  var decode = window.wp.htmlEntities.decodeEntities;
  var data = wcSettings.getSetting('cb_card_to_card_data', {});
  var title = decode(data.title || 'کارت‌به‌کارت');

  var Content = function () {
    return el('div', null, decode(data.description || ''));
  };

  var Label = function (props) {
    var PaymentMethodLabel = props.components.PaymentMethodLabel;
    return el(PaymentMethodLabel, { text: title });
  };

  registry.registerPaymentMethod({
    name: 'cb_card_to_card',
    label: el(Label, null),
    content: el(Content, null),
    edit: el(Content, null),
    canMakePayment: function () { return true; },
    ariaLabel: title,
    supports: { features: data.supports || ['products'] }
  });
})();
