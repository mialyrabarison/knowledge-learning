<?php

namespace App\Controller;

use App\Entity\User;
use App\Repository\ThemeRepository;
use App\Repository\CursusRepository;
use App\Repository\LessonRepository;
use App\Service\FormationAccessService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

final class FormationController extends AbstractController
{
    // Display the dynamic training catalogue page.
    #[Route('/formations', name: 'app_formations')]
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

        // Retrieve all lessons ordered by their position.
        $lessons = $lessonRepository->findBy([], [
            'position' => 'ASC',
            'id' => 'ASC',
        ]);

        // Group lessons by their associated cursus.
        $lessonsByCursus = [];

        foreach ($lessons as $lesson) {
            $cursusId = $lesson->getCursus()->getId();

            $lessonsByCursus[$cursusId][] = $lesson;
        }

        // Group cursus by their associated theme.
        $cursusByTheme = [];

        foreach ($cursusList as $cursus) {
            $themeId = $cursus->getTheme()->getId();

            $cursusByTheme[$themeId][] = [
                'id' => $cursus->getId(),
                'title' => $cursus->getTitle(),
                'price' => $cursus->getPrice(),
                'lessons' => $lessonsByCursus[$cursus->getId()] ?? [],
            ];
        }

        // Build the complete training catalogue.
        $catalogue = [];

        foreach ($themes as $theme) {
            $catalogue[] = [
                'id' => $theme->getId(),
                'name' => $theme->getName(),
                'cursus' => $cursusByTheme[$theme->getId()] ?? [],
            ];
        }

        // Send the dynamic catalogue to the Twig template.
        return $this->render('formation/formations.html.twig', [
            'themes' => $catalogue,
        ]);
    }

    // Display the details of a selected cursus.
    #[IsGranted('ROLE_USER')]
    #[Route(
        '/formations/cursus/{id}',
        name: 'app_cursus_detail',
        requirements: ['id' => '\d+'],
        methods: ['GET']
    )]
    public function detail(
        int $id,
        CursusRepository $cursusRepository,
        LessonRepository $lessonRepository,
        FormationAccessService $formationAccessService
    ): Response
    {
        // Retrieve the authenticated user.
        $user = $this->getUser();

        if (!$user instanceof User) {
            throw $this->createAccessDeniedException();
        }

        // Retrieve the selected cursus.
        $cursus = $cursusRepository->find($id);

        if ($cursus === null) {
            throw $this->createNotFoundException(
                'Ce cursus est introuvable.'
            );
        }

        // Retrieve the lessons associated with the cursus.
        $lessons = $lessonRepository->findBy(
            ['cursus' => $cursus],
            [
                'position' => 'ASC',
                'id' => 'ASC',
            ]
        );

        // Check whether the user has purchased the complete cursus.
        $cursusPurchased = $formationAccessService->canAccessCursus(
            $user,
            $cursus
        );

        $lessonDetails = [];

        foreach ($lessons as $lesson) {

            // Check the user's access rights for each lesson.
            $lessonDetails[] = [
                'id' => $lesson->getId(),
                'title' => $lesson->getTitle(),
                'price' => $lesson->getPrice(),
                'position' => $lesson->getPosition(),
                'accessible' => $formationAccessService->canAccessLesson(
                    $user,
                    $lesson
                ),
            ];
        }

        // Send the cursus details to the Twig template.
        return $this->render('formation/cursus_detail.html.twig', [
            'cursus' => $cursus,
            'cursusPurchased' => $cursusPurchased,
            'lessons' => $lessonDetails,
        ]);
    }
}