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

use CleverAge\CacheProcessBundle\Task\GetTask;
use CleverAge\CacheProcessBundle\Task\SetTask;

return static function (ContainerConfigurator $container): void {
    $services = $container->services();

    $services->set(GetTask::class)
        ->share(false)
        ->args([
            service('cleverage_cache_process.registry.adapter'),
        ])
        ->tag('cleverage.task', ['code' => 'cache_get']);

    $services->set(SetTask::class)
        ->share(false)
        ->args([
            service('cleverage_cache_process.registry.adapter'),
        ])
        ->tag('cleverage.task', ['code' => 'cache_set']);
};
