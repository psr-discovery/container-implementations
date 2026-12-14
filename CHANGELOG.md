# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/), and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [1.7.0] - 2026-12-13

### Added

-   [`topthink/think-container`](https://github.com/top-think/think-container) `^2.0 | ^3.0`, the container of ThinkPHP, is instantiated automatically. It ranks last, so `Discover::container()` returns it only where it returned `null` before.
-   `Discover::containers()` lists [`pimple/pimple`](https://github.com/silexphp/Pimple) `^3.2`, [`sanmai/di-container`](https://github.com/sanmai/di-container) `^0.1 | ^0.2`, [`laminas/laminas-di`](https://github.com/laminas/laminas-di) `^3.10` and [`hyperf/di`](https://github.com/hyperf/di) `^3.0`. None is instantiated. `Pimple\Psr11\Container` wraps a Pimple container that the application has to supply. `DIContainer\Container` and `Laminas\Di\DefaultContainer` throw no PSR-11 exception for an unknown entry. `Hyperf\Di\Container` resolves a class only inside a Hyperf application.

### Removed

-   `laravel/framework` and `illuminate/container` are accepted from 12 only (`^12.0 | ^13.0`). Laravel 7 to 11 are end-of-life. On those releases `Discover::container()` no longer returns `Illuminate\Container\Container`, and `Discover::containers()` no longer lists the two packages.

## [1.6.0] - 2026-12-13

### Added

-   `Discover::containers()` lists [`tempest/container`](https://github.com/tempestphp/tempest-container) `^3.4`, the container of Tempest, and `tempest/framework`, which replaces it. 3.4.0 is the first release whose container implements PSR-11. It is not instantiated: its `get()` throws a `ReflectionException` for an unknown entry, where PSR-11 asks for a `NotFoundExceptionInterface`.

## [1.5.0] - 2026-12-12

### Removed

-   The candidate for `psr-mock/container-implementation`. No package of that name has been published, so it never matched. It returns when the package exists.

## [1.4.0] - 2026-12-09

### Added

-   Support for [`spiral/core`](https://github.com/spiral/core) `^3.0`.
-   Support for [`internal/container`](https://github.com/php-internal/container) `^1.0`.
-   Support for [`firehed/container`](https://github.com/Firehed/container) `^1.0`, among the candidates that need configuration.
-   Support for `illuminate/container` 7, the release `laravel/framework` was already supported from.

## [1.3.0] - 2026-12-08

### Added

-   `Containers::using()` returns the instance set with `use()`, and `Discover::container()` now returns that instance instead of ignoring it.
-   Support for newer releases: `laravel/framework` 12 and 13, `illuminate/container` 11 to 13, `symfony/dependency-injection` and `symfony/symfony` 8, `league/container` 5, `laminas/laminas-servicemanager` 4, `silverstripe/framework` 5 and 6, `aura/di` 5, and `contributte/psr11-container-interface` 0.5 to 0.7.

### Changed

-   Require `psr-discovery/discovery` `^1.3`, which is what makes `Discover` honour `use()`.
-   `Containers::singleton()` and `Discover::container(singleton: true)` now return the same instance. Each used to keep its own.
-   `add()`, `prefer()` and `set()` no longer clear an instance set with `use()`. It stays in use until `use(null)`.
-   `joomla/di` is supported at `^3.0 | ^4.0` instead of `^1.5 | ^2.0`. The older releases cannot be installed on PHP 8.2, which this package requires.

### Fixed

-   `Containers::prefer()` no longer discards the default candidates when it is the first call made to the registry.
-   The README's "Using a Specific Implementation" example passed a package name to `use()`, which accepts an instance.
-   The mock candidate was `psr-mock/event-dispatcher-implementation`, a PSR-14 package. It is now `psr-mock/container-implementation`, as the README states.
-   `Containers::allCandidates()` and `Discover::containers()` now reflect `add()`, `prefer()` and `set()` calls made after the list was first read.
-   `aura/di` was built with `new Aura\Di\Container()`, which fails because that constructor has required arguments, so the package was always skipped. It is now built through `Aura\Di\ContainerBuilder`, which works for `aura/di` 4 and 5.
-   `yiisoft/di` 1.0 to 1.3 require a `ContainerConfig`, so those releases were skipped. The builder now passes one.
-   `php-di/php-di` `^5.4.2` was offered, but its container cannot be constructed without arguments, so it was always skipped. The supported range is now `^6.0 | ^7.0`.
-   `contributte/psr11-container-interface` wraps a Nette container and cannot be constructed without one, so it was always skipped. It moved to the candidates that need configuration: `Containers::allCandidates()` and `Discover::containers()` still list it, and `Discover::container()` no longer tries to build it.

## [1.2.0] - 2024-12-05

### Added

-   Support `laravel/framework` `^11.0`

### Changed

-   Bump minimum supported PHP version to 8.2.

## [1.1.1] - 2024-03-04

### Changed

-   Bump minimum supported PHP version to 8.1.

## [1.1.0] - 2024-03-04

### Added

-   Support Symfony 7.0 components — [\@JanMikes](https://github.com/JanMikes) ([\#4](https://github.com/psr-discovery/container-implementations/pull/4))

## [1.0.0] - 2023-03-27

### Added

-   First release.
