<?php

declare(strict_types=1);

namespace PsrDiscovery\Implementations\Psr11;

use Override;
use Psr\Container\ContainerInterface;
use PsrDiscovery\Collections\CandidatesCollection;
use PsrDiscovery\Contracts\Implementations\Psr11\ContainersContract;
use PsrDiscovery\Discover;
use PsrDiscovery\Entities\CandidateEntity;
use PsrDiscovery\Implementations\Implementation;

final class Containers extends Implementation implements ContainersContract
{
    private static ?CandidatesCollection $candidates = null;

    private static ?CandidatesCollection $extendedCandidates = null;

    private static ?ContainerInterface $using = null;

    #[Override]
    public static function add(CandidateEntity $candidate): void
    {
        parent::add($candidate);
        self::refreshExtendedCandidates();
    }

    /**
     * @psalm-suppress MixedInferredReturnType,MixedReturnStatement
     */
    #[Override]
    public static function allCandidates(): CandidatesCollection
    {
        if (self::$extendedCandidates instanceof CandidatesCollection) {
            return self::$extendedCandidates;
        }

        $extendedCandidates = CandidatesCollection::create();
        self::$extendedCandidates = $extendedCandidates;
        self::refreshExtendedCandidates();

        return $extendedCandidates;
    }

    /**
     * @psalm-suppress MixedInferredReturnType,MixedMethodCall,MixedReturnStatement
     */
    #[Override]
    public static function candidates(): CandidatesCollection
    {
        if (self::$candidates instanceof CandidatesCollection) {
            return self::$candidates;
        }

        self::$candidates = CandidatesCollection::create();

        // psr-mock/container-implementation is not published yet. Its candidate goes here, ahead of the others, when it is.

        self::$candidates->add(CandidateEntity::create(
            package: 'laravel/framework',
            version: '^12.0 | ^13.0',
            builder: static fn (string $class = '\Illuminate\Container\Container'): object => new $class(),
        ));

        self::$candidates->add(CandidateEntity::create(
            package: 'illuminate/container',
            version: '^12.0 | ^13.0',
            builder: static fn (string $class = '\Illuminate\Container\Container'): object => new $class(),
        ));

        self::$candidates->add(CandidateEntity::create(
            package: 'symfony/symfony',
            version: '^3.3 | ^4.0 | ^5.0 | ^6.0 | ^7.0 | ^8.0',
            builder: static fn (string $class = '\Symfony\Component\DependencyInjection\Container'): object => new $class(),
        ));

        self::$candidates->add(CandidateEntity::create(
            package: 'symfony/dependency-injection',
            version: '^3.3 | ^4.0 | ^5.0 | ^6.0 | ^7.0 | ^8.0',
            builder: static fn (string $class = '\Symfony\Component\DependencyInjection\Container'): object => new $class(),
        ));

        self::$candidates->add(CandidateEntity::create(
            package: 'league/container',
            version: '^3.0 | ^4.0 | ^5.0',
            builder: static fn (string $class = '\League\Container\Container'): object => new $class(),
        ));

        self::$candidates->add(CandidateEntity::create(
            package: 'laminas/laminas-servicemanager',
            version: '^3.3 | ^4.0',
            builder: static fn (string $class = '\Laminas\ServiceManager\ServiceManager'): object => new $class(),
        ));

        self::$candidates->add(CandidateEntity::create(
            package: 'php-di/php-di',
            version: '^6.0 | ^7.0',
            builder: static fn (string $class = '\DI\Container'): object => new $class(),
        ));

        self::$candidates->add(CandidateEntity::create(
            package: 'yiisoft/di',
            version: '^1.0',
            builder: static fn (string $class = '\Yiisoft\Di\Container', string $config = '\Yiisoft\Di\ContainerConfig'): object => new $class($config::create()),
        ));

        self::$candidates->add(CandidateEntity::create(
            package: 'silverstripe/framework',
            version: '^4.0 | ^5.0 | ^6.0',
            builder: static fn (string $class = '\SilverStripe\Core\Injector\Injector'): object => new $class(),
        ));

        self::$candidates->add(CandidateEntity::create(
            package: 'aura/di',
            version: '^4.0 | ^5.0',
            builder: static fn (string $class = '\Aura\Di\ContainerBuilder'): mixed => (new $class())->newInstance(),
        ));

        self::$candidates->add(CandidateEntity::create(
            package: 'joomla/di',
            version: '^3.0 | ^4.0',
            builder: static fn (string $class = '\Joomla\DI\Container'): object => new $class(),
        ));

        self::$candidates->add(CandidateEntity::create(
            package: 'spiral/core',
            version: '^3.0',
            builder: static fn (string $class = '\Spiral\Core\Container'): object => new $class(),
        ));

        self::$candidates->add(CandidateEntity::create(
            package: 'internal/container',
            version: '^1.0',
            builder: static fn (string $class = '\Internal\Container\ObjectContainer'): object => new $class(),
        ));

        self::$candidates->add(CandidateEntity::create(
            package: 'topthink/think-container',
            version: '^2.0 | ^3.0',
            builder: static fn (string $class = '\think\Container'): object => new $class(),
        ));

        return self::$candidates;
    }

