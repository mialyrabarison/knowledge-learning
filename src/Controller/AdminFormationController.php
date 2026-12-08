<?php

namespace App\Controller;

use App\Entity\Theme;
use App\Entity\Cursus;
use App\Entity\Lesson;
use App\Form\ThemeType;
use App\Form\CursusType;
use App\Form\LessonType;
use App\Repository\ThemeRepository;
use App\Repository\CursusRepository;
use App\Repository\LessonRepository;
use App\Repository\PurchaseRepository;
use App\Repository\LessonValidationRepository;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\DBAL\Exception\ForeignKeyConstraintViolationException;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormError;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class AdminFormationController extends AbstractController
{
    // Display the administration page for managing training content.
    #[Route('/admin/formations', name: 'app_admin_formations')]
    public function index(
        ThemeRepository $themeRepository,
        CursusRepository $cursusRepository,
        LessonRepository $lessonRepository
    ): Response
    {
        // Retrieve all themes from the database.
        $themes = $themeRepository->findBy([], ['id' => 'ASC']);

        // Retrieve all cursus from the database.
        $cursusList = $cursusRepository->findBy([], ['id' => 'ASC']);

        // Retrieve all lessons from the database.
        $lessons = $lessonRepository->findBy([], [
            'cursus' => 'ASC',
            'position' => 'ASC',
        ]);

        // Send the catalogue data to the administration template.
        return $this->render('admin/admin_formations.html.twig', [
            'themes' => $themes,
            'cursusList' => $cursusList,
            'lessons' => $lessons,
        ]);
    }

    // =========================================
    // THEME MANAGEMENT
    // =========================================

    // Create a new theme.
    #[Route('/admin/themes/ajouter', name: 'app_admin_theme_new', methods: ['GET', 'POST'])]
    public function newTheme(
        Request $request,
        ThemeRepository $themeRepository,
        EntityManagerInterface $entityManager
    ): Response
    {
        $theme = new Theme();

        $form = $this->createForm(ThemeType::class, $theme);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {

            // Check whether the theme name already exists.
            $existingTheme = $themeRepository->findOneBy([
                'name' => $theme->getName(),
            ]);

            if ($existingTheme !== null) {
                $form->get('name')->addError(
                    new FormError('Ce thème existe déjà.')
                );
            } else {
                try {
                    // Save the new theme in the database.
                    $entityManager->persist($theme);
                    $entityManager->flush();

                    $this->addFlash(
                        'success',
                        'Le thème a été ajouté avec succès.'
                    );

                    return $this->redirectToRoute(
                        'app_admin_formations',
                        [],
                        Response::HTTP_SEE_OTHER
                    );

                } catch (UniqueConstraintViolationException) {
                    $form->get('name')->addError(
                        new FormError('Ce thème existe déjà.')
                    );
                }
            }
        }

        // Render the form with HTTP 422 when validation fails.
        return $this->render('admin/theme_form.html.twig', [
            'form' => $form,
            'pageTitle' => 'Ajouter un thème',
        ]);
    }

    // Edit an existing theme.
    #[Route('/admin/themes/{id}/modifier', name: 'app_admin_theme_edit', methods: ['GET', 'POST'])]
    public function editTheme(
        Theme $theme,
        Request $request,
        ThemeRepository $themeRepository,
        EntityManagerInterface $entityManager
    ): Response
    {
        $form = $this->createForm(ThemeType::class, $theme);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {

            // Prevent duplicate names belonging to another theme.
            $existingTheme = $themeRepository->findOneBy([
                'name' => $theme->getName(),
            ]);

            if (
                $existingTheme !== null
                && $existingTheme->getId() !== $theme->getId()
            ) {
                $form->get('name')->addError(
                    new FormError('Ce thème existe déjà.')
                );
            } else {
                try {
                    // Save the updated theme.
                    $entityManager->flush();

                    $this->addFlash(
                        'success',
                        'Le thème a été modifié avec succès.'
                    );

                    return $this->redirectToRoute(
                        'app_admin_formations',
                        [],
                        Response::HTTP_SEE_OTHER
                    );

                } catch (UniqueConstraintViolationException) {
                    $form->get('name')->addError(
                        new FormError('Ce thème existe déjà.')
                    );
                }
            }
        }

        // Render the form with HTTP 422 when validation fails.
        return $this->render('admin/theme_form.html.twig', [
            'form' => $form,
            'pageTitle' => 'Modifier un thème',
        ]);
    }

    // Delete a theme that has no associated cursus.
    #[Route('/admin/themes/{id}/supprimer', name: 'app_admin_theme_delete', methods: ['POST'])]
    public function deleteTheme(
        Theme $theme,
        Request $request,
        CursusRepository $cursusRepository,
        EntityManagerInterface $entityManager
    ): Response
    {
        // Validate the CSRF token before deleting the theme.
        if (!$this->isCsrfTokenValid(
            'delete_theme_' . $theme->getId(),
            $request->request->getString('_token')
        )) {
            throw $this->createAccessDeniedException(
                'La demande de suppression est invalide.'
            );
        }

        // Check whether the theme contains any cursus.
        $cursusCount = $cursusRepository->count([
            'theme' => $theme,
        ]);

        if ($cursusCount > 0) {
            $this->addFlash(
                'error',
                'Impossible de supprimer ce thème car il contient des cursus.'
            );

            return $this->redirectToRoute(
                'app_admin_formations',
                [],
                Response::HTTP_SEE_OTHER
            );
        }

        try {
            // Delete the theme from the database.
            $entityManager->remove($theme);
            $entityManager->flush();

            $this->addFlash(
                'success',
                'Le thème a été supprimé avec succès.'
            );

        } catch (ForeignKeyConstraintViolationException) {
            $this->addFlash(
                'error',
                'Impossible de supprimer ce thème car il est encore utilisé.'
            );
        }

        return $this->redirectToRoute(
            'app_admin_formations',
            [],
            Response::HTTP_SEE_OTHER
        );
    }

    // =========================================
    // CURSUS MANAGEMENT
    // =========================================

    // Create a new cursus.
    #[Route('/admin/cursus/ajouter', name: 'app_admin_cursus_new', methods: ['GET', 'POST'])]
    public function newCursus(
        Request $request,
        EntityManagerInterface $entityManager
    ): Response
    {
        $cursus = new Cursus();

        // Create and process the cursus form.
        $form = $this->createForm(CursusType::class, $cursus);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {

            // Save the new cursus in the database.
            $entityManager->persist($cursus);
            $entityManager->flush();

            $this->addFlash(
                'success',
                'Le cursus a été ajouté avec succès.'
            );

            return $this->redirectToRoute(
                'app_admin_formations',
                [],
                Response::HTTP_SEE_OTHER
            );
        }

        // Render the form with HTTP 422 when validation fails.
        return $this->render('admin/cursus_form.html.twig', [
            'form' => $form,
            'pageTitle' => 'Ajouter un cursus',
        ]);
    }

    // Edit an existing cursus.
    #[Route('/admin/cursus/{id}/modifier', name: 'app_admin_cursus_edit', methods: ['GET', 'POST'])]
    public function editCursus(
        Cursus $cursus,
        Request $request,
        EntityManagerInterface $entityManager
    ): Response
    {
        // Populate the form with the existing cursus data.
        $form = $this->createForm(CursusType::class, $cursus);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {

            // Save the updated cursus.
            $entityManager->flush();

            $this->addFlash(
                'success',
                'Le cursus a été modifié avec succès.'
            );

            return $this->redirectToRoute(
                'app_admin_formations',
                [],
                Response::HTTP_SEE_OTHER
            );
        }

        // Render the form with HTTP 422 when validation fails.
        return $this->render('admin/cursus_form.html.twig', [
            'form' => $form,
            'pageTitle' => 'Modifier un cursus',
        ]);
    }

    // Delete a cursus without associated lessons or purchases.
    #[Route('/admin/cursus/{id}/supprimer', name: 'app_admin_cursus_delete', methods: ['POST'])]
    public function deleteCursus(
        Cursus $cursus,
        Request $request,
        LessonRepository $lessonRepository,
        PurchaseRepository $purchaseRepository,
        EntityManagerInterface $entityManager
    ): Response
    {
        // Validate the CSRF token before deleting the cursus.
        if (!$this->isCsrfTokenValid(
            'delete_cursus_' . $cursus->getId(),
            $request->request->getString('_token')
        )) {
            throw $this->createAccessDeniedException(
                'La demande de suppression est invalide.'
            );
        }

        // Check whether the cursus contains any lessons.
        $lessonCount = $lessonRepository->count([
            'cursus' => $cursus,
        ]);

        if ($lessonCount > 0) {
            $this->addFlash(
                'error',
                'Impossible de supprimer ce cursus car il contient des leçons.'
            );

            return $this->redirectToRoute(
                'app_admin_formations',
                [],
                Response::HTTP_SEE_OTHER
            );
        }

        // Check whether the cursus is associated with purchases.
        $purchaseCount = $purchaseRepository->count([
            'cursus' => $cursus,
        ]);

        if ($purchaseCount > 0) {
            $this->addFlash(
                'error',
                'Impossible de supprimer ce cursus car il est associé à des achats.'
            );

            return $this->redirectToRoute(
                'app_admin_formations',
                [],
                Response::HTTP_SEE_OTHER
            );
        }

        try {
            // Delete the cursus from the database.
            $entityManager->remove($cursus);
            $entityManager->flush();

            $this->addFlash(
                'success',
                'Le cursus a été supprimé avec succès.'
            );

        } catch (ForeignKeyConstraintViolationException) {
            $this->addFlash(
                'error',
                'Impossible de supprimer ce cursus car il est encore utilisé.'
            );
        }

        return $this->redirectToRoute(
            'app_admin_formations',
            [],
            Response::HTTP_SEE_OTHER
        );
    }

    // =========================================
    // LESSON MANAGEMENT
    // =========================================

    // Create a new lesson.
    #[Route('/admin/lecons/ajouter', name: 'app_admin_lesson_new', methods: ['GET', 'POST'])]
    public function newLesson(
        Request $request,
        EntityManagerInterface $entityManager
    ): Response
    {
        $lesson = new Lesson();

        // Create and process the lesson form.
        $form = $this->createForm(LessonType::class, $lesson);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {

            // Save the new lesson in the database.
            $entityManager->persist($lesson);
            $entityManager->flush();

            $this->addFlash(
                'success',
                'La leçon a été ajoutée avec succès.'
            );

            return $this->redirectToRoute(
                'app_admin_formations',
                [],
                Response::HTTP_SEE_OTHER
            );
        }

        // Render the form with HTTP 422 when validation fails.
        return $this->render('admin/lesson_form.html.twig', [
            'form' => $form,
            'pageTitle' => 'Ajouter une leçon',
        ]);
    }

    // Edit an existing lesson.
    #[Route('/admin/lecons/{id}/modifier', name: 'app_admin_lesson_edit', methods: ['GET', 'POST'])]
    public function editLesson(
        Lesson $lesson,
        Request $request,
        EntityManagerInterface $entityManager
    ): Response
    {
        // Populate the form with the existing lesson data.
        $form = $this->createForm(LessonType::class, $lesson);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {

            // Save the updated lesson.
            $entityManager->flush();

            $this->addFlash(
                'success',
                'La leçon a été modifiée avec succès.'
            );

            return $this->redirectToRoute(
                'app_admin_formations',
                [],
                Response::HTTP_SEE_OTHER
            );
        }

        // Render the form with HTTP 422 when validation fails.
        return $this->render('admin/lesson_form.html.twig', [
            'form' => $form,
            'pageTitle' => 'Modifier une leçon',
        ]);
    }

    // Delete a lesson without associated purchases or validations.
    #[Route('/admin/lecons/{id}/supprimer', name: 'app_admin_lesson_delete', methods: ['POST'])]
    public function deleteLesson(
        Lesson $lesson,
        Request $request,
        PurchaseRepository $purchaseRepository,
        LessonValidationRepository $lessonValidationRepository,
        EntityManagerInterface $entityManager
    ): Response
    {
        // Validate the CSRF token before deleting the lesson.
        if (!$this->isCsrfTokenValid(
            'delete_lesson_' . $lesson->getId(),
            $request->request->getString('_token')
        )) {
            throw $this->createAccessDeniedException(
                'La demande de suppression est invalide.'
            );
        }

        // Check whether the lesson has been purchased individually.
        $lessonPurchaseCount = $purchaseRepository->count([
            'lesson' => $lesson,
        ]);

        if ($lessonPurchaseCount > 0) {
            $this->addFlash(
                'error',
                'Impossible de supprimer cette leçon car elle est associée à des achats.'
            );

            return $this->redirectToRoute(
                'app_admin_formations',
                [],
                Response::HTTP_SEE_OTHER
            );
        }

        // Check whether the parent cursus is associated with purchases.
        $cursusPurchaseCount = $purchaseRepository->count([
            'cursus' => $lesson->getCursus(),
        ]);

        if ($cursusPurchaseCount > 0) {
            $this->addFlash(
                'error',
                'Impossible de supprimer cette leçon car son cursus est associé à des achats.'
            );

            return $this->redirectToRoute(
                'app_admin_formations',
                [],
                Response::HTTP_SEE_OTHER
            );
        }

        // Check whether the lesson has been validated by any user.
        $validationCount = $lessonValidationRepository->count([
            'lesson' => $lesson,
        ]);

        if ($validationCount > 0) {
            $this->addFlash(
                'error',
                'Impossible de supprimer cette leçon car elle a déjà été validée par un utilisateur.'
            );

            return $this->redirectToRoute(
                'app_admin_formations',
                [],
                Response::HTTP_SEE_OTHER
            );
        }

        try {
            // Delete the lesson from the database.
            $entityManager->remove($lesson);
            $entityManager->flush();

            $this->addFlash(
                'success',
                'La leçon a été supprimée avec succès.'
            );

        } catch (ForeignKeyConstraintViolationException) {
            $this->addFlash(
                'error',
                'Impossible de supprimer cette leçon car elle est encore utilisée.'
            );
        }

        return $this->redirectToRoute(
            'app_admin_formations',
            [],
            Response::HTTP_SEE_OTHER
        );
    }
}