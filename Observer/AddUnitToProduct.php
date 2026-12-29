<?php
declare(strict_types=1);

namespace Tinx\SalesUnits\Observer;

use Tinx\SalesUnits\Model\Config;
use Tinx\SalesUnits\Model\UnitList;
use Tinx\SalesUnits\Model\UnitResolver;
use Magento\Catalog\Model\Product;
use Magento\ConfigurableProduct\Model\Product\Type\Configurable;
use Magento\Framework\DataObject;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Serialize\Serializer\Json;

/**
 * Adds the unit from the add-to-cart request to the product, which turns it into a quote item option.
 *
 * Different options mean separate cart lines, so "1 box" and "1 piece" are never merged.
 */
class AddUnitToProduct implements ObserverInterface
{
    public function __construct(
        private readonly Config $config,
        private readonly UnitList $unitList,
        private readonly Json $json
    ) {
    }

    /**
     * @throws LocalizedException
     */
    public function execute(Observer $observer): void
    {
        /** @var Product $product */
        $product = $observer->getEvent()->getData('product');
        /** @var DataObject $buyRequest */
        $buyRequest = $observer->getEvent()->getData('buy_request');

        $code = $buyRequest->getData(UnitResolver::KEY);
        if ($code === null || $code === '' || $this->isChildProduct($product, $buyRequest)) {
            return;
        }

        // The multiplier always comes from the product, never from the request.
        $unit = is_string($code) && $this->config->isEnabled($product->getStoreId())
            ? $this->unitList->getUnits($product)[strtolower($code)] ?? null
            : null;
        if ($unit === null) {
            throw new LocalizedException(__('The selected unit is not available for this product.'));
        }

        $product->addCustomOption(UnitResolver::KEY, $this->json->serialize($unit));
        $this->addVisibleOption($product, $unit);
    }

    /**
     * The same request is also passed to the children of configurable and bundle products.
     */
    private function isChildProduct(Product $product, DataObject $buyRequest): bool
    {
        return ($buyRequest->getData('super_attribute') && $product->getTypeId() !== Configurable::TYPE_CODE)
            || $buyRequest->getData('bundle_option');
    }

    /**
     * "additional_options" is shown by Magento in the cart, checkout, emails and PDFs.
     */
    private function addVisibleOption(Product $product, array $unit): void
    {
        $options = [];
        $existing = $product->getCustomOption('additional_options')?->getValue();
        if ($existing) {
            $options = array_filter(
                (array)$this->json->unserialize($existing),
                static fn ($option) => ($option['code'] ?? null) !== UnitResolver::KEY
            );
        }
        $baseLabel = trim((string)$product->getData(Config::ATTRIBUTE_BASE_LABEL))
            ?: $this->config->getBaseLabel($product->getStoreId());
        $options[] = [
            'code' => UnitResolver::KEY,
            'label' => (string)__('Unit'),
            'value' => (string)__('%1 (%2 × %3)', $unit['label'], $unit['multiplier'], $baseLabel),
        ];
        $product->addCustomOption('additional_options', $this->json->serialize(array_values($options)));
    }
}
