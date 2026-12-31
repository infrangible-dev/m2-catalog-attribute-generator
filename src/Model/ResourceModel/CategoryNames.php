<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogAttributeGenerator\Model\ResourceModel;

use FeWeDev\Base\Variables;
use Infrangible\Core\Helper\Category;
use Magento\Catalog\Model\Category as CategoryModel;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\Exception\LocalizedException;

/**
 * Reads the names of the categories of products.
 */
class CategoryNames
{
    /** @var array<int, array<int, string>> names of the active categories by store view */
    private array $names = [];

    /**
     * @param ResourceConnection $resourceConnection
     * @param Category $categoryHelper
     * @param Variables $variables
     */
    public function __construct(
        protected ResourceConnection $resourceConnection,
        protected Category $categoryHelper,
        protected Variables $variables
    ) {
    }

    /**
     * Returns the names by product, from the upper to the lower levels.
     *
     * @param int[] $productIds
     * @param int $storeId
     *
     * @return array<int, string>
     * @throws LocalizedException
     */
    public function getNames(array $productIds, int $storeId): array
    {
        $connection = $this->resourceConnection->getConnection();

        $select = $connection->select();

        $select->from(
            $this->resourceConnection->getTableName('catalog_category_product'),
            ['product_id', 'category_id']
        );
        $select->where('product_id IN (?)', $productIds);

        $categoryIds = [];

        foreach ($connection->fetchAll($select) as $row) {
            if (is_array($row) && is_numeric($row[ 'product_id' ]) && is_numeric($row[ 'category_id' ])) {
                $categoryIds[ (int)$row[ 'product_id' ] ][ (int)$row[ 'category_id' ] ] = true;
            }
        }

        $allNames = $this->getCategoryNames($storeId);

        return array_map(
            static fn (array $productCategoryIds): string => implode(
                ', ',
                array_unique(array_intersect_key($allNames, $productCategoryIds))
            ),
            $categoryIds
        );
    }

    /**
     * Returns the names of all active categories of a store view by ID, without the root categories.
     *
     * @param int $storeId
     *
     * @return array<int, string>
     * @throws LocalizedException
     */
    private function getCategoryNames(int $storeId): array
    {
        if (! array_key_exists($storeId, $this->names)) {
            $collection = $this->categoryHelper->getCategoryCollection();

            $collection->setStoreId($storeId);
            $collection->addAttributeToSelect('name');
            $collection->addAttributeToFilter('is_active', ['eq' => 1]);
            $collection->addAttributeToFilter('level', ['gt' => 1]);
            $collection->addAttributeToSort('level');
            $collection->addAttributeToSort('position');

            $names = [];

            foreach ($collection as $category) {
                if ($category instanceof CategoryModel) {
                    $names[ $this->variables->intValue($category->getId()) ] = (string)$category->getName();
                }
            }

            $this->names[ $storeId ] = $names;
        }

        return $this->names[ $storeId ];
    }
}
