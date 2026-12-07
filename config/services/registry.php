<?php

declare(strict_types=1);

/*
 * This file is part of the CleverAge/CacheProcessBundle package.
 *
 * Copyright (c) Clever-Age
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

use CleverAge\CacheProcessBundle\Registry\AdapterRegistry;

return static function (ContainerConfigurator $container): void {
    $services = $container->services();

    $services->set('cleverage_cache_process.registry.adapter', AdapterRegistry::class)
        ->private()
        ->args([
            null, // Service locator of the adapters by code, see RegisterAdaptersPass
        ]);

    $services->alias(AdapterRegistry::class, 'cleverage_cache_process.registry.adapter')
        ->private();
};
