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
 * Saves a template.
 */
class Save extends \Infrangible\BackendWidget\Controller\Backend\Object\Save
{
    use Template;

    /**
     * Returns the message after adding.
     *
     * @return string
     */
    protected function getObjectCreatedMessage(): string
    {
        return __('The template has been created.')->render();
    }

    /**
     * Returns the message after editing.
     *
     * @return string
     */
    protected function getObjectUpdatedMessage(): string
    {
        return __('The template has been saved.')->render();
    }
}
