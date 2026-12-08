<?php

namespace App\Controller;

use App\Repository\PurchaseRepository;
use App\Repository\UserRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_ADMIN')]
final class AdminPurchaseController extends AbstractController
{
    // Display purchases, statistics, filters and purchase details.
    #[Route(
        '/admin/achats',
        name: 'app_admin_purchases',
        methods: ['GET']
    )]
    public function index(
        Request $request,
        PurchaseRepository $purchaseRepository,
        UserRepository $userRepository
    ): Response {
        // Retrieve date filter parameters.
        $dateFromValue = $request->query->getString('date_from');
        $dateToValue = $request->query->getString('date_to');

        // Retrieve customer search parameters.
        $userFilter = $request->query->getInt('user_filter');
        $email = trim($request->query->getString('email'));

        // Initialize filter validation errors.
        $errors = [];

        // Convert date values into DateTimeImmutable objects.
        $dateFrom = $this->parseDate($dateFromValue);
        $dateTo = $this->parseDate($dateToValue);

        // Validate the start date.
        if ($dateFromValue !== '' && $dateFrom === null) {
            $errors[] = 'La date de début est invalide.';
        }

        // Validate the end date.
        if ($dateToValue !== '' && $dateTo === null) {
            $errors[] = 'La date de fin est invalide.';
        }

        // Ensure the end date is not before the start date.
        if (
            $dateFrom !== null
            && $dateTo !== null
            && $dateFrom > $dateTo
        ) {
            $errors[] = 'La date de fin doit être supérieure ou égale à la date de début.';
        }

        // Validate the selected customer.
        if (
            $userFilter !== 0
            && $userRepository->find($userFilter) === null
        ) {
            $errors[] = 'L’utilisateur sélectionné est introuvable.';
        }

        // Convert the default user filter to null.
        $userId = $userFilter === 0 ? null : $userFilter;

        // Initialize purchases and statistics.
        $purchases = [];
        $statistics = [
            'paidCount' => 0,
            'totalSales' => '0.00'
        ];

        // Retrieve purchases and statistics if filters are valid.
        if ($errors === []) {
            $purchases = $purchaseRepository->searchPurchases(
                $dateFrom,
                $dateTo,
                $userId,
                $email
            );

            $statistics = $purchaseRepository->getPaidStatistics(
                $dateFrom,
                $dateTo,
                $userId,
                $email
            );
        }

        // Retrieve customers who have made purchases.
        $purchasingUsers = $purchaseRepository->findPurchasingUsers();

        // Initialize the selected purchase.
        $selectedPurchase = null;

        // Retrieve the selected purchase details.
        if ($request->query->has('purchase')) {
            $purchaseId = $request->query->getInt('purchase');

            $selectedPurchase = $purchaseRepository->find($purchaseId);

            // Reject nonexistent purchases.
            if ($selectedPurchase === null) {
                throw $this->createNotFoundException(
                    'Cet achat est introuvable.'
                );
            }
        }

        // Pass purchase data and filter values to the template.
        return $this->render('admin/admin_purchases.html.twig', [
            'purchases' => $purchases,
            'paidCount' => $statistics['paidCount'],
            'totalSales' => $statistics['totalSales'],
            'purchasingUsers' => $purchasingUsers,
            'dateFrom' => $dateFromValue,
            'dateTo' => $dateToValue,
            'userFilter' => $userFilter,
            'email' => $email,
            'selectedPurchase' => $selectedPurchase,
            'errors' => $errors
        ]);
    }

    // Convert and validate a date received from a filter.
    private function parseDate(string $value): ?\DateTimeImmutable
    {
        // Allow empty dates for unrestricted searches.
        if ($value === '') {
            return null;
        }

        // Convert the submitted date using the expected format.
        $date = \DateTimeImmutable::createFromFormat(
            '!Y-m-d',
            $value
        );

        // Reject invalid or incorrectly formatted dates.
        if (
            $date === false
            || $date->format('Y-m-d') !== $value
        ) {
            return null;
        }

        return $date;
    }
}