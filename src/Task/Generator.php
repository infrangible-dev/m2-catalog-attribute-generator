<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogAttributeGenerator\Task;

use Exception;
use Infrangible\CatalogAttributeGenerator\Helper\Data;
use Infrangible\CatalogAttributeGenerator\Model\Generator as AttributeGenerator;
use Infrangible\CatalogAttributeGenerator\Model\ProductCache;
use Infrangible\CatalogAttributeGenerator\Model\ResourceModel\Template\CollectionFactory;
use Infrangible\Core\Helper\Registry;
use Infrangible\SimpleMail\Model\MailFactory;
use Infrangible\Task\Helper\Data as TaskHelper;
use Infrangible\Task\Model\ResourceModel\RunFactory as RunResourceFactory;
use Infrangible\Task\Model\RunFactory;
use Infrangible\Task\Task\Base;
use Magento\Framework\App\Filesystem\DirectoryList;
use Magento\Framework\Filesystem\Driver\File;
use Psr\Log\LoggerInterface;

/**
 * Fills attributes of all products from the templates, also of imported products.
 */
class Generator extends Base
{
    /** @var bool */
    private bool $emptyRun = true;

    /**
     * @param File $file
     * @param Registry $registryHelper
     * @param TaskHelper $helper
     * @param LoggerInterface $logging
     * @param DirectoryList $directoryList
     * @param RunFactory $runFactory
     * @param RunResourceFactory $runResourceFactory
     * @param MailFactory $mailFactory
     * @param Data $generatorHelper
     * @param CollectionFactory $templateCollectionFactory
     * @param AttributeGenerator $generator
     * @param ProductCache $productCache
     */
    public function __construct(
        File $file,
        Registry $registryHelper,
        TaskHelper $helper,
        LoggerInterface $logging,
        DirectoryList $directoryList,
        RunFactory $runFactory,
        RunResourceFactory $runResourceFactory,
        MailFactory $mailFactory,
        protected Data $generatorHelper,
        protected CollectionFactory $templateCollectionFactory,
        protected AttributeGenerator $generator,
        protected ProductCache $productCache
    ) {
        parent::__construct(
            $file,
            $registryHelper,
            $helper,
            $logging,
            $directoryList,
            $runFactory,
            $runResourceFactory,
            $mailFactory
        );
    }

    /**
     * Resets the result of a previous run.
     *
     * @return void
     */
    protected function prepare(): void
    {
        $this->emptyRun = true;
    }

    /**
     * Processes all templates.
     *
     * @return bool false if a template failed
     */
    protected function runTask(): bool
    {
        // the test mode shows the changes before the templates are enabled
        if (! $this->generatorHelper->isEnabled() && ! $this->isTest()) {
            $this->logging->debug('The calculated attributes are disabled');

            return true;
        }

        $templates = $this->templateCollectionFactory->create();

        $templates->addActiveFilter();

        $result = true;

        foreach ($templates->getItems() as $template) {
            try {
                $productIds = $this->generator->process($template, null, $this->isTest());

                if (! $this->isTest()) {
                    $this->productCache->clean($productIds);
                }

                $this->emptyRun = $this->emptyRun && $productIds === [];

                $this->logging->info(
                    sprintf(
                        '%s %d product(s) with the template: %s',
                        $this->isTest() ? 'Would change' : 'Changed',
                        count($productIds),
                        $template->getName()
                    )
                );
            } catch (Exception $exception) {
                $this->logging->error(
                    sprintf('The template: %s failed because: %s', $template->getName(), $exception->getMessage())
                );

                $result = false;
            }
        }

        return $result;
    }

    /**
     * Does nothing after the run.
     *
     * @param bool $success
     *
     * @return void
     */
    protected function dismantle(bool $success): void // phpcs:ignore Magento2.CodeAnalysis.EmptyBlock
    {
        // every value is finished on its own, there is nothing to clean up
    }

    /**
     * Tells whether nothing was changed.
     *
     * @return bool
     */
    public function isEmptyRun(): bool
    {
        return $this->emptyRun;
    }
}
