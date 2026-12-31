<?php /** @noinspection PhpDeprecationInspection The constructor of Magento's models needs the registry. */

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
use Magento\Framework\Data\Collection\AbstractDb;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Model\AbstractModel;
use Magento\Framework\Model\Context;
use Magento\Framework\Model\ResourceModel\AbstractResource;
use Magento\Framework\Registry;

/**
 * A template for the value of an attribute.
 */
class Template extends AbstractModel
{
    /** Placeholder for the names of the categories of a product. */
    public const CATEGORIES = 'categories';

    /** Attributes with text fields that have to be unique or are used in addresses. */
    private const UNSUPPORTED_ATTRIBUTES = ['sku', 'url_key', 'url_path'];

    /**
     * @param Context $context
     * @param Registry $registry
     * @param Attribute $attributeHelper
     * @param TextTemplate $textTemplate
     * @param Variables $variables
     * @param AbstractResource|null $resource
     * @param AbstractDb|null $resourceCollection
     * @param array $data
     *
     * @phpstan-param array<string, mixed> $data
     *
     * @throws LocalizedException
     */
    public function __construct(
        Context $context,
        Registry $registry,
        protected Attribute $attributeHelper,
        protected TextTemplate $textTemplate,
        protected Variables $variables,
        ?AbstractResource $resource = null,
        ?AbstractDb $resourceCollection = null,
        array $data = []
    ) {
        parent::__construct($context, $registry, $resource, $resourceCollection, $data);
    }

    /**
     * Sets the resource model.
     *
     * @return void
     * @throws LocalizedException
     */
    protected function _construct(): void
    {
        $this->_init(ResourceModel\Template::class);
    }

    /**
     * Checks that the attribute can be filled and that all placeholders exist.
     *
     * @return self
     * @throws LocalizedException
     */
    public function validateBeforeSave(): self
    {
        $attribute = $this->attributeHelper->getAttribute(Product::ENTITY, (string)$this->getAttributeId());

        $isText = in_array($attribute->getBackendType(), ['varchar', 'text'], true) &&
            in_array($attribute->getData('frontend_input'), ['text', 'textarea'], true);

        if (! $isText || in_array($attribute->getAttributeCode(), self::UNSUPPORTED_ATTRIBUTES, true)) {
            throw new LocalizedException(__('Only text fields and text areas can be filled, but not the URL key.'));
        }

        foreach ($this->getAttributeCodes() as $attributeCode) {
            // the value would grow with every run
            if ($attributeCode === $attribute->getAttributeCode()) {
                throw new LocalizedException(__('The template must not contain the attribute that it fills.'));
            }

            try {
                $this->attributeHelper->getAttribute(Product::ENTITY, $attributeCode);
            } catch (LocalizedException) {
                throw new LocalizedException(__('There is no attribute with the code: %1', $attributeCode));
            }
        }

        parent::validateBeforeSave();

        return $this;
    }

    /**
     * Returns the name.
     *
     * @return string
     */
    public function getName(): string
    {
        return $this->variables->stringValueOrDefault($this->getData('name'));
    }

    /**
     * Returns the ID of the attribute to fill.
     *
     * @return int
     */
    public function getAttributeId(): int
    {
        return $this->variables->intValue($this->getData('attribute_id') ?? 0);
    }

    /**
     * Returns the template.
     *
     * @return string
     */
    public function getTemplate(): string
    {
        return $this->variables->stringValueOrDefault($this->getData('template'));
    }

    /**
     * Returns the codes of the attributes in the template.
     *
     * @return string[]
     */
    public function getAttributeCodes(): array
    {
        return array_values(array_diff($this->textTemplate->getCodes($this->getTemplate()), [self::CATEGORIES]));
    }

    /**
     * Tells whether the template contains the categories.
     *
     * @return bool
     */
    public function hasCategories(): bool
    {
        return in_array(self::CATEGORIES, $this->textTemplate->getCodes($this->getTemplate()), true);
    }

    /**
     * Returns the ID of the attribute set, 0 for all.
     *
     * @return int
     */
    public function getAttributeSetId(): int
    {
        return $this->variables->intValue($this->getData('attribute_set_id') ?? 0);
    }

    /**
     * Returns the product type, or an empty string for all.
     *
     * @return string
     */
    public function getTypeId(): string
    {
        return $this->variables->stringValueOrDefault($this->getData('type_id'));
    }

    /**
     * Tells whether existing values are kept.
     *
     * @return bool
     */
    public function isOnlyEmpty(): bool
    {
        return (bool)$this->getData('only_empty');
    }
}
