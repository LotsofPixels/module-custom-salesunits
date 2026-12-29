<?php
declare(strict_types=1);

namespace Tinx\SalesUnits\Model;

use Magento\Catalog\Api\Data\ProductInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Serialize\Serializer\Json;

/**
 * Reads and validates the "sales_units" product attribute.
 *
 * Stored as JSON: [{"code":"box","label":"Box","multiplier":10}, ...]
 */
class UnitList
{
    private const CODE_PATTERN = '/^[a-z0-9_-]{1,32}$/i';
    private const MAX_LABEL_LENGTH = 64;

    public function __construct(private readonly Json $json)
    {
    }

    /**
     * @return array<string, array{code: string, label: string, multiplier: float}> keyed by unit code
     */
    public function getUnits(ProductInterface $product): array
    {
        return $this->parse($product->getData(Config::ATTRIBUTE_UNITS));
    }

    /**
     * Lenient read: rows that are not valid (e.g. from a CSV import) are skipped.
     */
    public function parse(mixed $value): array
    {
        $units = [];
        foreach ($this->toRows($value) as $row) {
            if (!is_array($row) || $this->getRowError($row) !== null) {
                continue;
            }
            $unit = $this->toUnit($row);
            $units[$unit['code']] = $unit;
        }
        return $units;
    }

    /**
     * Strict read, used on product save.
     *
     * @throws LocalizedException
     */
    public function validate(mixed $value): array
    {
        if (is_string($value) && trim($value) !== '' && !is_array($this->decode($value))) {
            throw new LocalizedException(__('Sales units: the value is not valid JSON.'));
        }
        $units = [];
        foreach ($this->toRows($value) as $row) {
            if (is_array($row) && !empty($row['delete'])) {
                continue;
            }
            $error = is_array($row) ? $this->getRowError($row) : __('Sales units: every unit must be an object.');
            if ($error !== null) {
                throw new LocalizedException($error);
            }
            $unit = $this->toUnit($row);
            if (isset($units[$unit['code']])) {
                throw new LocalizedException(__('Sales units: the code "%1" is used more than once.', $unit['code']));
            }
            $units[$unit['code']] = $unit;
        }
        return $units;
    }

    public function serialize(array $units): ?string
    {
        return $units ? $this->json->serialize(array_values($units)) : null;
    }

    private function toRows(mixed $value): array
    {
        if (is_string($value)) {
            $value = $this->decode($value);
        }
        return is_array($value) ? $value : [];
    }

    private function decode(string $value): mixed
    {
        try {
            return trim($value) === '' ? [] : $this->json->unserialize($value);
        } catch (\InvalidArgumentException) {
            return null;
        }
    }

    private function toUnit(array $row): array
    {
        return [
            'code' => strtolower(trim((string)$row['code'])),
            'label' => trim((string)$row['label']),
            'multiplier' => round((float)$row['multiplier'], 4),
        ];
    }

    private function getRowError(array $row): ?\Magento\Framework\Phrase
    {
        foreach (['code', 'label', 'multiplier'] as $field) {
            if (!isset($row[$field]) || !is_scalar($row[$field])) {
                return __('Sales units: code, label and multiplier are required for every unit.');
            }
        }
        if (!preg_match(self::CODE_PATTERN, trim((string)$row['code']))) {
            return __('Sales units: a code may only contain letters, numbers, "-" and "_" (32 characters at most).');
        }
        $label = trim((string)$row['label']);
        if ($label === '' || mb_strlen($label) > self::MAX_LABEL_LENGTH) {
            return __('Sales units: a label is required and may have %1 characters at most.', self::MAX_LABEL_LENGTH);
        }
        if (!is_numeric($row['multiplier']) || round((float)$row['multiplier'], 4) <= 0) {
            return __('Sales units: the multiplier of "%1" must be a number greater than 0.', $label);
        }
        return null;
    }
}