    /**
     * @psalm-suppress MoreSpecificReturnType,LessSpecificReturnStatement
     */
    #[Override]
    public static function discover(): ?ContainerInterface
    {
        if (self::$using instanceof ContainerInterface) {
            return self::$using;
        }

        return Discover::container();
    }

    #[Override]
    public static function discoveries(): array
    {
        return Discover::containers();
    }

    #[Override]
    public static function prefer(string $package): void
    {
        parent::prefer($package);
        self::refreshExtendedCandidates();
    }

    #[Override]
    public static function set(CandidatesCollection $candidates): void
    {
        self::$candidates ??= CandidatesCollection::create();
        parent::set($candidates);
        self::refreshExtendedCandidates();
    }

    /**
     * @psalm-suppress MoreSpecificReturnType,LessSpecificReturnStatement
     */
    #[Override]
    public static function singleton(): ?ContainerInterface
    {
        if (self::$using instanceof ContainerInterface) {
            return self::$using;
        }

        return Discover::container(singleton: true);
    }

    #[Override]
    public static function use(?ContainerInterface $instance): void
    {
        self::$using = $instance;
    }

    #[Override]
    public static function using(): ?ContainerInterface
    {
        return self::$using;
    }

    private static function refreshExtendedCandidates(): void
    {
        $extendedCandidates = self::$extendedCandidates;

        if (! $extendedCandidates instanceof CandidatesCollection) {
            return;
        }

        $extendedCandidates->set(self::candidates());

        $extendedCandidates->add(CandidateEntity::create(
            package: 'contributte/psr11-container-interface',
            version: '^0.4 | ^0.5 | ^0.6 | ^0.7',
            builder: static fn (): null => null,
        ));

        $extendedCandidates->add(CandidateEntity::create(
            package: 'firehed/container',
            version: '^1.0',
            builder: static fn (): null => null,
        ));

        $extendedCandidates->add(CandidateEntity::create(
            package: 'tempest/framework',
            version: '^3.4',
            builder: static fn (): null => null,
        ));

        $extendedCandidates->add(CandidateEntity::create(
            package: 'tempest/container',
            version: '^3.4',
            builder: static fn (): null => null,
        ));

        $extendedCandidates->add(CandidateEntity::create(
            package: 'pimple/pimple',
            version: '^3.2',
            builder: static fn (): null => null,
        ));

        $extendedCandidates->add(CandidateEntity::create(
            package: 'sanmai/di-container',
            version: '^0.1 | ^0.2',
            builder: static fn (): null => null,
        ));

        $extendedCandidates->add(CandidateEntity::create(
            package: 'laminas/laminas-di',
            version: '^3.10',
            builder: static fn (): null => null,
        ));

        $extendedCandidates->add(CandidateEntity::create(
            package: 'hyperf/di',
            version: '^3.0',
            builder: static fn (): null => null,
        ));
    }
}
