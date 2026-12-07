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

namespace CleverAge\CacheProcessBundle\Tests\DependencyInjection\Compiler;

use CleverAge\CacheProcessBundle\Adapter\Adapter;
use CleverAge\CacheProcessBundle\DependencyInjection\Compiler\RegisterAdaptersPass;
use CleverAge\CacheProcessBundle\Registry\AdapterRegistry;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\DependencyInjection\ChildDefinition;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Definition;
use Symfony\Component\DependencyInjection\Exception\InvalidArgumentException;

#[CoversClass(RegisterAdaptersPass::class)]
#[UsesClass(AdapterRegistry::class)]
#[UsesClass(Adapter::class)]
class RegisterAdaptersPassTest extends TestCase
{
    public function testAdaptersWithACodeAreRegisteredInALocator(): void
    {
        $container = $this->createContainer(['app.adapter' => 'adapter', 'app.other' => 'other']);
        $container->compile(true);

        /** @var AdapterRegistry $registry */
        $registry = $container->get('cleverage_cache_process.registry.adapter');
        // Not instantiated with the registry
        self::assertFalse($container->initialized('app.adapter'));
        self::assertSame('adapter', $registry->getAdapter('adapter')->getCode());
        self::assertTrue($container->initialized('app.adapter'));
        self::assertFalse($container->initialized('app.other'));
        self::assertSame('other', $registry->getAdapter('other')->getCode());
    }

    public function testAdapterWithoutCodeFailsTheCompilation(): void
    {
        $container = $this->createContainer([]);
        $container->setDefinition('app.adapter', new Definition(Adapter::class))
            ->addTag('cleverage.cache.adapter');

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('The "app.adapter" cache adapter service ('.Adapter::class.') is tagged "cleverage.cache.adapter" without a "code" attribute: add the #[AsCacheAdapter(code: \'...\')] attribute to its class or the "code" attribute to its tag ({ name: cleverage.cache.adapter, code: ... }), the code returned by its getCode() method.');
        $container->compile(true);
    }

    public function testPoolWithoutCodeFailsTheCompilation(): void
    {
        $container = $this->createContainer([]);
        // A pool defined with "parent", as the FrameworkBundle pools: its class is the one of its parent
        $container->setDefinition('app.pool_parent', new Definition(ArrayAdapter::class))
            ->setAbstract(true);
        $container->setDefinition('app.pool', new ChildDefinition('app.pool_parent'))
            ->addTag('cleverage.cache.adapter');

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('The "app.pool" cache pool ('.ArrayAdapter::class.') is tagged "cleverage.cache.adapter" without a "code" attribute: add the "code" attribute to its tag ({ name: cleverage.cache.adapter, code: ... }).');
        $container->compile(true);
    }

    public function testAbstractAdapterWithoutCodeIsSkipped(): void
    {
        $container = $this->createContainer(['app.adapter' => 'adapter']);
        // A parent definition, its children are registered with their own tags
        $container->setDefinition('app.abstract_adapter', new Definition(Adapter::class))
            ->setAbstract(true)
            ->addTag('cleverage.cache.adapter');
        $container->compile(true);

        /** @var AdapterRegistry $registry */
        $registry = $container->get('cleverage_cache_process.registry.adapter');
        self::assertSame(['adapter'], array_keys($registry->getAdapters()));
    }

    public function testAbstractAdapterWithACodeFailsTheCompilation(): void
    {
        $container = $this->createContainer([]);
        $container->setDefinition('app.abstract_adapter', new Definition(Adapter::class))
            ->setAbstract(true)
            ->addTag('cleverage.cache.adapter', ['code' => 'adapter']);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('The "app.abstract_adapter" cache adapter service is abstract, it cannot be registered with the code "adapter": tag its child definitions instead.');
        $container->compile(true);
    }

    public function testDuplicateCodeFailsTheCompilation(): void
    {
        $container = $this->createContainer(['app.adapter' => 'adapter', 'app.adapter_duplicate' => 'adapter']);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('The cache adapter code "adapter" is used by the "app.adapter" and "app.adapter_duplicate" services.');
        $container->compile(true);
    }

    public function testEmptyCodeFailsTheCompilation(): void
    {
        $container = $this->createContainer([]);
        $container->setDefinition('app.adapter', new Definition(Adapter::class))
            ->addTag('cleverage.cache.adapter', ['code' => '']);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('The "code" attribute of the "cleverage.cache.adapter" tag of the "app.adapter" service must be a non-empty string.');
        $container->compile(true);
    }

