<?php

namespace App\Service;

use App\Entity\User;
use App\Entity\Purchase;
use App\Repository\UserRepository;
use App\Repository\CursusRepository;
use App\Repository\LessonRepository;
use App\Repository\PurchaseRepository;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;

final class PurchaseService
{
    public function __construct(
        private StripeService $stripeService,
        private UserRepository $userRepository,
        private CursusRepository $cursusRepository,
        private LessonRepository $lessonRepository,
        private PurchaseRepository $purchaseRepository,
        private EntityManagerInterface $entityManager
    ) {
    }

    // Register all purchases associated with a confirmed payment.
    public function registerPurchases(
        string $sessionId,
        ?User $expectedUser = null
    ): int
    {
        // Retrieve the payment session directly from Stripe.
        $session = $this->stripeService->retrieveCheckoutSession(
            $sessionId
        );

        // Verify that the payment has been completed successfully.
        if (!$this->stripeService->isPaymentSuccessful($session)) {
            throw new \DomainException(
                'Le paiement n’a pas été confirmé.'
            );
        }

        // Verify that the payment belongs to this application.
        if (
            ($session->metadata->application ?? null)
                !== 'knowledge-learning'
        ) {
            throw new \DomainException(
                'La session de paiement est invalide.'
            );
        }

        // Retrieve and verify the customer identifier.
        $userId = (string) ($session->metadata->user_id ?? '');

        if (
            !ctype_digit($userId)
            || (int) $userId <= 0
            || (string) $session->client_reference_id !== $userId
        ) {
            throw new \DomainException(
                'L’identifiant du client est invalide.'
            );
        }

        $user = $this->userRepository->find((int) $userId);

        if (!$user instanceof User) {
            throw new \DomainException(
                'Le client est introuvable.'
            );
        }

        // Verify the authenticated customer when applicable.
        if (
            $expectedUser !== null
            && $expectedUser->getId() !== $user->getId()
        ) {
            throw new \DomainException(
                'Ce paiement ne vous appartient pas.'
            );
        }

        // Retrieve the items actually paid through Stripe.
        $items = $this->stripeService->getCheckoutItems(
            $sessionId
        );

        if (empty($items)) {
            throw new \DomainException(
                'Aucune formation associée au paiement.'
            );
        }

        $totalAmount = 0;
        $processedItems = [];

        // Validate the purchased items and payment amounts.
        foreach ($items as $item) {

            if (
                !in_array($item['type'], ['cursus', 'lesson'], true)
                || $item['id'] <= 0
                || $item['currency'] !== 'eur'
                || $item['quantity'] !== 1
                || !is_int($item['amount'])
                || $item['amount'] <= 0
            ) {
                throw new \DomainException(
                    'Les informations de paiement sont invalides.'
                );
            }

            $itemKey = $item['type'] . '_' . $item['id'];

            if (isset($processedItems[$itemKey])) {
                throw new \DomainException(
                    'Une formation apparaît plusieurs fois dans le paiement.'
                );
            }

            $processedItems[$itemKey] = true;

            $totalAmount += $item['amount'];
        }

        // Verify the total amount against the Stripe session.
        if ($totalAmount !== $session->amount_total) {
            throw new \DomainException(
                'Le montant total du paiement est invalide.'
            );
        }

        // Register all purchases within a single database transaction.
        return $this->entityManager->wrapInTransaction(
            function () use ($user, $items, $sessionId): int {

                // Lock the customer to prevent concurrent duplicate processing.
                $this->entityManager->lock(
                    $user,
                    LockMode::PESSIMISTIC_WRITE
                );

                $registeredCount = 0;

                $purchasedAt = new \DateTimeImmutable();

                foreach ($items as $item) {

                    $cursus = null;
                    $lesson = null;

                    // Retrieve the purchased course or lesson.
                    if ($item['type'] === 'cursus') {

                        $cursus = $this->cursusRepository->find(
                            $item['id']
                        );

                        if ($cursus === null) {
                            throw new \DomainException(
                                'Le cursus acheté est introuvable.'
                            );
                        }

                    } else {

                        $lesson = $this->lessonRepository->find(
                            $item['id']
                        );

                        if ($lesson === null) {
                            throw new \DomainException(
                                'La leçon achetée est introuvable.'
                            );
                        }
                    }

                    // Check whether this purchase has already been registered.
                    $existingPurchase = $this->purchaseRepository->findOneBy([
                        'stripeSessionId' => $sessionId,
                        'cursus' => $cursus,
                        'lesson' => $lesson,
                    ]);

                    if ($existingPurchase !== null) {

                        if (
                            $existingPurchase->getUser()->getId()
                                !== $user->getId()
                            || $existingPurchase->getStatus() !== 'paid'
                        ) {
                            throw new \DomainException(
                                'Un achat existant contient des données incohérentes.'
                            );
                        }

                        continue;
                    }

                    // Create the purchase entity.
                    $purchase = new Purchase();

                    $purchase->setUser($user);
                    $purchase->setCursus($cursus);
                    $purchase->setLesson($lesson);

                    $purchase->setAmount(
                        $this->convertToEuros($item['amount'])
                    );

                    $purchase->setStatus('paid');

                    $purchase->setStripeSessionId($sessionId);

                    $purchase->setPurchasedAt($purchasedAt);

                    // Set audit information for automated purchase registration.
                    $purchase->setCreatedBy($user);
                    $purchase->setUpdatedBy($user);

                    // Schedule the purchase for database insertion.
                    $this->entityManager->persist($purchase);

                    $registeredCount++;
                }

                return $registeredCount;
            }
        );
    }

    // Convert an integer amount in cents into a decimal price.
    private function convertToEuros(int $amount): string
    {
        return sprintf(
            '%d.%02d',
            intdiv($amount, 100),
            $amount % 100
        );
    }
}