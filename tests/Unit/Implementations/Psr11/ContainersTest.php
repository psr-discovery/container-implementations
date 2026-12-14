<?php

declare(strict_types=1);

use Composer\Semver\Constraint\ConstraintInterface;
use Composer\Semver\{Semver, VersionParser};
use Psr\Container\{ContainerInterface, NotFoundExceptionInterface};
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

dataset('installed implementations', [
    'illuminate/container',
    'symfony/dependency-injection',
    'league/container',
    'laminas/laminas-servicemanager',
    'php-di/php-di',
    'yiisoft/di',
    'aura/di',
    'joomla/di',
    'spiral/core',
    'internal/container',
    'topthink/think-container',
]);

it('lists its candidates in priority order', function (): void {
    expect(array_keys(Containers::candidates()->all()))->toBe([
        'laravel/framework',
        'illuminate/container',
        'symfony/symfony',
        'symfony/dependency-injection',
        'league/container',
        'laminas/laminas-servicemanager',
        'php-di/php-di',
        'yiisoft/di',
        'silverstripe/framework',
        'aura/di',
        'joomla/di',
        'spiral/core',
        'internal/container',
        'topthink/think-container',
    ]);
});

it('appends the candidates that need configuration in allCandidates()', function (): void {
    expect(array_keys(Containers::allCandidates()->all()))->toBe([
        ...array_keys(Containers::candidates()->all()),
        'contributte/psr11-container-interface',
        'firehed/container',
        'tempest/framework',
        'tempest/container',
        'pimple/pimple',
        'sanmai/di-container',
        'laminas/laminas-di',
        'hyperf/di',
    ]);
});

it('lists tempest/container and tempest/framework from 3.4, the first release whose container is a PSR-11 container', function (string $package): void {
    $version = Containers::allCandidates()->get($package)?->getVersion() ?? '';

    expect(Semver::satisfies('3.4.0', $version))->toBeTrue()
        ->and(Semver::satisfies('3.21.0', $version))->toBeTrue()
        ->and(Semver::satisfies('3.3.1', $version))->toBeFalse()
        ->and(Semver::satisfies('2.14.0', $version))->toBeFalse();
})->with(['tempest/container', 'tempest/framework']);

it('does not build tempest/container, whose get() throws no PSR-11 exception for an unknown entry', function (): void {
    expect(Containers::candidates()->has('tempest/container'))->toBeFalse()
        ->and(Containers::candidates()->has('tempest/framework'))->toBeFalse();
});

it('does not build pimple/pimple, whose PSR-11 container wraps a Pimple container it has to be given', function (string $package): void {
    expect(Containers::candidates()->has($package))->toBeFalse()
        ->and(Containers::allCandidates()->has($package))->toBeTrue();
})->with(['pimple/pimple']);

it('does not build a container whose get() throws no PSR-11 exception for an unknown entry', function (string $package): void {
    expect(Containers::candidates()->has($package))->toBeFalse()
        ->and(Containers::allCandidates()->has($package))->toBeTrue();
})->with(['sanmai/di-container', 'laminas/laminas-di']);

it('does not build hyperf/di, whose container resolves a class only inside a Hyperf application', function (string $package): void {
    expect(Containers::candidates()->has($package))->toBeFalse()
        ->and(Containers::allCandidates()->has($package))->toBeTrue();
})->with(['hyperf/di']);

it('starts the range of a package at the right release', function (string $package, string $without, string $with): void {
    $version = Containers::allCandidates()->get($package)?->getVersion() ?? '';

    expect(Semver::satisfies($with, $version))->toBeTrue()
        ->and(Semver::satisfies($without, $version))->toBeFalse();
})->with([
    'pimple/pimple at 3.2, the first release with a PSR-11 container' => ['pimple/pimple', '3.1.0', '3.2.0'],
    'laminas/laminas-di at 3.10, the first release that installs on PHP 8.2' => ['laminas/laminas-di', '3.9.1', '3.10.0'],
    'hyperf/di at 3.0, the first release for PHP 8' => ['hyperf/di', '2.2.33', '3.0.0'],
    'topthink/think-container at 2.0, the first release with a PSR-11 container' => ['topthink/think-container', '1.0.0', '2.0.0'],
]);

it('builds a topthink/think-container container that throws a PSR-11 exception for an unknown entry', function (): void {
    $container = Containers::candidates()->get('topthink/think-container')?->build();
    $thrown = null;

    try {
        $container?->get('missing');
    } catch (Throwable $throwable) {
        $thrown = $throwable;
    }

    expect($container)->toBeInstanceOf(ContainerInterface::class)
        ->and($container->has('missing'))->toBeFalse()
        ->and($thrown)->toBeInstanceOf(NotFoundExceptionInterface::class);
});

