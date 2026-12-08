<?php

namespace App\Controller;

use App\Entity\User;
use App\Service\StripeService;
use App\Service\PurchaseService;
use Stripe\Exception\ApiErrorException;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_USER')]
final class PaymentController extends AbstractController
{
    // Create a Stripe Checkout session.
    #[Route(
        '/paiement/checkout',
        name: 'app_payment_checkout',
        methods: ['POST']
    )]
    public function checkout(
        Request $request,
        StripeService $stripeService,
        LoggerInterface $logger
    ): Response
    {
        $user = $this->getCustomer();

        // Validate the checkout CSRF token.
        if (!$this->isCsrfTokenValid(
            'payment_checkout',
            $request->request->getString('_token')
        )) {
            throw $this->createAccessDeniedException(
                'Jeton de sécurité invalide.'
            );
        }

        // Generate the absolute success URL.
        $successUrl = $this->generateUrl(
            'app_payment_success',
            [],
            UrlGeneratorInterface::ABSOLUTE_URL
        ) . '?session_id={CHECKOUT_SESSION_ID}';

        // Generate the absolute cancellation URL.
        $cancelUrl = $this->generateUrl(
            'app_payment_cancel',
            [],
            UrlGeneratorInterface::ABSOLUTE_URL
        );

        try {
            // Create the checkout session using the current cart.
            $session = $stripeService->createCheckoutSession(
                $user,
                $successUrl,
                $cancelUrl
            );

            // Redirect the customer to Stripe Checkout.
            return $this->redirect(
                $session->url,
                Response::HTTP_SEE_OTHER
            );

        } catch (\DomainException $exception) {

            $this->addFlash(
                'error',
                $exception->getMessage()
            );

        } catch (ApiErrorException $exception) {

            // Log the Stripe error without displaying technical details.
            $logger->error('Stripe checkout creation failed.', [
                'stripe_code' => $exception->getStripeCode(),
            ]);

            $this->addFlash(
                'error',
                'Le service de paiement est temporairement indisponible.'
            );
        }

        return $this->redirectToRoute(
            'app_cart',
            [],
            Response::HTTP_SEE_OTHER
        );
    }

    // Verify the payment and register the purchased formations.
    #[Route(
        '/paiement/succes',
        name: 'app_payment_success',
        methods: ['GET']
    )]
    public function success(
        Request $request,
        PurchaseService $purchaseService,
        LoggerInterface $logger
    ): Response
    {
        $user = $this->getCustomer();

        // Retrieve the Stripe checkout session identifier.
        $sessionId = $request->query->getString('session_id');

        if ($sessionId === '') {

            $this->addFlash(
                'error',
                'La session de paiement est introuvable.'
            );

            return $this->redirectToRoute('app_cart');
        }

        try {
            // Verify the payment and register the purchases.
            $registeredCount = $purchaseService->registerPurchases(
                $sessionId,
                $user
            );

            // Log the successful purchase registration.
            $logger->info('Stripe payment processed successfully.', [
                'session_id' => $sessionId,
                'user_id' => $user->getId(),
                'registered_purchases' => $registeredCount,
            ]);

            // Display the payment confirmation.
            $this->addFlash(
                'success',
                'Votre paiement a été effectué avec succès ! Vos achats ont été enregistrés.'
            );

        } catch (\DomainException $exception) {

            // Handle invalid or unconfirmed payments.
            $this->addFlash(
                'error',
                $exception->getMessage()
            );

        } catch (ApiErrorException $exception) {

            // Log the Stripe verification error.
            $logger->error('Stripe payment verification failed.', [
                'stripe_code' => $exception->getStripeCode(),
            ]);

            $this->addFlash(
                'error',
                'Impossible de vérifier votre paiement pour le moment.'
            );

        } catch (\Exception $exception) {

            // Log unexpected purchase processing errors.
            $logger->error('Purchase registration failed.', [
                'session_id' => $sessionId,
                'exception' => $exception,
            ]);

            $this->addFlash(
                'error',
                'Impossible de confirmer l’enregistrement de vos achats. Ne procédez pas à un nouveau paiement.'
            );
        }

        return $this->redirectToRoute('app_cart');
    }

    // Handle checkout cancellation.
    #[Route(
        '/paiement/annulation',
        name: 'app_payment_cancel',
        methods: ['GET']
    )]
    public function cancel(): Response
    {
        $this->getCustomer();

        // Keep the cart unchanged after cancellation.
        $this->addFlash(
            'error',
            'Le paiement a été annulé. Votre panier a été conservé.'
        );

        return $this->redirectToRoute('app_cart');
    }

    // Retrieve and validate the authenticated customer.
    private function getCustomer(): User
    {
        $user = $this->getUser();

        if (!$user instanceof User) {
            throw $this->createAccessDeniedException(
                'Vous devez être connecté.'
            );
        }

        // Restrict payment features to customer accounts.
        if ($this->isGranted('ROLE_ADMIN')) {
            throw $this->createAccessDeniedException(
                'Cette fonctionnalité est réservée aux clients.'
            );
        }

        return $user;
    }
}