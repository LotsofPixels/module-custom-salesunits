define([
    'jquery',
    'underscore'
], function ($, _) {
    'use strict';

    /**
     * @param {Object} config
     * @param {Number} config.productId
     * @param {Object} config.multipliers - unit code => multiplier
     * @param {HTMLElement} element - the unit dropdown
     */
    return function (config, element) {
        var $select = $(element),
            $priceBox = $('[data-role=priceBox][data-price-box=product-id-' + config.productId + ']'),
            $qty = $('#qty');

        /**
         * Core recalculates (tier) prices on qty input, so a unit change is handled as a qty change.
         */
        function update() {
            $priceBox.data('salesUnitMultiplier', config.multipliers[$select.val()] || 1);

            if ($qty.length) {
                $qty.trigger('input');
            } else {
                $priceBox.trigger('reloadPrice');
            }
        }

        $select.on('change', update);
        // The price box may be created after this component.
        $priceBox.on('price-box-initialized', _.debounce(update, 0));
        update();
    };
});
