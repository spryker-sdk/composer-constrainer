<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

namespace SprykerSdk\Zed\ComposerConstrainer\Business\Finder\ExtendedModuleFinder;

use Closure;
use Generated\Shared\Transfer\UsedModuleCollectionTransfer;
use Generated\Shared\Transfer\UsedModuleTransfer;
use ReflectionClass;
use Roave\BetterReflection\BetterReflection;
use Roave\BetterReflection\Reflector\DefaultReflector;
use Roave\BetterReflection\SourceLocator\Type\SingleFileSourceLocator;
use SprykerSdk\Zed\ComposerConstrainer\Business\Finder\FinderInterface;
use SprykerSdk\Zed\ComposerConstrainer\ComposerConstrainerConfig;
use Symfony\Component\Finder\Finder;
use Symfony\Component\Finder\SplFileInfo;

class ExtendedModuleFinder implements FinderInterface
{
    protected const string DEPENDENCY_PROVIDER_SUFFIX = 'DependencyProvider';

    protected const string FACADE_METHOD_PATTERN = '/^add(\w*Facade|Facade\w+)$/';

    public function __construct(protected ComposerConstrainerConfig $config)
    {
    }

    public function find(): UsedModuleCollectionTransfer
    {
        $usedModuleCollectionTransfer = new UsedModuleCollectionTransfer();

        if (!is_dir($this->config->getSourceDirectory())) {
            return $usedModuleCollectionTransfer;
        }

        foreach ($this->createFinder() as $splFileInfo) {
            $usedModuleCollectionTransfer = $this->addExtendedModules($usedModuleCollectionTransfer, $splFileInfo);
        }

        return $usedModuleCollectionTransfer;
    }

    /**
     * @return \Symfony\Component\Finder\Finder<\Symfony\Component\Finder\SplFileInfo>
     */
    protected function createFinder(): Finder
    {
        $finder = new Finder();
        $finder
            ->files()
            ->in($this->config->getSourceDirectory())
            ->filter($this->getFileFilter())
            ->exclude($this->config->getExcludedNamespaces())
            ->name('*.php');

        return $finder;
    }

    protected function getFileFilter(): Closure
    {
        return function (SplFileInfo $fileInfo) {
            return !preg_match('/src\/(.*?)\/(.*?)\/(.*?)Config.php/', $fileInfo->getPathname());
        };
    }

    protected function addExtendedModules(UsedModuleCollectionTransfer $usedModuleCollectionTransfer, SplFileInfo $splFileInfo): UsedModuleCollectionTransfer
    {
        $coreNamespaces = $this->config->getCoreNamespaces();
        $pattern = sprintf('/(?<organization>%s)\\\\(Client|Glue|Shared|Service|Yves|Zed)\\\\(?<module>\w*)\\\\/', implode('|', $coreNamespaces));

        foreach ($this->getExtendedClassesInFile($splFileInfo) as $extendedClassName) {
            if (preg_match_all($pattern, $extendedClassName, $matches, PREG_SET_ORDER)) {
                foreach ($matches as $match) {
                    $usedModuleTransfer = new UsedModuleTransfer();
                    $usedModuleTransfer
                        ->setOrganization($match['organization'])
                        ->setModule($match['module']);

                    $usedModuleCollectionTransfer->addUsedModule($usedModuleTransfer);
                }
            }
        }

        return $usedModuleCollectionTransfer;
    }

    /**
     * @return array<string>
     */
    protected function getExtendedClassesInFile(SplFileInfo $splFileInfo): array
    {
        $pathname = $splFileInfo->getPathname();

        if ($pathname === '') {
            return [];
        }

        $astLocator = (new BetterReflection())->astLocator();
        $reflector = new DefaultReflector(new SingleFileSourceLocator($pathname, $astLocator));
        $classes = $reflector->reflectAllClasses();
        $extendedClasses = [];

        foreach ($classes as $class) {
            $classNameFragments = explode('\\', $class->getName());
            array_shift($classNameFragments);
            $reflectionClass = new ReflectionClass($class->getName());
            $extended = $reflectionClass->getParentClass();

            if (!$extended) {
                continue;
            }

            $extendedClassNameFragments = explode('\\', $extended->getName());
            array_shift($extendedClassNameFragments);

            if ($classNameFragments !== $extendedClassNameFragments) {
                continue;
            }

            if ($this->isDependencyProvider($reflectionClass) && !$this->overridesFacadeMethod($reflectionClass, $extended)) {
                continue;
            }

            $extendedClasses[] = $extended->getName();
        }

        return $extendedClasses;
    }

    /**
     * @param \ReflectionClass<object> $reflectionClass
     */
    protected function isDependencyProvider(ReflectionClass $reflectionClass): bool
    {
        return str_ends_with($reflectionClass->getShortName(), static::DEPENDENCY_PROVIDER_SUFFIX);
    }

    /**
     * @param \ReflectionClass<object> $reflectionClass
     * @param \ReflectionClass<object> $parentReflectionClass
     */
    protected function overridesFacadeMethod(ReflectionClass $reflectionClass, ReflectionClass $parentReflectionClass): bool
    {
        foreach ($reflectionClass->getMethods() as $reflectionMethod) {
            if ($reflectionMethod->getDeclaringClass()->getName() !== $reflectionClass->getName()) {
                continue;
            }

            if (!preg_match(static::FACADE_METHOD_PATTERN, $reflectionMethod->getName())) {
                continue;
            }

            if ($parentReflectionClass->hasMethod($reflectionMethod->getName()) && !$parentReflectionClass->getMethod($reflectionMethod->getName())->isPrivate()) {
                return true;
            }
        }

        return false;
    }
}
