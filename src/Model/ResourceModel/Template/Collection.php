<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogAttributeGenerator\Model\ResourceModel\Template;

use Infrangible\CatalogAttributeGenerator\Model\ResourceModel\Template as TemplateResource;
use Infrangible\CatalogAttributeGenerator\Model\Template;
use Magento\Framework\Model\ResourceModel\Db\Collection\AbstractCollection;

/**
 * Collection of the templates.
 *
 * @method Template[] getItems()
 */
class Collection extends AbstractCollection
{
    /**
     * Sets the model and the resource model.
     *
     * @return void
     */
    protected function _construct(): void
    {
        $this->_init(Template::class, TemplateResource::class);
    }

    /**
     * Only returns active templates, sorted by their position.
     *
     * @return void
     */
    public function addActiveFilter(): void
    {
        $this->addFieldToFilter('active', ['eq' => 1]);
        $this->setOrder('position', self::SORT_ORDER_ASC);
        $this->setOrder('template_id', self::SORT_ORDER_ASC);
    }
}
