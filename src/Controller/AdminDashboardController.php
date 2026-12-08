<?php

namespace App\Controller;

use App\Repository\ThemeRepository;
use App\Repository\CursusRepository;
use App\Repository\LessonRepository;
use App\Repository\UserRepository;
use App\Repository\PurchaseRepository;
use App\Repository\CertificationRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_ADMIN')]
final class AdminDashboardController extends AbstractController
{
    // Display the administrator dashboard.
    #[Route(
        '/admin/tableau-de-bord',
        name: 'app_admin_dashboard',
        methods: ['GET']
    )]
    public function index(
        ThemeRepository $themeRepository,
        CursusRepository $cursusRepository,
        LessonRepository $lessonRepository,
        UserRepository $userRepository,
        PurchaseRepository $purchaseRepository,
        CertificationRepository $certificationRepository
    ): Response {
        // Retrieve completed purchase statistics.
        $purchaseStatistics = $purchaseRepository->getPaidStatistics();

        // Build dashboard indicators using real database values.
        $statistics = [
            [
                'label' => 'Thèmes',
                'value' => $themeRepository->count([]),
                'icon' => '▤'
            ],
            [
                'label' => 'Cursus',
                'value' => $cursusRepository->count([]),
                'icon' => '▣'
            ],
            [
                'label' => 'Leçons',
                'value' => $lessonRepository->count([]),
                'icon' => '▷'
            ],
            [
                'label' => 'Utilisateurs',
                'value' => $userRepository->count([]),
                'icon' => '♙'
            ],
            [
                'label' => 'Achats',
                'value' => $purchaseStatistics['paidCount'],
                'icon' => '▥'
            ],
            [
                'label' => 'Certifications',
                'value' => $certificationRepository->count([]),
                'icon' => '☆'
            ]
        ];

        // Retrieve the five latest completed purchases.
        $recentPurchases = $purchaseRepository
            ->findLatestPaidPurchases(5);

        // Pass dashboard statistics and recent purchases to Twig.
        return $this->render('admin/admin_dashboard.html.twig', [
            'statistics' => $statistics,
            'recentPurchases' => $recentPurchases
        ]);
    }
}