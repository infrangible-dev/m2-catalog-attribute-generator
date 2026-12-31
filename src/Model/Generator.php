<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogAttributeGenerator\Model;

use FeWeDev\Base\Variables;
use Infrangible\CatalogAttributeGenerator\Model\ResourceModel\CategoryNames;
use Infrangible\Core\Helper\Attribute;
use Infrangible\Core\Helper\Product as ProductHelper;
use Infrangible\Core\Helper\Stores;
use Magento\Catalog\Model\Product;
use Magento\Catalog\Model\Product\Action;
use Magento\Catalog\Model\ResourceModel\Eav\Attribute as CatalogAttribute;
use Magento\Eav\Model\Entity\Attribute\AbstractAttribute;
use Magento\Framework\Exception\LocalizedException;
use Magento\Store\Model\Store;

/**
 * Fills an attribute of products from a template.
 *
 * Only values that change are saved. A store view only gets an own value if its text differs from the default one. An
 * empty text never replaces a value.
 */
class Generator
{
    private const BATCH_SIZE = 500;

    /**
     * @param ProductHelper $productHelper
     * @param Stores $storeHelper
     * @param Attribute $attributeHelper
     * @param CategoryNames $categoryNames
     * @param ProductText $productText
     * @param Action $productAction
     * @param Variables $variables
     */
    public function __construct(
        protected ProductHelper $productHelper,
        protected Stores $storeHelper,
        protected Attribute $attributeHelper,
        protected CategoryNames $categoryNames,
        protected ProductText $productText,
        protected Action $productAction,
        protected Variables $variables
    ) {
    }

    /**
     * Fills the attribute.
     *
     * @param Template $template
     * @param int|null $productId null for all products
     * @param bool $isTest true to only count the changes
     *
     * @return int[] IDs of the changed products
     * @throws LocalizedException
     */
    public function process(Template $template, ?int $productId, bool $isTest): array
    {
        $attribute = $this->attributeHelper->getAttribute(Product::ENTITY, (string)$template->getAttributeId());
        $attributeCode = $attribute->getAttributeCode();

        $storeIds = $this->getStoreIds($attribute);
        $changedIds = [];

        foreach (array_chunk($this->getProductIds($template, $productId), self::BATCH_SIZE) as $batch) {
            $defaultTexts = [];

            foreach ($storeIds as $storeId) {
                $texts = $this->getChangedTexts($template, $attributeCode, $batch, $storeId, $defaultTexts, $isTest);

                foreach ($this->groupByText($texts) as [$text, $productIds]) {
                    if (! $isTest) {
                        $this->productAction->updateAttributes($productIds, [$attributeCode => $text], $storeId);
                    }
                }

                $defaultTexts = $storeId === 0 ? $texts : $defaultTexts;
                $changedIds += $texts;
            }
        }

        return array_keys($changedIds);
    }

    /**
     * Returns the IDs of the store views whose texts are built, 0 for the default values.
     *
     * Magento saves the values of the only store view of a shop as default values. If both were built, they would
     * replace each other in every run, as soon as the labels of the options differ.
     *
     * @param AbstractAttribute $attribute
     *
     * @return int[]
     */
    private function getStoreIds(AbstractAttribute $attribute): array
    {
        if ($this->variables->intValue($attribute->getData('is_global') ?? 0) === CatalogAttribute::SCOPE_GLOBAL) {
            return [0];
        }

        $storeIds = array_map(
            fn (Store $store): int => $this->variables->intValue($store->getId()),
            array_values($this->storeHelper->getStores())
        );

        return count($storeIds) === 1 ? $storeIds : [0, ...$storeIds];
    }

    /**
     * Returns the products of the template.
     *
     * @param Template $template
     * @param int|null $productId
     *
     * @return int[]
     */
    private function getProductIds(Template $template, ?int $productId): array
    {
        $collection = $this->productHelper->getProductCollection();

        if ($productId !== null) {
            $collection->addIdFilter($productId);
        }

        if ($template->getAttributeSetId() > 0) {
            $collection->addAttributeToFilter('attribute_set_id', ['eq' => $template->getAttributeSetId()]);
        }

        if ($template->getTypeId() !== '') {
            $collection->addAttributeToFilter('type_id', ['eq' => $template->getTypeId()]);
        }

        return array_map('intval', $collection->getAllIds());
    }

    /**
     * Returns the texts that differ from the current values of a store view, by product.
     *
     * @param Template $template
     * @param string $attributeCode
     * @param int[] $productIds
     * @param int $storeId
     * @param array $defaultTexts new default values
     * @param bool $isTest true if the new default values are not saved
     *
     * @phpstan-param array<int, string> $defaultTexts
     *
     * @return array<int, string>
     * @throws LocalizedException
     */
    private function getChangedTexts(
        Template $template,
        string $attributeCode,
        array $productIds,
        int $storeId,
        array $defaultTexts,
        bool $isTest
    ): array {
        $collection = $this->productHelper->getProductCollection();

        $collection->setStoreId($storeId);
        $collection->addAttributeToSelect([...$template->getAttributeCodes(), $attributeCode]);
        $collection->addIdFilter($productIds);

        $categories = $template->hasCategories() ? $this->categoryNames->getNames($productIds, $storeId) : [];

        $texts = [];

        foreach ($collection as $product) {
            if (! $product instanceof Product) {
                continue;
            }

            $productId = $this->variables->intValue($product->getId());

            $currentText = $this->variables->stringValueOrDefault($product->getData($attributeCode));
            $defaultText = $defaultTexts[ $productId ] ?? null;

            // without a value before, only this run has filled the default value
            $isFilled = $currentText !== '' && $currentText !== $defaultText;

            if ($template->isOnlyEmpty() && $isFilled) {
                continue;
            }

            $text = $this->productText->getText($template, $product, $categories[ $productId ] ?? '', $storeId);

            // in test mode, the store views still have the former default value
            if ($text !== '' && $text !== $currentText && ! ($isTest && $text === $defaultText)) {
                $texts[ $productId ] = $text;
            }
        }

        return $texts;
    }

    /**
     * Groups the products with the same text, because they are saved together.
     *
     * @param array $texts
     *
     * @phpstan-param array<int, string> $texts
     *
     * @return array<int, array{0: string, 1: int[]}>
     */
    private function groupByText(array $texts): array
    {
        $groups = [];

        foreach ($texts as $productId => $text) {
            $key = hash('sha256', $text);

            $groups[ $key ][ 0 ] = $text;
            $groups[ $key ][ 1 ][] = $productId;
        }

        return array_values($groups);
    }
}
