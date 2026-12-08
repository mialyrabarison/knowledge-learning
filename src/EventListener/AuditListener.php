<?php

namespace App\EventListener;

use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Attribute\AsDoctrineListener;
use Doctrine\ORM\Event\OnFlushEventArgs;
use Doctrine\ORM\Events;
use Symfony\Bundle\SecurityBundle\Security;

#[AsDoctrineListener(event: Events::onFlush)]
class AuditListener
{
    public function __construct(
        private Security $security
    ) {
    }

    // Automatically record the authenticated user before saving entities.
    public function onFlush(OnFlushEventArgs $event): void
    {
        $user = $this->security->getUser();

        // Skip operations without an authenticated user.
        if (!$user instanceof User) {
            return;
        }

        $entityManager = $event->getObjectManager();
        $unitOfWork = $entityManager->getUnitOfWork();

        // Process newly created entities.
        foreach ($unitOfWork->getScheduledEntityInsertions() as $entity) {

            if (
                method_exists($entity, 'setCreatedBy') &&
                method_exists($entity, 'setUpdatedBy')
            ) {
                $entity->setCreatedBy($user);
                $entity->setUpdatedBy($user);

                $metadata = $entityManager->getClassMetadata(
                    $entity::class
                );

                $unitOfWork->recomputeSingleEntityChangeSet(
                    $metadata,
                    $entity
                );
            }
        }

        // Process modified entities.
        foreach ($unitOfWork->getScheduledEntityUpdates() as $entity) {

            if (method_exists($entity, 'setUpdatedBy')) {

                $entity->setUpdatedBy($user);

                $metadata = $entityManager->getClassMetadata(
                    $entity::class
                );

                $unitOfWork->recomputeSingleEntityChangeSet(
                    $metadata,
                    $entity
                );
            }
        }
    }
}