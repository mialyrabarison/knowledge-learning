<?php

namespace App\Service;

use App\Entity\User;
use App\Repository\CursusRepository;
use App\Repository\LessonRepository;
use App\Repository\PurchaseRepository;
use Symfony\Component\HttpFoundation\RequestStack;

final class CartService
{
    public function __construct(
        private RequestStack $requestStack,
        private CursusRepository $cursusRepository,
        private LessonRepository $lessonRepository,
        private PurchaseRepository $purchaseRepository
    ) {
    }

    // Build a unique session key for each customer.
    private function getCartKey(User $user): string
    {
        return 'cart_' . $user->getId();
    }

    // Retrieve the customer's cart from the session.
    public function getCart(User $user): array
    {
        return $this->requestStack
            ->getSession()
            ->get($this->getCartKey($user), []);
    }

    // Save the customer's cart in the session.
    private function saveCart(User $user, array $cart): void
    {
        $this->requestStack
            ->getSession()
            ->set($this->getCartKey($user), $cart);
    }

    // Check whether the customer has already purchased a cursus.
    public function hasPurchasedCursus(
        User $user,
        int $cursusId
    ): bool
    {
        return $this->purchaseRepository->count([
            'user' => $user,
            'cursus' => $cursusId,
            'status' => 'paid',
        ]) > 0;
    }

    // Check whether the customer already has access to a lesson.
    public function hasPurchasedLesson(
        User $user,
        int $lessonId
    ): bool
    {
        $lesson = $this->lessonRepository->find($lessonId);

        if (!$lesson) {
            return false;
        }

        // Check individual lesson purchases.
        $hasLesson = $this->purchaseRepository->count([
            'user' => $user,
            'lesson' => $lessonId,
            'status' => 'paid',
        ]) > 0;

        // Check purchases of the complete cursus.
        $hasCursus = $this->hasPurchasedCursus(
            $user,
            $lesson->getCursus()->getId()
        );

        return $hasLesson || $hasCursus;
    }

    // Add a complete cursus to the cart.
    public function addCursus(User $user, int $id): void
    {
        $cursus = $this->cursusRepository->find($id);

        if (!$cursus) {
            throw new \DomainException(
                'Ce cursus est introuvable.'
            );
        }

        if ($this->hasPurchasedCursus($user, $id)) {
            throw new \DomainException(
                'Vous avez déjà acheté ce cursus.'
            );
        }

        $cart = $this->getCart($user);

        $key = 'cursus_' . $id;

        // Prevent duplicate cursus entries.
        if (isset($cart[$key])) {
            throw new \DomainException(
                'Ce cursus est déjà dans votre panier.'
            );
        }

        // Remove individual lessons included in the cursus.
        foreach ($cart as $itemKey => $item) {

            if ($item['type'] === 'lesson') {

                $lesson = $this->lessonRepository->find(
                    $item['id']
                );

                if (
                    $lesson &&
                    $lesson->getCursus()->getId() === $id
                ) {
                    unset($cart[$itemKey]);
                }
            }
        }

        // Add the complete cursus.
        $cart[$key] = [
            'type' => 'cursus',
            'id' => $id,
        ];

        $this->saveCart($user, $cart);
    }

    // Add an individual lesson to the cart.
    public function addLesson(User $user, int $id): void
    {
        $lesson = $this->lessonRepository->find($id);

        if (!$lesson) {
            throw new \DomainException(
                'Cette leçon est introuvable.'
            );
        }

        if ($this->hasPurchasedLesson($user, $id)) {
            throw new \DomainException(
                'Vous avez déjà accès à cette leçon.'
            );
        }

        $cart = $this->getCart($user);

        $key = 'lesson_' . $id;

        // Prevent duplicate lesson entries.
        if (isset($cart[$key])) {
            throw new \DomainException(
                'Cette leçon est déjà dans votre panier.'
            );
        }

        // Prevent adding a lesson included in a selected cursus.
        $cursusKey = 'cursus_' . $lesson->getCursus()->getId();

        if (isset($cart[$cursusKey])) {
            throw new \DomainException(
                'Cette leçon est déjà comprise dans un cursus de votre panier.'
            );
        }

        // Add the individual lesson.
        $cart[$key] = [
            'type' => 'lesson',
            'id' => $id,
        ];

        $this->saveCart($user, $cart);
    }

    // Remove an item from the customer's cart.
    public function remove(
        User $user,
        string $type,
        int $id
    ): void
    {
        $cart = $this->getCart($user);

        unset($cart[$type . '_' . $id]);

        $this->saveCart($user, $cart);
    }

    // Retrieve complete cart information from the database.
    public function getItems(User $user): array
    {
        $cart = $this->getCart($user);

        $items = [];

        foreach ($cart as $key => $item) {

            if ($item['type'] === 'cursus') {

                $cursus = $this->cursusRepository->find(
                    $item['id']
                );

                // Remove unavailable or already purchased cursus.
                if (
                    !$cursus ||
                    $this->hasPurchasedCursus($user, $item['id'])
                ) {
                    unset($cart[$key]);

                    continue;
                }

                $items[] = [
                    'id' => $cursus->getId(),
                    'type' => 'Cursus',
                    'typeKey' => 'cursus',
                    'title' => $cursus->getTitle(),
                    'theme' => $cursus->getTheme()->getName(),
                    'price' => $cursus->getPrice(),
                ];

            } elseif ($item['type'] === 'lesson') {

                $lesson = $this->lessonRepository->find(
                    $item['id']
                );

                // Remove unavailable or already purchased lessons.
                if (
                    !$lesson ||
                    $this->hasPurchasedLesson($user, $item['id'])
                ) {
                    unset($cart[$key]);

                    continue;
                }

                $items[] = [
                    'id' => $lesson->getId(),
                    'type' => 'Leçon',
                    'typeKey' => 'lesson',
                    'title' => $lesson->getTitle(),
                    'theme' => $lesson->getCursus()
                        ->getTheme()->getName(),
                    'price' => $lesson->getPrice(),
                ];
            }
        }

        $this->saveCart($user, $cart);

        return $items;
    }

    // Calculate the total amount in cents.
    public function getTotalInCents(User $user): int
    {
        $total = 0;

        foreach ($this->getItems($user) as $item) {

            // Convert the decimal price into an integer amount.
            $parts = explode('.', (string) $item['price']);

            $euros = (int) $parts[0];

            $cents = (int) str_pad(
                $parts[1] ?? '',
                2,
                '0',
                STR_PAD_RIGHT
            );

            $total += ($euros * 100) + $cents;
        }

        return $total;
    }

    // Empty the cart after a successful purchase.
    public function clear(User $user): void
    {
        $this->requestStack
            ->getSession()
            ->remove($this->getCartKey($user));
    }
}