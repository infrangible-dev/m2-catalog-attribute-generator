<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogAttributeGenerator\Helper;

use Infrangible\Core\Helper\Stores;

/**
 * Reads the settings.
 */
class Data
{
    /**
     * @param Stores $storeHelper
     */
    public function __construct(protected Stores $storeHelper)
    {
    }

    /**
     * Tells whether the attributes are filled.
     *
     * @return bool
     */
    public function isEnabled(): bool
    {
        return $this->storeHelper->getStoreConfigFlag('infrangible_catalogattributegenerator/general/enabled');
    }
}
