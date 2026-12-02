<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

namespace SprykerSdk\Zed\ComposerConstrainer\Business\SprykerReflector;

use SprykerSdk\Zed\ComposerConstrainer\ComposerConstrainerConfig;
use Symfony\Component\Finder\SplFileInfo;

class SprykerYamlReflector
{
    /**
     * @var \SprykerSdk\Zed\ComposerConstrainer\ComposerConstrainerConfig
     */
    protected $config;

    /**
     * @todo Determin organisation properly
     *
     * @var string
     */
    protected $organisation = 'Spryker';

    /**
     * @var string
     */
    protected $packageName;

    /**
     * @var string
     */
    protected $moduleName;

    /**
     * @var string
     */
    protected $fileName;

    /**
     * @var string
     */
    protected $fileContent;

    public function __construct(ComposerConstrainerConfig $config, SplFileInfo $splFileInfo)
    {
        $this->config = $config;

        $this->fileContent = $splFileInfo->getContents();
        $this->fileName = $splFileInfo->getFilename();

        $this->packageName = SprykerReflectionHelper::relativeFilePathToPackageName($this->organisation, $splFileInfo->getRelativePathname());
        [, $this->moduleName] = SprykerReflectionHelper::packageNameToNamespace($this->packageName);
    }

    public function getPackageName(): string
    {
        return $this->packageName;
    }

    public function getOrganisation(): string
    {
        return $this->organisation;
    }

    public function getModuleName(): string
    {
        return $this->moduleName;
    }
}
