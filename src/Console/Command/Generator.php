<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogAttributeGenerator\Console\Command;

use Infrangible\Task\Console\Command\Task;

/**
 * The command task:catalog_attribute_generator, which fills attributes of products from templates.
 */
class Generator extends Task
{
    use \Infrangible\CatalogAttributeGenerator\Traits\Task;

    /**
     * Returns the class of the script that runs the task.
     *
     * @return string
     */
    protected function getClassName(): string
    {
        return Script\Generator::class;
    }

    /**
     * Returns the description of the command.
     *
     * @return string
     */
    protected function getCommandDescription(): string
    {
        return 'Fill attributes of products from templates';
    }
}
