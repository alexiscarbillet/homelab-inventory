<?php

declare(strict_types=1);

namespace App\Tests\Factory;

use App\Entity\User;
use App\Enum\CurrencyEnum;
use App\Enum\DateFormatEnum;
use App\Enum\RoleEnum;
use App\Enum\ThemeEnum;
use App\Enum\VisibilityEnum;
use Zenstruck\Foundry\Persistence\PersistentProxyObjectFactory;

/**
 * @extends \Zenstruck\Foundry\Persistence\PersistentObjectFactory<\App\Entity\User>
 */
final class UserFactory extends \Zenstruck\Foundry\Persistence\PersistentObjectFactory
{
    #[\Override]
    protected function defaults(): array|callable
    {
        return [
            // Valid for User's username rule (2-32 letters, digits, _): faker's word() can be
            // a one-letter word ("a"), which made every form that validates the user fail at random.
            'username' => self::faker()->unique()->regexify('[a-z][a-z0-9_]{5,15}'),
            'email' => self::faker()->unique()->email(),
            'plainPassword' => 'Password1!',
            'enabled' => true,
            'roles' => [RoleEnum::ROLE_USER],
            // One the settings form offers: CurrencyEnum leaves out historic currencies, such as
            // SLL ("Sierra Leonean Leone (1964—2022)"), which faker's currencyCode() still returns.
            'currency' => self::faker()->randomElement(array_keys(CurrencyEnum::getCurrencyLabels())),
            'locale' => 'en',
            'timezone' => self::faker()->timezone(),
            'dateFormat' => DateFormatEnum::FORMAT_HYPHEN_YMD,
            'diskSpaceAllowed' => 536870912,
            'visibility' => VisibilityEnum::VISIBILITY_PUBLIC,
            'theme' => ThemeEnum::THEME_BROWSER,
            'wishlistsFeatureEnabled' => true,
            'tagsFeatureEnabled' => true,
            'signsFeatureEnabled' => true,
            'albumsFeatureEnabled' => true,
            'loansFeatureEnabled' => true,
            'templatesFeatureEnabled' => true,
            'historyFeatureEnabled' => true,
            'statisticsFeatureEnabled' => true,
            'searchInDataByDefaultEnabled' => false,
            'createdAt' => \DateTimeImmutable::createFromMutable(self::faker()->dateTime()),
        ];
    }

    #[\Override]
    protected function initialize(): static
    {
        return $this;
    }

    #[\Override]
    public static function class(): string
    {
        return User::class;
    }
}
