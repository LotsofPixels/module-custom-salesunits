define([
    'jquery',
    'underscore',
    'jquery-ui-modules/widget'
], function ($, _) {
    'use strict';

    /**
     * Multiplies the displayed price by the "salesUnitMultiplier" stored on the price box element.
     *
     * Only rendering is changed. The widget keeps its prices per base unit, so custom options, swatches and
     * tier prices go on working with the values they expect.
     */
    return function (priceBox) {
        $.widget('mage.priceBox', priceBox, {
            /**
             * @returns {Number}
             */
            _getUnitMultiplier: function () {
                return parseFloat(this.element.data('salesUnitMultiplier')) || 1;
            },

            /**
             * @returns {*}
             */
            reloadPrice: function () {
                var multiplier = this._getUnitMultiplier(),
                    original = this.cache.displayPrices,
                    result;

                if (multiplier === 1 || !original) {
                    return this._super();
                }

                this.cache.displayPrices = _.mapObject(original, function (price) {
                    return _.extend({}, price, {
                        amount: price.amount * multiplier,
                        adjustments: _.mapObject(price.adjustments || {}, function (amount) {
                            return amount * multiplier;
                        })
                    });
                });

                try {
                    result = this._super();
                } finally {
                    this.cache.displayPrices = original;
                }

                return result;
            },

            /**
             * Tier prices count base units: 1 box of 10 reaches the "buy 10" price.
             *
             * @param {String} priceKey
             * @returns {Number|undefined}
             */
            getPrice: function (priceKey) {
                var multiplier = this._getUnitMultiplier(),
                    qty,
                    result;

                if (multiplier === 1) {
                    return this._super(priceKey);
                }

                qty = (parseFloat($(this.qtyInfo).val()) || 0) * multiplier;
                _.each((this.options.priceConfig || {}).tierPrices || [], function (tier) {
                    if (qty >= tier.qty && tier[priceKey]) {
                        result = tier[priceKey];
                    }
                });

                return result;
            }
        });

        return $.mage.priceBox;
    };
});
