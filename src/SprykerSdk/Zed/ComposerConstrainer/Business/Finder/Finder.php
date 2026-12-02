<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

namespace SprykerSdk\Zed\ComposerConstrainer\Business\Finder;

use Generated\Shared\Transfer\UsedModuleCollectionTransfer;

class Finder implements FinderInterface
{
    /**
     * @var array<\SprykerSdk\Zed\ComposerConstrainer\Business\Finder\FinderInterface>
     */
    protected $finders;

    /**
     * @param array<\SprykerSdk\Zed\ComposerConstrainer\Business\Finder\FinderInterface> $finders
     */
    public function __construct(array $finders)
    {
        $this->finders = $finders;
    }

    public function find(): UsedModuleCollectionTransfer
    {
        $usedModuleCollectionTransfer = new UsedModuleCollectionTransfer();

        foreach ($this->finders as $finder) {
            $usedModuleCollectionTransfer = $this->addToCollection($usedModuleCollectionTransfer, $finder);
        }

        return $usedModuleCollectionTransfer;
    }

    protected function addToCollection(
        UsedModuleCollectionTransfer $usedModuleCollectionTransfer,
        FinderInterface $usedModuleFinder
    ): UsedModuleCollectionTransfer {
        foreach ($usedModuleFinder->find()->getUsedModules() as $usedModule) {
            $usedModuleCollectionTransfer->addUsedModule($usedModule);
        }

        return $usedModuleCollectionTransfer;
    }
}
