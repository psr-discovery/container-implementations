<?php

declare(strict_types=1);

use Psr\Container\ContainerInterface;
use PsrDiscovery\Discover;
use PsrDiscovery\Implementations\Psr11\Containers;

beforeEach(function (): void {
    foreach ([Containers::class] as $registry) {
        $reflection = new ReflectionClass($registry);

        foreach (['candidates', 'extendedCandidates', 'singleton', 'using'] as $property) {
            $reflection->getProperty($property)->setValue(null, null);
        }
    }

    $discover = new ReflectionClass(Discover::class);

    foreach (['candidates', 'discovered', 'extendedCandidates', 'singletons'] as $property) {
        $discover->getProperty($property)->setValue(null, []);
    }
});

it('keeps the default candidates when prefer() is the first call', function (): void {
    Containers::prefer('league/container');

    $packages = array_keys(Containers::candidates()->all());

    expect($packages[0] ?? null)->toBe('league/container');
    expect($packages)->toContain('php-di/php-di');
});

it('reports the instance passed to use() through using()', function (): void {
    $instance = mock(ContainerInterface::class);
    Containers::use($instance);

    expect(Containers::using())->toBe($instance);
});

it('makes Discover::container() return the instance passed to use()', function (): void {
    $instance = mock(ContainerInterface::class);
    Containers::use($instance);

    expect(Discover::container())->toBe($instance);
});

it('lists the PSR-11 mock first', function (): void {
    expect(array_key_first(Containers::candidates()->all()))->toBe('psr-mock/container-implementation');
});
