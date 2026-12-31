# Infrangible Catalog Attribute Generator

Fills text attributes of products from templates with the values of other attributes: names like "Brand Model Color",
search keywords or short descriptions.

## Templates

The templates are managed under Infrangible Solutions > Calculated Attributes:

- **Attribute:** the attribute to fill, a text field or text area. The SKU and the URL key cannot be filled.
- **Template:** `{{code}}` stands for the value of the attribute with this code, with the labels of options, and
  `{{categories}}` for the names of the active categories of the product. Text in square brackets is left out if one of
  its attributes has no value.
- **Attribute Set** and **Product Type** limit the products.
- **Only Products Without Value:** with "Yes", existing values are kept. With "No", they are replaced, also those that
  were entered by hand, and follow later changes of the other attributes.
- **Position:** the order of the templates, so that one can use the result of another one.

Example:

```text
{{manufacturer}} {{model}}[, {{color}}][, {{weight}} kg]
```

## Behavior

- The attributes are filled after a product was saved, and every night for all products, for example imported ones.
- **Store views:** the text is built with the values of each store view. A store view only gets an own value if its text
  differs from the default one. In a shop with a single store view, its values and labels are used.
- An empty text never replaces a value.
- Text fields get plain text, for example from a description with HTML, and are cut off after 255 characters.

## Configuration

Stores > Configuration > Infrangible Solutions > Calculated Attributes > Enabled. The module is disabled by default.

The cron job `task_catalog_attribute_generator` runs every night at 1:30 in the time zone of the default configuration.
The schedule can be changed under Tasks > Calculated Attributes.

## Test run

The test mode writes the number of changed products per template to the log without changing a product, also while the
module is disabled:

```bash
bin/magento task:catalog_attribute_generator --console --test
```

## Requirements

- Magento Open Source or Adobe Commerce 2.4.6 or newer
- PHP 8.1 or newer

## Installation

```bash
composer require infrangible/m2-catalog-attribute-generator
bin/magento module:enable Infrangible_CatalogAttributeGenerator
bin/magento setup:upgrade
```

In production mode, also run `bin/magento setup:di:compile`.

## License

Infrangible Catalog Attribute Generator is licensed under the MIT License - see the LICENSE file for details.
