<?php

namespace App\Controller;

use App\Entity\User;
use App\Repository\LessonRepository;
use App\Service\FormationAccessService;
use App\Service\LessonValidationService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_USER')]
final class LessonController extends AbstractController
{
    // Display a lesson accessible to the authenticated customer.
    #[Route(
        '/lecon/{id}',
        name: 'app_lesson',
        requirements: ['id' => '\d+'],
        methods: ['GET']
    )]
    public function index(
        int $id,
        LessonRepository $lessonRepository,
        FormationAccessService $formationAccessService,
        LessonValidationService $lessonValidationService
    ): Response
    {
        // Retrieve the authenticated customer.
        $user = $this->getUser();

        if (!$user instanceof User) {
            throw $this->createAccessDeniedException();
        }

        // Restrict lesson access to customer accounts.
        if ($this->isGranted('ROLE_ADMIN')) {
            throw $this->createAccessDeniedException();
        }

        // Retrieve the selected lesson from the database.
        $lesson = $lessonRepository->find($id);

        if ($lesson === null) {
            throw $this->createNotFoundException(
                'Cette leçon est introuvable.'
            );
        }

        // Verify the customer's access rights.
        if (!$formationAccessService->canAccessLesson($user, $lesson)) {
            throw $this->createAccessDeniedException(
                'Vous n’avez pas accès à cette leçon.'
            );
        }

        // Retrieve the lesson validation status.
        $validated = $lessonValidationService->isLessonValidated(
            $user,
            $lesson
        );

        // Send the lesson data to the existing template.
        return $this->render('lesson/lesson.html.twig', [
            'lesson' => $lesson,
            'validated' => $validated,
        ]);
    }

    // Register the validation of a purchased lesson.
    #[Route(
        '/lecon/{id}/valider',
        name: 'app_lesson_validate',
        requirements: ['id' => '\d+'],
        methods: ['POST']
    )]
    public function validate(
        int $id,
        Request $request,
        LessonRepository $lessonRepository,
        FormationAccessService $formationAccessService,
        LessonValidationService $lessonValidationService
    ): Response
    {
        // Retrieve the authenticated customer.
        $user = $this->getUser();

        if (!$user instanceof User) {
            throw $this->createAccessDeniedException();
        }

        // Restrict lesson validation to customer accounts.
        if ($this->isGranted('ROLE_ADMIN')) {
            throw $this->createAccessDeniedException();
        }

        // Verify the CSRF token.
        if (!$this->isCsrfTokenValid(
            'validate_lesson_' . $id,
            $request->request->getString('_token')
        )) {
            throw $this->createAccessDeniedException(
                'Jeton de sécurité invalide.'
            );
        }

        // Retrieve the selected lesson.
        $lesson = $lessonRepository->find($id);

        if ($lesson === null) {
            throw $this->createNotFoundException(
                'Cette leçon est introuvable.'
            );
        }

        // Prevent validation of a lesson without access rights.
        if (!$formationAccessService->canAccessLesson($user, $lesson)) {
            throw $this->createAccessDeniedException(
                'Vous n’avez pas accès à cette leçon.'
            );
        }

        try {
            // Register the lesson validation.
            $newValidation = $lessonValidationService->validateLesson(
                $user,
                $lesson
            );

            if ($newValidation) {

                $this->addFlash(
                    'success',
                    'Votre leçon a été validée avec succès !'
                );

            } else {

                $this->addFlash(
                    'success',
                    'Cette leçon est déjà validée.'
                );
            }

        } catch (\DomainException $exception) {

            throw $this->createAccessDeniedException(
                $exception->getMessage()
            );
        }

        // Redirect to the lesson after validation.
        return $this->redirectToRoute(
            'app_lesson',
            ['id' => $id],
            Response::HTTP_SEE_OTHER
        );
    }
}