it('gives every candidate a version constraint Composer can parse', function (): void {
    $parser = new VersionParser();

    foreach (Containers::allCandidates()->all() as $candidate) {
        expect($parser->parseConstraints($candidate->getVersion()))->toBeInstanceOf(ConstraintInterface::class);
    }
});

it('discovers and builds each implementation installed for development', function (string $package): void {
    $candidate = Containers::candidates()->get($package);

    expect($candidate)->toBeInstanceOf(CandidateEntity::class);

    $built = $candidate->build();
    Containers::prefer($package);

    expect($built)->toBeInstanceOf(ContainerInterface::class)
        ->and(Discover::container())->toBeInstanceOf($built::class);
})->with('installed implementations');

it('leaves out php-di 5, whose container cannot be built without arguments', function (): void {
    $version = Containers::candidates()->get('php-di/php-di')?->getVersion() ?? '';

    expect(Semver::satisfies('7.1.1', $version))->toBeTrue()
        ->and(Semver::satisfies('5.4.6', $version))->toBeFalse();
});

it('offers illuminate/container from the same release as laravel/framework', function (): void {
    $version = Containers::candidates()->get('illuminate/container')?->getVersion() ?? '';

    expect($version)->toBe(Containers::candidates()->get('laravel/framework')?->getVersion())
        ->and(Semver::satisfies('12.0.0', $version))->toBeTrue();
});

it('accepts Laravel from 12 and none of the releases before it', function (string $package): void {
    $version = Containers::candidates()->get($package)?->getVersion() ?? '';

    expect(Semver::satisfies('12.0.0', $version))->toBeTrue()
        ->and(Semver::satisfies('13.0.0', $version))->toBeTrue()
        ->and(Semver::satisfies('11.47.0', $version))->toBeFalse()
        ->and(Semver::satisfies('7.30.6', $version))->toBeFalse();
})->with(['laravel/framework', 'illuminate/container']);

it('returns the same candidates collection on every call', function (): void {
    expect(Containers::candidates())->toBe(Containers::candidates())
        ->and(Containers::allCandidates())->toBe(Containers::allCandidates());
});

it('discovers a candidate passed to add() once it is preferred', function (): void {
    $instance = mock(ContainerInterface::class);
    Containers::add(CandidateEntity::create('pestphp/pest', '*', static fn (): object => $instance));
    Containers::prefer('pestphp/pest');

    expect(Containers::discover())->toBe($instance);
});

it('discovers only from the candidates passed to set()', function (): void {
    $instance = mock(ContainerInterface::class);
    Containers::set(CandidatesCollection::create([
        CandidateEntity::create('pestphp/pest', '*', static fn (): object => $instance),
    ]));

    expect(Containers::discover())->toBe($instance);
});

it('discovers nothing when no candidate is installed', function (): void {
    Containers::set(CandidatesCollection::create([
        CandidateEntity::create('vendor/missing', '^1.0', static fn (): object => new stdClass()),
    ]));

    expect(Containers::discover())->toBeNull()
        ->and(Containers::singleton())->toBeNull();
});

it('builds a new instance on every discover() call', function (): void {
    Containers::set(CandidatesCollection::create([
        CandidateEntity::create('pestphp/pest', '*', static fn (): object => mock(ContainerInterface::class)),
    ]));

    expect(Containers::discover())->toBeInstanceOf(ContainerInterface::class)->not->toBe(Containers::discover());
});

it('returns one instance from singleton()', function (): void {
    Containers::set(CandidatesCollection::create([
        CandidateEntity::create('pestphp/pest', '*', static fn (): object => mock(ContainerInterface::class)),
    ]));

    expect(Containers::singleton())->toBeInstanceOf(ContainerInterface::class)->toBe(Containers::singleton());
});

it('returns the instance passed to use() from discover() and singleton()', function (): void {
    $instance = mock(ContainerInterface::class);
    Containers::use($instance);

    expect(Containers::discover())->toBe($instance)
        ->and(Containers::singleton())->toBe($instance);
});

it('returns to discovery when use() is given null', function (): void {
    $discovered = mock(ContainerInterface::class);
    Containers::set(CandidatesCollection::create([
        CandidateEntity::create('pestphp/pest', '*', static fn (): object => $discovered),
    ]));
    Containers::use(mock(ContainerInterface::class));
    Containers::use(null);

    expect(Containers::using())->toBeNull()
        ->and(Containers::discover())->toBe($discovered);
});

it('lists the installed candidates through discoveries()', function (): void {
    Containers::set(CandidatesCollection::create([
        CandidateEntity::create('pestphp/pest', '*', static fn (): object => new stdClass()),
        CandidateEntity::create('vendor/missing', '^1.0', static fn (): object => new stdClass()),
    ]));

    $packages = array_map(static fn (CandidateEntity $candidate): string => $candidate->getPackage(), Containers::discoveries());

    expect($packages)->toContain('pestphp/pest')->not->toContain('vendor/missing');
});
