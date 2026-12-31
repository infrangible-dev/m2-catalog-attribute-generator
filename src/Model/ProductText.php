<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogAttributeGenerator\Model;

use FeWeDev\Base\Variables;
use Infrangible\Core\Helper\Attribute;
use Infrangible\Core\Model\TextTemplate;
use Magento\Catalog\Model\Product;
use Magento\Framework\Exception\LocalizedException;

/**
 * Builds the text of a product from a template.
 */
class ProductText
{
    /** Length of the values of text fields in the database. */
    private const MAXIMUM_LENGTH = 255;

    /**
     * @param TextTemplate $textTemplate
     * @param Attribute $attributeHelper
     * @param Variables $variables
     */
    public function __construct(
        protected TextTemplate $textTemplate,
        protected Attribute $attributeHelper,
        protected Variables $variables
    ) {
    }

    /**
     * Returns the text.
     *
     * @param Template $template
     * @param Product $product
     * @param string $categories names of the categories
     * @param int $storeId
     *
     * @return string
     * @throws LocalizedException
     */
    public function getText(Template $template, Product $product, string $categories, int $storeId): string
    {
        $values = [Template::CATEGORIES => $categories];

        foreach ($template->getAttributeCodes() as $attributeCode) {
            $values[ $attributeCode ] = $this->getValue($product, $attributeCode, $storeId);
        }

        $text = $this->textTemplate->render($template->getTemplate(), $values);

        $attribute = $this->attributeHelper->getAttribute(Product::ENTITY, (string)$template->getAttributeId());
        $isTextField = $attribute->getBackendType() === 'varchar';

        if ($isTextField) {
            $text = $this->removeHtml($text);
        }

        // left-out values must not leave several spaces behind
        $text = trim((string)preg_replace('/[ \t]+/', ' ', $text));

        return $isTextField ? rtrim(mb_substr($text, 0, self::MAXIMUM_LENGTH)) : $text;
    }

    /**
     * Removes the HTML of descriptions, which text fields would show as it is.
     *
     * @param string $text
     *
     * @return string
     */
    private function removeHtml(string $text): string
    {
        $plainText = (string)preg_replace('/<\/?[a-z][^<>]*>/i', ' ', $text);

        if ($plainText === $text) {
            return $text;
        }

        // phpcs:ignore Magento2.Functions.DiscouragedFunction -- the result is plain text and escaped when it is shown
        $plainText = html_entity_decode($plainText, ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return (string)preg_replace('/\s+/u', ' ', $plainText);
    }

    /**
     * Returns the value of an attribute: the labels of options, and numbers without trailing zeros.
     *
     * @param Product $product
     * @param string $attributeCode
     * @param int $storeId
     *
     * @return string
     * @throws LocalizedException
     */
    private function getValue(Product $product, string $attributeCode, int $storeId): string
    {
        $value = $this->variables->stringValueOrDefault($product->getData($attributeCode));

        if ($value === '') {
            return '';
        }

        $options = $this->attributeHelper->getAttributeOptionValues(Product::ENTITY, $attributeCode, $storeId);

        if ($options !== []) {
            $labels = array_map(
                fn (string $optionId): string => $this->variables->stringValueOrDefault($options[ $optionId ] ?? null),
                explode(',', $value)
            );

            return implode(', ', array_filter($labels, static fn (string $label): bool => $label !== ''));
        }

        return preg_match('/^-?\d+\.\d+$/', $value) === 1 ? rtrim(rtrim($value, '0'), '.') : $value;
    }
}
