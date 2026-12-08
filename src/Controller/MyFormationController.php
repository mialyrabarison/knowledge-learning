<?php

namespace App\Controller;

use App\Entity\User;
use App\Repository\PurchaseRepository;
use App\Repository\LessonRepository;
use App\Repository\LessonValidationRepository;
use App\Service\CertificationService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_USER')]
final class MyFormationController extends AbstractController
{
    // Display the customer's purchased courses and lessons.
    #[Route(
        '/mes-formations',
        name: 'app_my_formations',
        methods: ['GET']
    )]
    public function index(
        PurchaseRepository $purchaseRepository,
        LessonRepository $lessonRepository,
        LessonValidationRepository $lessonValidationRepository,
        CertificationService $certificationService
    ): Response
    {
        // Retrieve the authenticated customer.
        $user = $this->getUser();

        if (!$user instanceof User) {
            throw $this->createAccessDeniedException();
        }

        // Restrict access to customer accounts.
        if ($this->isGranted('ROLE_ADMIN')) {
            throw $this->createAccessDeniedException();
        }

        // Retrieve all paid purchases belonging to the customer.
        $purchases = $purchaseRepository->findBy(
            [
                'user' => $user,
                'status' => 'paid',
            ],
            ['id' => 'ASC']
        );

        $myFormations = [];

        foreach ($purchases as $purchase) {

            $cursus = $purchase->getCursus();
            $lesson = $purchase->getLesson();

            // Retrieve all lessons when a complete course was purchased.
            if ($cursus !== null) {

                $lessons = $lessonRepository->findBy(
                    ['cursus' => $cursus],
                    [
                        'position' => 'ASC',
                        'id' => 'ASC',
                    ]
                );

                $completeCursus = true;

            } elseif ($lesson !== null) {

                // Retrieve the individually purchased lesson.
                $cursus = $lesson->getCursus();
                $lessons = [$lesson];

                $completeCursus = false;

            } else {

                continue;
            }

            if ($cursus === null) {
                continue;
            }

            $cursusId = $cursus->getId();
            $theme = $cursus->getTheme();

            // Initialize the course information.
            if (!isset($myFormations[$cursusId])) {

                $myFormations[$cursusId] = [
                    'theme' => $theme->getName(),
                    'themeStatus' => $certificationService
                        ->isThemeValidated($user, $theme)
                            ? 'Validé'
                            : 'En cours',

                    'certificateObtained' => $certificationService
                        ->hasCertification($user, $theme),

                    'cursus' => $cursus->getTitle(),
                    'lessons' => [],
                    'completeCursus' => false,
                    'cursusStatus' => 'En cours',

                    // Count all lessons, including unpurchased lessons.
                    'totalLessons' => $lessonRepository->count([
                        'cursus' => $cursus,
                    ]),
                ];
            }

            // Keep track of complete course purchases.
            if ($completeCursus) {
                $myFormations[$cursusId]['completeCursus'] = true;
            }

            foreach ($lessons as $purchasedLesson) {

                // Retrieve the lesson validation status.
                $validated = $lessonValidationRepository->count([
                    'user' => $user,
                    'lesson' => $purchasedLesson,
                ]) > 0;

                // Prevent duplicate lessons in the displayed list.
                $myFormations[$cursusId]['lessons'][
                    $purchasedLesson->getId()
                ] = [
                    'id' => $purchasedLesson->getId(),
                    'title' => $purchasedLesson->getTitle(),
                    'position' => $purchasedLesson->getPosition(),
                    'validated' => $validated,
                ];
            }
        }

        // Calculate the validation status of each course.
        foreach ($myFormations as &$formation) {

            // Sort lessons according to their position.
            usort(
                $formation['lessons'],
                static fn(array $a, array $b): int =>
                    ($a['position'] <=> $b['position'])
                    ?: ($a['id'] <=> $b['id'])
            );

            $validatedLessons = 0;

            // Count the validated lessons.
            foreach ($formation['lessons'] as $lesson) {

                if ($lesson['validated']) {
                    $validatedLessons++;
                }
            }

            // Validate the course regardless of the purchase method.
            $allValidated =
                $formation['totalLessons'] > 0
                && $validatedLessons === $formation['totalLessons'];

            $formation['cursusStatus'] = $allValidated
                ? 'Validé'
                : 'En cours';
        }

        unset($formation);

        // Send the formations to the existing template.
        return $this->render(
            'my_formation/mes_formations.html.twig',
            [
                'myFormations' => array_values($myFormations),
            ]
        );
    }
}