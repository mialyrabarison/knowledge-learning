<?php

namespace App\Controller;

use App\Repository\ThemeRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class HomeController extends AbstractController
{
    // Display the home page according to the authentication status.
    #[Route('/', name: 'app_home')]
    public function index(
        ThemeRepository $themeRepository
    ): Response
    {
        // Redirect administrators to the administration dashboard.
        if ($this->isGranted('ROLE_ADMIN')) {
            return $this->redirectToRoute('app_admin_dashboard');
        }

        // Display the member home page for authenticated users.
        if ($this->getUser()) {
            return $this->render('home/member.html.twig');
        }

        // Retrieve all available themes from the database.
        $themes = $themeRepository->findBy([], ['id' => 'ASC']);

        // Display the visitor home page with dynamic themes.
        return $this->render('home/visitor.html.twig', [
            'themes' => $themes,
        ]);
    }

    // Allow administrators to view the public home page.
    #[Route('/voir-le-site', name: 'app_view_site')]
    public function viewSite(
        ThemeRepository $themeRepository
    ): Response
    {
        // Restrict access to administrators.
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        // Retrieve all available themes from the database.
        $themes = $themeRepository->findBy([], ['id' => 'ASC']);

        // Display the public home page with dynamic themes.
        return $this->render('home/visitor.html.twig', [
            'themes' => $themes,
        ]);
    }
}