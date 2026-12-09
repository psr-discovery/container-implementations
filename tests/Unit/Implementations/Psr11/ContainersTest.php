<?php

declare(strict_types=1);

use Psr\Container\ContainerInterface;
use PsrDiscovery\Collections\CandidatesCollection;
use PsrDiscovery\Discover;
use PsrDiscovery\Entities\CandidateEntity;
use PsrDiscovery\Implementations\Psr11\Containers;

beforeEach(function (): void {
    foreach ([Containers::class] as $registry) {
        $reflection = new ReflectionClass($registry);

        foreach (['candidates', 'extendedCandidates', 'using'] as $property) {
            $reflection->getProperty($property)->setValue(null, null);
        }
    }

    $discover = new ReflectionClass(Discover::class);

    foreach (['candidates', 'discovered', 'extendedCandidates', 'singletons', 'snapshots'] as $property) {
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

it('adds to the list allCandidates() already returned', function (): void {
    $all = Containers::allCandidates();

    Containers::add(CandidateEntity::create('vendor/custom', '^1.0', static fn (): object => new stdClass()));

    expect($all->has('vendor/custom'))->toBeTrue();
});

it('replaces the list allCandidates() already returned when set() is called', function (): void {
    $all = Containers::allCandidates();

    Containers::set(CandidatesCollection::create([
        'vendor/custom' => CandidateEntity::create('vendor/custom', '^1.0', static fn (): object => new stdClass()),
    ]));

    expect($all->has('vendor/custom'))->toBeTrue();
    expect($all->has('php-di/php-di'))->toBeFalse();
});

it('reorders the list allCandidates() already returned when prefer() is called', function (): void {
    $all = Containers::allCandidates();

    Containers::prefer('league/container');

    expect(array_key_first($all->all()))->toBe('league/container');
});

it('shares its singleton with Discover', function (): void {
    Containers::set(CandidatesCollection::create([
        CandidateEntity::create('pestphp/pest', '*', static fn (): object => mock(ContainerInterface::class)),
    ]));

    expect(Containers::singleton())->toBe(Discover::container(singleton: true));
});

it('keeps the instance passed to use() when its candidates change', function (): void {
    $instance = mock(ContainerInterface::class);
    Containers::use($instance);

    Containers::add(CandidateEntity::create('vendor/custom', '^1.0', static fn (): object => new stdClass()));
    Containers::prefer('vendor/custom');
    Containers::set(CandidatesCollection::create());

    expect(Containers::using())->toBe($instance);
});
