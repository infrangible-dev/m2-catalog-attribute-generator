<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogAttributeGenerator\Block\Adminhtml\Template;

use Exception;
use Magento\Framework\Data\Collection;
use Magento\Framework\Data\Collection\AbstractDb;
use Magento\Framework\Exception\FileSystemException;

/**
 * Grid of the templates.
 */
class Grid extends \Infrangible\BackendWidget\Block\Grid
{
    /**
     * Sorts the templates by their positions.
     *
     * @return void
     * @throws FileSystemException
     */
    public function _construct(): void
    {
        parent::_construct();

        $this->setDefaultSort('position');
        $this->setDefaultDir(Collection::SORT_ORDER_ASC);
    }

    /**
     * The collection needs no changes.
     *
     * @param AbstractDb $collection
     *
     * @return void
     */
    // phpcs:ignore Magento2.CodeAnalysis.EmptyBlock -- required by the parent class
    protected function prepareCollection(AbstractDb $collection): void
    {
    }

    /**
     * Adds the columns.
     *
     * @return void
     * @throws Exception
     */
    protected function prepareFields(): void
    {
        $this->addTextColumn('name', __('Name')->render());
        $this->addEavAttributeColumn('attribute_id', __('Attribute')->render());
        $this->addTextColumn('template', __('Template')->render());
        $this->addEavAttributeSetColumn('attribute_set_id', __('Attribute Set')->render());
        $this->addTypeIdColumn('type_id', __('Product Type')->render());
        $this->addYesNoColumn('only_empty', __('Only Products Without Value')->render());
        $this->addNumberColumn('position', __('Position')->render());
        $this->addYesNoColumn('active', __('Active')->render());
    }

    /**
     * Returns the columns that are hidden by default: none.
     *
     * @return string[]
     */
    protected function getHiddenFieldNames(): array
    {
        return [];
    }
}
