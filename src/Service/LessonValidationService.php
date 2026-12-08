<?php

namespace App\Service;

use App\Entity\User;
use App\Entity\Lesson;
use App\Entity\LessonValidation;
use App\Repository\LessonValidationRepository;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;

final class LessonValidationService
{
    public function __construct(
        private FormationAccessService $formationAccessService,
        private LessonValidationRepository $lessonValidationRepository,
        private EntityManagerInterface $entityManager,
        private CertificationService $certificationService
    ) {
    }

    // Check whether the customer has already validated the lesson.
    public function isLessonValidated(
        User $user,
        Lesson $lesson
    ): bool
    {
        return $this->lessonValidationRepository->count([
            'user' => $user,
            'lesson' => $lesson,
        ]) > 0;
    }

    // Validate a lesson accessible to the customer.
    public function validateLesson(
        User $user,
        Lesson $lesson
    ): bool
    {
        // Register the validation within a database transaction.
        return $this->entityManager->wrapInTransaction(
            function () use ($user, $lesson): bool {

                // Lock the customer to prevent concurrent duplicate validations.
                $this->entityManager->lock(
                    $user,
                    LockMode::PESSIMISTIC_WRITE
                );

                // Verify the customer's access rights.
                if (!$this->formationAccessService->canAccessLesson(
                    $user,
                    $lesson
                )) {
                    throw new \DomainException(
                        'Vous n’avez pas accès à cette leçon.'
                    );
                }

                // Prevent duplicate lesson validation.
                if ($this->isLessonValidated($user, $lesson)) {
                    return false;
                }

                // Create the lesson validation entity.
                $validation = new LessonValidation();

                $validation->setUser($user);
                $validation->setLesson($lesson);
                $validation->setValidatedAt(new \DateTimeImmutable());

                // Set audit information.
                $validation->setCreatedBy($user);
                $validation->setUpdatedBy($user);

                // Schedule the validation for database insertion.
                $this->entityManager->persist($validation);

                // Write the validation before checking theme completion.
                $this->entityManager->flush();

                // Retrieve the theme associated with the validated lesson.
                $cursus = $lesson->getCursus();
                $theme = $cursus?->getTheme();

                // Automatically generate the certification if eligible.
                if ($theme !== null) {
                    $this->certificationService->generateCertification(
                        $user,
                        $theme
                    );
                }

                return true;
            }
        );
    }
}