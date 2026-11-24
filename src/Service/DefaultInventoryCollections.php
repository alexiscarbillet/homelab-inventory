<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\Collection;
use App\Entity\User;
use App\Enum\VisibilityEnum;
use Doctrine\Persistence\ManagerRegistry;

class DefaultInventoryCollections
{
    private const array COLLECTIONS = [
        'Books' => 'E3F2FD',
        'Wii Games' => 'F3E5F5',
        'PSP Games' => 'FBE9E7',
        'Trading Cards' => 'E8EAF6',
    ];

    public function __construct(
        private readonly ManagerRegistry $managerRegistry
    ) {
    }

    public function createFor(User $user): void
    {
        $manager = $this->managerRegistry->getManager();

        foreach (self::COLLECTIONS as $title => $color) {
            $collection = (new Collection())
                ->setOwner($user)
                ->setTitle($title)
                ->setColor($color)
                ->setVisibility(VisibilityEnum::VISIBILITY_PRIVATE)
                ->setCreatedAt(new \DateTimeImmutable())
            ;

            $collection->getChildrenDisplayConfiguration()->setOwner($user);
            $collection->getItemsDisplayConfiguration()->setOwner($user);

            $manager->persist($collection);
        }
    }
}
