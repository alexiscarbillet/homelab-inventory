<?php

declare(strict_types=1);

namespace App\EventListener;

use App\Entity\Item;
use App\Service\ReceiptStorage;
use Doctrine\Bundle\DoctrineBundle\Attribute\AsDoctrineListener;
use Doctrine\ORM\Event\PostFlushEventArgs;
use Doctrine\ORM\Event\PostRemoveEventArgs;
use Doctrine\ORM\Events;

#[AsDoctrineListener(event: Events::postRemove)]
#[AsDoctrineListener(event: Events::postFlush)]
final class ItemReceiptRemovalListener
{
    private array $receiptsToDelete = [];

    public function __construct(
        private readonly ReceiptStorage $receiptStorage
    ) {
    }

    public function postRemove(PostRemoveEventArgs $args): void
    {
        $item = $args->getObject();
        if (!$item instanceof Item || $item->getReceiptFilename() === null) {
            return;
        }

        $ownerId = $item->getOwner()?->getId();
        if ($ownerId === null) {
            throw new \LogicException('A receipt-bearing item must have an owner.');
        }

        $this->receiptsToDelete[] = [$ownerId, $item->getReceiptFilename()];
    }

    public function postFlush(PostFlushEventArgs $args): void
    {
        foreach ($this->receiptsToDelete as [$ownerId, $filename]) {
            $this->receiptStorage->delete($ownerId, $filename);
        }

        $this->receiptsToDelete = [];
    }
}
