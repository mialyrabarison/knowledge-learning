<?php

namespace App\Service;

use App\Entity\Certification;
use App\Entity\Theme;
use App\Entity\User;
use App\Repository\CertificationRepository;
use App\Repository\CursusRepository;
use App\Repository\LessonRepository;
use App\Repository\LessonValidationRepository;
use Doctrine\ORM\EntityManagerInterface;

final class CertificationService
{
    public function __construct(
        private CertificationRepository $certificationRepository,
        private CursusRepository $cursusRepository,
        private LessonRepository $lessonRepository,
        private LessonValidationRepository $lessonValidationRepository,
        private EntityManagerInterface $entityManager
    ) {
    }

    // Check whether the customer has already obtained the certification.
    public function hasCertification(User $user, Theme $theme): bool
    {
        return $this->certificationRepository->count([
            'user' => $user,
            'theme' => $theme,
        ]) > 0;
    }

    // Check whether all lessons belonging to the theme are validated.
    public function isThemeValidated(User $user, Theme $theme): bool
    {
        $totalLessons = 0;

        // Retrieve all courses belonging to the theme.
        $cursusList = $this->cursusRepository->findBy([
            'theme' => $theme,
        ]);

        foreach ($cursusList as $cursus) {

            // Retrieve all lessons belonging to the course.
            $lessons = $this->lessonRepository->findBy([
                'cursus' => $cursus,
            ]);

            foreach ($lessons as $lesson) {

                $totalLessons++;

                // Check whether the customer has validated the lesson.
                $validated = $this->lessonValidationRepository->count([
                    'user' => $user,
                    'lesson' => $lesson,
                ]) > 0;

                if (!$validated) {
                    return false;
                }
            }
        }

        // Prevent certification of a theme without lessons.
        return $totalLessons > 0;
    }

    // Generate a certification when all conditions are fulfilled.
    public function generateCertification(
        User $user,
        Theme $theme
    ): bool
    {
        // Prevent duplicate certifications.
        if ($this->hasCertification($user, $theme)) {
            return false;
        }

        // Verify that all lessons of the theme are validated.
        if (!$this->isThemeValidated($user, $theme)) {
            return false;
        }

        // Create the certification entity.
        $certification = new Certification();

        $certification->setUser($user);
        $certification->setTheme($theme);
        $certification->setObtainedAt(new \DateTimeImmutable());

        // Set audit information.
        $certification->setCreatedBy($user);
        $certification->setUpdatedBy($user);

        // Schedule the certification for database insertion.
        $this->entityManager->persist($certification);

        return true;
    }
}