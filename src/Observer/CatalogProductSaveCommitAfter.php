<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogAttributeGenerator\Observer;

use FeWeDev\Base\Variables;
use Infrangible\CatalogAttributeGenerator\Helper\Data;
use Infrangible\CatalogAttributeGenerator\Model\Generator;
use Infrangible\CatalogAttributeGenerator\Model\ProductCache;
use Infrangible\CatalogAttributeGenerator\Model\ResourceModel\Template\CollectionFactory;
use Magento\Catalog\Model\Product;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Magento\Framework\Exception\LocalizedException;
use Psr\Log\LoggerInterface;

/**
 * Fills the attributes of a product after it was saved.
 */
class CatalogProductSaveCommitAfter implements ObserverInterface
{
    /**
     * @param Data $generatorHelper
     * @param CollectionFactory $templateCollectionFactory
     * @param Generator $generator
     * @param ProductCache $productCache
     * @param Variables $variables
     * @param LoggerInterface $logging
     */
    public function __construct(
        protected Data $generatorHelper,
        protected CollectionFactory $templateCollectionFactory,
        protected Generator $generator,
        protected ProductCache $productCache,
        protected Variables $variables,
        protected LoggerInterface $logging
    ) {
    }

    /**
     * Processes all templates. An error does not disturb saving the product.
     *
     * @param Observer $observer
     *
     * @return void
     */
    public function execute(Observer $observer): void
    {
        $product = $observer->getData('product');

        if (! $product instanceof Product || ! $this->generatorHelper->isEnabled()) {
            return;
        }

        $templates = $this->templateCollectionFactory->create();

        $templates->addActiveFilter();

        $changedIds = [];

        foreach ($templates->getItems() as $template) {
            try {
                $changedIds += array_flip(
                    $this->generator->process($template, $this->variables->intValue($product->getId()), false)
                );
            } catch (LocalizedException $exception) {
                $this->logging->error($exception);
            }
        }

        $this->productCache->clean(array_keys($changedIds));
    }
}
