<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogAttributeGenerator\Model;

use Magento\Catalog\Model\Product;
use Magento\Framework\Event\ManagerInterface;
use Magento\Framework\Indexer\CacheContextFactory;

/**
 * Cleans the cached pages of products, because changing single attributes does not.
 */
class ProductCache
{
    /**
     * @param CacheContextFactory $cacheContextFactory
     * @param ManagerInterface $eventManager
     */
    public function __construct(
        protected CacheContextFactory $cacheContextFactory,
        protected ManagerInterface $eventManager
    ) {
    }

    /**
     * Cleans the pages.
     *
     * @param int[] $productIds
     *
     * @return void
     */
    public function clean(array $productIds): void
    {
        if ($productIds === []) {
            return;
        }

        $cacheContext = $this->cacheContextFactory->create();

        $cacheContext->registerEntities(Product::CACHE_TAG, $productIds);

        $this->eventManager->dispatch('clean_cache_by_tags', ['object' => $cacheContext]);
    }
}
