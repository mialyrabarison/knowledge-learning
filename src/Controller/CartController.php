<?php

namespace App\Controller;

use App\Entity\User;
use App\Service\CartService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_USER')]
final class CartController extends AbstractController
{
    // Display the customer's dynamic cart.
    #[Route('/panier', name: 'app_cart', methods: ['GET'])]
    public function index(CartService $cartService): Response
    {
        $user = $this->getCustomer();

        return $this->render('cart/cart.html.twig', [
            'cartItems' => $cartService->getItems($user),
            'cartTotal' => $cartService->getTotalInCents($user) / 100,
        ]);
    }

    // Add a complete cursus to the customer's cart.
    #[Route(
        '/panier/ajouter/cursus/{id}',
        name: 'app_cart_add_cursus',
        requirements: ['id' => '\d+'],
        methods: ['POST']
    )]
    public function addCursus(
        int $id,
        Request $request,
        CartService $cartService
    ): Response
    {
        $user = $this->getCustomer();

        // Validate the CSRF token.
        if (!$this->isCsrfTokenValid(
            'add_cursus_' . $id,
            $request->request->getString('_token')
        )) {
            throw $this->createAccessDeniedException(
                'Jeton de sécurité invalide.'
            );
        }

        try {
            $cartService->addCursus($user, $id);

            $this->addFlash(
                'success',
                'Le cursus a été ajouté à votre panier.'
            );
        } catch (\DomainException $exception) {
            $this->addFlash('error', $exception->getMessage());
        }

        return $this->redirectToRoute(
            'app_formations',
            [],
            Response::HTTP_SEE_OTHER
        );
    }

    // Add an individual lesson to the customer's cart.
    #[Route(
        '/panier/ajouter/lecon/{id}',
        name: 'app_cart_add_lesson',
        requirements: ['id' => '\d+'],
        methods: ['POST']
    )]
    public function addLesson(
        int $id,
        Request $request,
        CartService $cartService
    ): Response
    {
        $user = $this->getCustomer();

        // Validate the CSRF token.
        if (!$this->isCsrfTokenValid(
            'add_lesson_' . $id,
            $request->request->getString('_token')
        )) {
            throw $this->createAccessDeniedException(
                'Jeton de sécurité invalide.'
            );
        }

        try {
            $cartService->addLesson($user, $id);

            $this->addFlash(
                'success',
                'La leçon a été ajoutée à votre panier.'
            );
        } catch (\DomainException $exception) {
            $this->addFlash('error', $exception->getMessage());
        }

        return $this->redirectToRoute(
            'app_formations',
            [],
            Response::HTTP_SEE_OTHER
        );
    }

    // Remove an item from the customer's cart.
    #[Route(
        '/panier/supprimer/{type}/{id}',
        name: 'app_cart_remove',
        requirements: [
            'type' => 'cursus|lesson',
            'id' => '\d+',
        ],
        methods: ['POST']
    )]
    public function remove(
        string $type,
        int $id,
        Request $request,
        CartService $cartService
    ): Response
    {
        $user = $this->getCustomer();

        // Validate the CSRF token.
        if (!$this->isCsrfTokenValid(
            'remove_' . $type . '_' . $id,
            $request->request->getString('_token')
        )) {
            throw $this->createAccessDeniedException(
                'Jeton de sécurité invalide.'
            );
        }

        $cartService->remove($user, $type, $id);

        $this->addFlash(
            'success',
            'La formation a été retirée de votre panier.'
        );

        return $this->redirectToRoute(
            'app_cart',
            [],
            Response::HTTP_SEE_OTHER
        );
    }

    // Retrieve the authenticated customer.
    private function getCustomer(): User
    {
        $user = $this->getUser();

        if (!$user instanceof User) {
            throw $this->createAccessDeniedException(
                'Vous devez être connecté.'
            );
        }

        // Prevent administrators from using customer shopping features.
        if ($this->isGranted('ROLE_ADMIN')) {
            throw $this->createAccessDeniedException(
                'Cette fonctionnalité est réservée aux clients.'
            );
        }

        return $user;
    }
}