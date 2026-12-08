<?php

namespace App\Controller;

use App\Service\PurchaseService;
use Psr\Log\LoggerInterface;
use Stripe\Checkout\Session;
use Stripe\Exception\SignatureVerificationException;
use Stripe\Exception\UnexpectedValueException;
use Stripe\Webhook;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class StripeWebhookController extends AbstractController
{
    #[Route(
        '/stripe/webhook',
        name: 'app_stripe_webhook',
        methods: ['POST']
    )]
    public function webhook(
        Request $request,
        LoggerInterface $logger,
        PurchaseService $purchaseService,

        #[Autowire('%env(STRIPE_WEBHOOK_SECRET)%')]
        string $webhookSecret
    ): Response
    {
        // Retrieve the raw request body.
        $payload = $request->getContent();

        // Retrieve the Stripe signature header.
        $signature = $request->headers->get(
            'Stripe-Signature',
            ''
        );

        try {
            // Verify the authenticity of the Stripe notification.
            $event = Webhook::constructEvent(
                $payload,
                $signature,
                $webhookSecret
            );

        } catch (UnexpectedValueException $exception) {

            $logger->warning('Invalid Stripe webhook payload.');

            return new Response(
                'Invalid payload',
                Response::HTTP_BAD_REQUEST
            );

        } catch (SignatureVerificationException $exception) {

            $logger->warning('Invalid Stripe webhook signature.');

            return new Response(
                'Invalid signature',
                Response::HTTP_BAD_REQUEST
            );
        }

        // Reject live payment events in the test environment.
        if ($event->livemode !== false) {
            return new Response(
                'Invalid payment environment',
                Response::HTTP_BAD_REQUEST
            );
        }

        // Handle supported Checkout payment events.
        if (in_array($event->type, [
            'checkout.session.completed',
            'checkout.session.async_payment_succeeded',
        ], true)) {

            $session = $event->data->object;

            if (
                $session instanceof Session
                && ($session->metadata->application ?? null)
                    === 'knowledge-learning'
                && $session->payment_status === 'paid'
            ) {

                try {
                    // Verify the payment and register the purchases.
                    $registeredCount = $purchaseService->registerPurchases(
                        $session->id
                    );

                    // Log the successful webhook processing.
                    $logger->info('Stripe webhook processed successfully.', [
                        'event_id' => $event->id,
                        'session_id' => $session->id,
                        'registered_purchases' => $registeredCount,
                    ]);

                    return new Response(
                        'Purchases processed successfully',
                        Response::HTTP_OK
                    );

                } catch (\Exception $exception) {

                    // Log the purchase processing error.
                    $logger->error('Stripe webhook processing failed.', [
                        'event_id' => $event->id,
                        'session_id' => $session->id,
                        'exception' => $exception,
                    ]);

                    // Allow Stripe to retry failed webhook processing.
                    return new Response(
                        'Purchase processing failed',
                        Response::HTTP_INTERNAL_SERVER_ERROR
                    );
                }
            }
        }

        // Acknowledge events that require no further processing.
        return new Response(
            'Webhook received',
            Response::HTTP_OK
        );
    }
}