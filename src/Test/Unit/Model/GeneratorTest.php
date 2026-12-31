<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogAttributeGenerator\Test\Unit\Model;

use ArrayIterator;
use FeWeDev\Base\Variables;
use Infrangible\CatalogAttributeGenerator\Model\Generator;
use Infrangible\CatalogAttributeGenerator\Model\ProductText;
use Infrangible\CatalogAttributeGenerator\Model\ResourceModel\CategoryNames;
use Infrangible\CatalogAttributeGenerator\Model\Template;
use Infrangible\Core\Helper\Attribute;
use Infrangible\Core\Helper\Product as ProductHelper;
use Infrangible\Core\Helper\Stores;
use Magento\Catalog\Model\Product;
use Magento\Catalog\Model\Product\Action;
use Magento\Catalog\Model\ResourceModel\Eav\Attribute as CatalogAttribute;
use Magento\Catalog\Model\ResourceModel\Product\Collection;
use Magento\Framework\Exception\LocalizedException;
use Magento\Store\Model\Store;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Tests for which store views the texts are saved.
 */
class GeneratorTest extends TestCase
{
    /**
     * The only store view of a shop shares its values with the default ones.
     *
     * @param int $scope
     * @param int[] $storeIds
     * @param int[] $expected
     *
     * @dataProvider getStoreViews
     * @return void
     * @throws LocalizedException
     */
    #[DataProvider('getStoreViews')]
    public function testStoreViews(int $scope, array $storeIds, array $expected): void
    {
        $attribute = $this->createStub(CatalogAttribute::class);
        $attribute->method('getAttributeCode')->willReturn('meta_title');
        $attribute->method('getData')->willReturn($scope);

        $attributeHelper = $this->createStub(Attribute::class);
        $attributeHelper->method('getAttribute')->willReturn($attribute);

        $storeHelper = $this->createStub(Stores::class);
        $storeHelper->method('getStores')->willReturn(array_map($this->createStore(...), $storeIds));

        $product = $this->createStub(Product::class);
        $product->method('getId')->willReturn(5);

        $collection = $this->createStub(Collection::class);
        $collection->method('getAllIds')->willReturn([5]);
        $collection->method('getIterator')->willReturnCallback(
            static fn (): ArrayIterator => new ArrayIterator([$product])
        );

        $productHelper = $this->createStub(ProductHelper::class);
        $productHelper->method('getProductCollection')->willReturn($collection);

        $productText = $this->createStub(ProductText::class);
        $productText->method('getText')->willReturn('Text');

        $savedStoreIds = [];

        $productAction = $this->createStub(Action::class);
        $productAction->method('updateAttributes')->willReturnCallback(
            static function (mixed ...$arguments) use (&$savedStoreIds, $productAction): Action {
                $savedStoreIds[] = $arguments[ 2 ];

                return $productAction;
            }
        );

        $generator = new Generator(
            $productHelper,
            $storeHelper,
            $attributeHelper,
            $this->createStub(CategoryNames::class),
            $productText,
            $productAction,
            new Variables()
        );

        $this->assertSame([5], $generator->process($this->createStub(Template::class), null, false));
        $this->assertSame($expected, $savedStoreIds);
    }

    /**
     * Returns scopes and store views with the expected ones.
     *
     * @return array<string, array{int, int[], int[]}>
     */
    public static function getStoreViews(): array
    {
        return [
            'one store view'      => [CatalogAttribute::SCOPE_STORE, [1], [1]],
            'several store views' => [CatalogAttribute::SCOPE_STORE, [1, 2], [0, 1, 2]],
            'global attribute'    => [CatalogAttribute::SCOPE_GLOBAL, [1, 2], [0]]
        ];
    }

    /**
     * Creates a store view.
     *
     * @param int $storeId
     *
     * @return Store
     */
    private function createStore(int $storeId): Store
    {
        $store = $this->createStub(Store::class);
        $store->method('getId')->willReturn($storeId);

        return $store;
    }
}
