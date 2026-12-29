<?php
declare(strict_types=1);

namespace Tinx\SalesUnits\Ui\DataProvider\Product\Form\Modifier;

use Tinx\SalesUnits\Model\Config;
use Tinx\SalesUnits\Model\UnitList;
use Magento\Catalog\Model\Locator\LocatorInterface;
use Magento\Catalog\Ui\DataProvider\Product\Form\Modifier\AbstractModifier;
use Magento\Framework\Stdlib\ArrayManager;
use Magento\Ui\Component\Container;
use Magento\Ui\Component\Form\Element\DataType\Number;
use Magento\Ui\Component\Form\Element\DataType\Text;
use Magento\Ui\Component\Form\Element\Input;
use Magento\Ui\Component\Form\Field;

/**
 * Shows the JSON attribute as an editable table on the product form.
 */
class SalesUnits extends AbstractModifier
{
    public function __construct(
        private readonly LocatorInterface $locator,
        private readonly ArrayManager $arrayManager,
        private readonly UnitList $unitList
    ) {
    }

    /**
     * @inheritdoc
     */
    public function modifyData(array $data)
    {
        $product = $this->locator->getProduct();
        $path = [$product->getId(), self::DATA_SOURCE_DEFAULT, Config::ATTRIBUTE_UNITS];
        $value = $data[$path[0]][$path[1]][$path[2]] ?? $product->getData(Config::ATTRIBUTE_UNITS);
        // Rows that are already an array come from a failed save and are shown again as entered.
        $data[$path[0]][$path[1]][$path[2]] = is_array($value) ? $value : array_values($this->unitList->parse($value));
        return $data;
    }

    /**
     * @inheritdoc
     */
    public function modifyMeta(array $meta)
    {
        $path = $this->arrayManager->findPath(Config::ATTRIBUTE_UNITS, $meta, null, 'children');
        if ($path === null) {
            return $meta;
        }
        $containerPath = $this->arrayManager->slicePath($path, 0, -2);
        $config = $this->arrayManager->get($path . self::META_CONFIG_PATH, $meta, []);
        $sortOrder = $this->arrayManager->get($containerPath . self::META_CONFIG_PATH . '/sortOrder', $meta, 20);

        $meta = $this->arrayManager->remove($containerPath, $meta);
        return $this->arrayManager->set(
            $this->arrayManager->slicePath($path, 0, -3) . '/' . Config::ATTRIBUTE_UNITS,
            $meta,
            $this->getTable((int)$sortOrder, (bool)($config['disabled'] ?? false))
        );
    }

    private function getTable(int $sortOrder, bool $disabled): array
    {
        return [
            'arguments' => ['data' => ['config' => [
                'componentType' => 'dynamicRows',
                'component' => 'Magento_Ui/js/dynamic-rows/dynamic-rows',
                'label' => __('Additional Sales Units'),
                'addButtonLabel' => __('Add Unit'),
                'renderDefaultRecord' => false,
                'recordTemplate' => 'record',
                'dataScope' => '',
                'dndConfig' => ['enabled' => false],
                'disabled' => $disabled,
                'sortOrder' => $sortOrder,
            ]]],
            'children' => ['record' => [
                'arguments' => ['data' => ['config' => [
                    'componentType' => Container::NAME,
                    'component' => 'Magento_Ui/js/dynamic-rows/record',
                    'isTemplate' => true,
                    'is_collection' => true,
                    'dataScope' => '',
                ]]],
                'children' => [
                    'code' => $this->getColumn('code', __('Code'), Text::NAME, 10, [
                        'required-entry' => true,
                        'max_text_length' => 32,
                    ]),
                    'label' => $this->getColumn('label', __('Label'), Text::NAME, 20, [
                        'required-entry' => true,
                        'max_text_length' => 64,
                    ]),
                    'multiplier' => $this->getColumn('multiplier', __('Multiplier (base units)'), Number::NAME, 30, [
                        'required-entry' => true,
                        'validate-number' => true,
                        'validate-greater-than-zero' => true,
                    ]),
                    'actionDelete' => ['arguments' => ['data' => ['config' => [
                        'componentType' => 'actionDelete',
                        'dataType' => Text::NAME,
                        'label' => '',
                        'sortOrder' => 40,
                    ]]]],
                ],
            ]],
        ];
    }

    private function getColumn(
        string $name,
        \Magento\Framework\Phrase $label,
        string $dataType,
        int $sortOrder,
        array $validation
    ): array {
        return ['arguments' => ['data' => ['config' => [
            'componentType' => Field::NAME,
            'formElement' => Input::NAME,
            'dataType' => $dataType,
            'dataScope' => $name,
            'label' => $label,
            'sortOrder' => $sortOrder,
            'validation' => $validation,
        ]]]];
    }
}
