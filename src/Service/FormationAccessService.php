<?php

namespace App\Service;

use App\Entity\User;
use App\Entity\Cursus;
use App\Entity\Lesson;
use App\Repository\PurchaseRepository;

final class FormationAccessService
{
    public function __construct(
        private PurchaseRepository $purchaseRepository
    ) {
    }

    // Check whether the customer has purchased the complete course.
    public function canAccessCursus(
        User $user,
        Cursus $cursus
    ): bool
    {
        return $this->purchaseRepository->count([
            'user' => $user,
            'cursus' => $cursus,
            'status' => 'paid',
        ]) > 0;
    }

    // Check whether the customer has access to a specific lesson.
    public function canAccessLesson(
        User $user,
        Lesson $lesson
    ): bool
    {
        // Check whether the lesson was purchased individually.
        $hasPurchasedLesson = $this->purchaseRepository->count([
            'user' => $user,
            'lesson' => $lesson,
            'status' => 'paid',
        ]) > 0;

        if ($hasPurchasedLesson) {
            return true;
        }

        // Retrieve the course associated with the lesson.
        $cursus = $lesson->getCursus();

        if ($cursus === null) {
            return false;
        }

        // Grant access if the complete course was purchased.
        return $this->canAccessCursus(
            $user,
            $cursus
        );
    }
}