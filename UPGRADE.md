Upgrade Guide
=============

## v3.0

### PHP, Symfony and ProcessBundle versions

PHP 8.2 and Symfony 6.4 are no longer supported: upgrade to PHP 8.3 or later, to Symfony 7.4 or 8.x and to
`cleverage/process-bundle` 6 (see its `UPGRADE.md`) before installing v3.0 (Composer keeps the bundle on v2
otherwise).

### Removal of the code deprecated in 2.x

The deprecations of 2.x are removed: fix the `Since cleverage/cache-process-bundle 2.x` notices of your logs before
upgrading.

#### Configuration key

A key under `cleverage_cache_process` is rejected (it was ignored with a deprecation since 2.3): `cache:clear` fails
with `Unrecognized option "foo" under "cleverage_cache_process"`. The bundle has no configuration: remove the key
(`cleverage_cache_process: ~` is still accepted).

#### Tasks and service container

The tasks are private services and their former ids are removed (deprecated aliases since 2.3):

| Removed service id                 | Class     | Code        |
|------------------------------------|-----------|-------------|
| `cleverage_cache_process.task.get` | `GetTask` | `cache_get` |
| `cleverage_cache_process.task.set` | `SetTask` | `cache_set` |

Reference them by their code in the processes (`task: cache_get`). `$container->get(GetTask::class)` fails: use
dependency injection, or in a functional test the test container (`static::getContainer()->get()`).

#### Adapter registry

The `code` of the adapters is required (deprecated without code since 2.3): a service tagged `cleverage.cache.adapter`
without `code` fails the container compilation with `The "<id>" cache adapter service (<class>) is tagged
"cleverage.cache.adapter" without a "code" attribute: ...`. Declare its code (the one returned by `getCode()`) with the
`#[AsCacheAdapter(code: 'my_adapter')]` attribute or the `code` attribute of the tag (a Symfony cache pool tagged
directly fails with `The "<id>" cache pool (<class>) is tagged ...`: add the `code` attribute to its tag):

```yaml
# config/services.yaml
App\Cache\MyAdapter:
    tags: [{ name: cleverage.cache.adapter, code: my_adapter }]
```

An abstract tagged service is skipped without `code` (a parent definition, its children are registered with their own
tags), and fails the container compilation with a `code`: tag its child definitions instead.

`AdapterRegistry::addAdapter()` is removed (deprecated since 2.3), and the service locator of the adapters is a required
argument of the `AdapterRegistry` constructor. In your tests, build the registry with a locator:
`new AdapterRegistry(new ServiceLocator(['my_adapter' => static fn () => new MyAdapter()]))`.

#### Final classes

`GetTask`, `SetTask`, `AdapterRegistry` and `CleverAgeCacheProcessBundle` are `final` (`@final since 2.3`): a class
extending one of them fails with `Class ... cannot extend final class ...`, and PHPUnit can no longer create a mock or a
stub of them. Write your own task (extending `AbstractCacheTask`, which stays open) instead, and build the real classes
in your tests: replace a test double of `AdapterRegistry` with `new AdapterRegistry(new ServiceLocator([...]))`, giving
the adapters by code.

## v2.3

Unless stated otherwise, the deprecations below trigger a notice (`Since cleverage/cache-process-bundle 2.3: ...`)
and will be removed in 3.0.

### Process bundle 5.4

`cleverage/process-bundle` `^5.4` is required: follow its
[upgrade guide](https://github.com/cleverage/process-bundle/blob/main/UPGRADE.md#v54).

### Configuration key

The configuration key of the bundle is `cleverage_cache_process`: `clever_age_cache_process` is no longer recognized.
The bundle has no configuration, so remove the key: configuring one under `cleverage_cache_process` is deprecated (the
keys were ignored), it will be rejected in 3.0.

### Task codes and service ids

Reference the tasks by their code instead of their service:

```yaml
tasks:
    get:
        # Before (deprecated)
        service: '@CleverAge\CacheProcessBundle\Task\GetTask'
        # After
        task: cache_get
```

| Former service id (deprecated alias) | Class     | Code        |
|--------------------------------------|-----------|-------------|
| `cleverage_cache_process.task.get`   | `GetTask` | `cache_get` |
| `cleverage_cache_process.task.set`   | `SetTask` | `cache_set` |

The service id of the tasks is their class name. Fetching them from the service container (`$container->get()`) is
deprecated: they will be private in 3.0.

### Adapter codes

Registering an adapter without code is deprecated: declare its code (the one returned by `getCode()`) with the
`#[AsCacheAdapter(code: 'my_adapter')]` attribute or the `code` attribute of the `cleverage.cache.adapter` tag, so that
it is only instantiated when used. `AdapterRegistry::addAdapter()` is deprecated.

```yaml
# config/services.yaml
App\Cache\MyAdapter:
    tags: [{ name: cleverage.cache.adapter, code: my_adapter }]
```

### Final classes

`GetTask`, `SetTask`, `AdapterRegistry` and `CleverAgeCacheProcessBundle` are marked `@final`, they will be `final` in
3.0 (extending them triggers a deprecation with the Symfony `DebugClassLoader`). `AbstractCacheTask` and `Adapter` stay
open. `CleverAgeCacheProcessExtension` and `RegisterAdaptersPass` are `@internal`.

### Exceptions

The bundle throws exceptions implementing `ProcessExceptionInterface` of the process bundle, extending the SPL
exceptions thrown before: existing `catch` blocks keep working.

## v2.0

### PHP, Symfony and ProcessBundle versions

PHP 8.1 and Symfony 7.3 are no longer supported: upgrade to PHP 8.2 or later, to Symfony 6.4, 7.4 or 8.x and to
`cleverage/process-bundle` 5 (see its `UPGRADE.md`) before installing v2.0 (Composer keeps the bundle on v1
otherwise). There is no other change for the applications.
