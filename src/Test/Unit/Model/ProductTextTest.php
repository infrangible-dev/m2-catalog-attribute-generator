<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogAttributeGenerator\Test\Unit\Model;

use FeWeDev\Base\Variables;
use Infrangible\CatalogAttributeGenerator\Model\ProductText;
use Infrangible\CatalogAttributeGenerator\Model\Template;
use Infrangible\Core\Helper\Attribute;
use Infrangible\Core\Model\TextTemplate;
use Magento\Catalog\Model\Product;
use Magento\Eav\Model\Entity\Attribute as EavAttribute;
use Magento\Framework\Exception\LocalizedException;
use PHPUnit\Framework\TestCase;

/**
 * Tests the texts of products.
 */
class ProductTextTest extends TestCase
{
    /**
     * Options are replaced by their labels, and numbers have no trailing zeros.
     *
     * @return void
     * @throws LocalizedException
     */
    public function testValues(): void
    {
        $this->assertSame(
            'Shirt Red, Blue 1.5 kg Sale',
            $this->getText('{{name}} {{color}} {{weight}} kg {{categories}}', ['name', 'color', 'weight'], 'varchar')
        );
    }

    /**
     * Missing values leave no double spaces.
     *
     * @return void
     * @throws LocalizedException
     */
    public function testMissingValue(): void
    {
        $this->assertSame('Shirt new', $this->getText('{{name}} {{size}} new', ['name', 'size'], 'varchar'));
        $this->assertSame('Shirt', $this->getText('{{name}}[, size {{size}}]', ['name', 'size'], 'varchar'));
    }

    /**
     * Only text fields are cut off.
     *
     * @return void
     * @throws LocalizedException
     */
    public function testLength(): void
    {
        $template = str_repeat('ä', 300);

        $this->assertSame(255, mb_strlen($this->getText($template, [], 'varchar')));
        $this->assertSame(300, mb_strlen($this->getText($template, [], 'text')));
    }

    /**
     * Text fields show no HTML, but other special characters stay.
     *
     * @return void
     * @throws LocalizedException
     */
    public function testHtml(): void
    {
        $html = "<p>Warm &amp; dry</p>\n<ul><li>Light</li></ul>";

        $this->assertSame('Warm & dry Light', $this->getText($html, [], 'varchar'));
        $this->assertSame($html, $this->getText($html, [], 'text'));
        $this->assertSame('Weight < 5 kg &amp; more', $this->getText('Weight < 5 kg &amp; more', [], 'varchar'));
    }

    /**
     * Builds the text of a product.
     *
     * @param string $text
     * @param string[] $attributeCodes
     * @param string $backendType
     *
     * @return string
     * @throws LocalizedException
     */
    private function getText(string $text, array $attributeCodes, string $backendType): string
    {
        $template = $this->createStub(Template::class);
        $template->method('getTemplate')->willReturn($text);
        $template->method('getAttributeCodes')->willReturn($attributeCodes);

        $attribute = $this->createStub(EavAttribute::class);
        $attribute->method('getBackendType')->willReturn($backendType);

        $attributeHelper = $this->createStub(Attribute::class);
        $attributeHelper->method('getAttribute')->willReturn($attribute);
        $attributeHelper->method('getAttributeOptionValues')->willReturnCallback(
            static fn (string $entityType, string $attributeCode): array => $attributeCode === 'color' ?
                [4 => 'Red', 5 => 'Blue'] : []
        );

        $values = ['name' => 'Shirt', 'color' => '4,5', 'weight' => '1.5000'];

        $product = $this->createStub(Product::class);
        $product->method('getData')->willReturnCallback(
            static fn (string $attributeCode): ?string => $values[ $attributeCode ] ?? null
        );

        return (new ProductText(new TextTemplate(), $attributeHelper, new Variables()))->getText(
            $template,
            $product,
            'Sale',
            1
        );
    }
}
