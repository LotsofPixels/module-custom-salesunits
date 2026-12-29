<?php
declare(strict_types=1);

namespace Tinx\SalesUnits\Model\Attribute\Backend;

use Tinx\SalesUnits\Model\UnitList;
use Magento\Eav\Model\Entity\Attribute\Backend\AbstractBackend;

/**
 * Accepts admin form rows or a JSON string (REST, import) and always stores normalized JSON.
 */
class SalesUnits extends AbstractBackend
{
    public function __construct(private readonly UnitList $unitList)
    {
    }

    /**
     * @inheritdoc
     */
    public function validate($object)
    {
        $this->unitList->validate($object->getData($this->getAttribute()->getAttributeCode()));
        return true;
    }

    /**
     * @inheritdoc
     */
    public function beforeSave($object)
    {
        $code = $this->getAttribute()->getAttributeCode();
        if ($object->hasData($code)) {
            $units = $this->unitList->validate($object->getData($code));
            $object->setData($code, $this->unitList->serialize($units));
        }
        return $this;
    }
}
