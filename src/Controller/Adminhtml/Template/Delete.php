<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogAttributeGenerator\Controller\Adminhtml\Template;

use Infrangible\CatalogAttributeGenerator\Traits\Template;

/**
 * Deletes a template.
 */
class Delete extends \Infrangible\BackendWidget\Controller\Backend\Object\Delete
{
    use Template;

    /**
     * Returns the message after deleting.
     *
     * @return string
     */
    protected function getObjectDeletedMessage(): string
    {
        return (string)__('The template has been deleted.');
    }
}
