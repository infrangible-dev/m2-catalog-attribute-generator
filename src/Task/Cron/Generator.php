<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogAttributeGenerator\Task\Cron;

use Infrangible\Task\Cron\Base;
use Infrangible\CatalogAttributeGenerator\Traits\Task;

/**
 * The cron job task_catalog_attribute_generator, which fills attributes of products from templates.
 */
class Generator extends Base
{
    use Task;
}