    public function testPoolsAreWrappedInAnAdapter(): void
    {
        $container = $this->createContainer([]);
        $container->setParameter('app.pool_class', ArrayAdapter::class);
        $container->setDefinition('app.pool', new Definition(ArrayAdapter::class))
            ->setPublic(true)
            ->addTag('cleverage.cache.adapter', ['code' => 'pool']);
        // Pool defined with a parent, as the FrameworkBundle pools
        $container->setDefinition('app.abstract_pool', new Definition('%app.pool_class%'))
            ->setAbstract(true);
        $container->setDefinition('app.child_pool', new ChildDefinition('app.abstract_pool'))
            ->addTag('cleverage.cache.adapter', ['code' => 'child_pool'])
            ->addTag('cleverage.cache.adapter', ['code' => 'child_pool_other']);
        $container->compile(true);

        /** @var AdapterRegistry $registry */
        $registry = $container->get('cleverage_cache_process.registry.adapter');
        // Not instantiated with the registry
        self::assertFalse($container->initialized('app.pool'));
        $adapter = $registry->getAdapter('pool');
        self::assertInstanceOf(Adapter::class, $adapter);
        self::assertSame('pool', $adapter->getCode());
        self::assertTrue($container->initialized('app.pool'));

        // The items are stored in the pool
        $item = $adapter->getItem('key');
        $item->set('value');
        $adapter->save($item);
        /** @var ArrayAdapter $pool */
        $pool = $container->get('app.pool');
        self::assertSame('value', $pool->getItem('key')->get());

        $childAdapter = $registry->getAdapter('child_pool');
        self::assertInstanceOf(Adapter::class, $childAdapter);
        self::assertSame('child_pool', $childAdapter->getCode());
        // One pool shared by both codes
        $item = $childAdapter->getItem('key');
        $item->set('child');
        $childAdapter->save($item);
        self::assertSame('child', $registry->getAdapter('child_pool_other')->getItem('key')->get());
    }

    public function testServiceWithAnUnknownClassIsRegisteredAsIs(): void
    {
        $container = $this->createContainer([]);
        // Checked when fetched
        $container->setDefinition('app.adapter', (new Definition('App\\UnknownAdapter'))->setFactory([self::class, 'createAdapter']))
            ->setPublic(true)
            ->addTag('cleverage.cache.adapter', ['code' => 'factory']);
        $container->compile(true);

        /** @var AdapterRegistry $registry */
        $registry = $container->get('cleverage_cache_process.registry.adapter');
        self::assertSame($container->get('app.adapter'), $registry->getAdapter('factory'));
    }

    public function testServiceWithoutClassIsRegisteredAsIs(): void
    {
        $container = new ContainerBuilder();
        $container->setDefinition('cleverage_cache_process.registry.adapter', new Definition(AdapterRegistry::class, [null]));
        // Rejected later by the container compilation
        $container->setDefinition('app.adapter', new Definition())
            ->addTag('cleverage.cache.adapter', ['code' => 'adapter']);
        (new RegisterAdaptersPass())->process($container);

        self::assertFalse($container->hasDefinition('.cleverage_cache_process.adapter.adapter'));
    }

    public function testServiceThatIsNeitherAnAdapterNorAPoolFailsTheCompilation(): void
    {
        $container = $this->createContainer([]);
        $container->setDefinition('app.adapter', new Definition(\stdClass::class))
            ->addTag('cleverage.cache.adapter', ['code' => 'adapter']);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('The "app.adapter" service, tagged "cleverage.cache.adapter", must implement "CleverAge\CacheProcessBundle\Adapter\AdapterInterface" or "Symfony\Component\Cache\Adapter\AdapterInterface" (a Symfony cache pool), "stdClass" given.');
        $container->compile(true);
    }

    public static function createAdapter(): Adapter
    {
        return new Adapter(new ArrayAdapter(), 'factory');
    }

    public function testWithoutRegistry(): void
    {
        $container = new ContainerBuilder();
        (new RegisterAdaptersPass())->process($container);

        self::assertFalse($container->has('cleverage_cache_process.registry.adapter'));
    }

    /**
     * @param array<string, string> $adapters Codes of the adapters, indexed by service id
     */
    private function createContainer(array $adapters): ContainerBuilder
    {
        $container = new ContainerBuilder();
        $container->addCompilerPass(new RegisterAdaptersPass());
        $container->setDefinition('cleverage_cache_process.registry.adapter', new Definition(AdapterRegistry::class, [null]))
            ->setPublic(true);
        foreach ($adapters as $id => $code) {
            $container->setDefinition($id, new Definition(Adapter::class, [new Definition(ArrayAdapter::class), $code]))
                ->setPublic(true)
                ->addTag('cleverage.cache.adapter', ['code' => $code]);
        }

        return $container;
    }
}
