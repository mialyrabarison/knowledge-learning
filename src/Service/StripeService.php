<?php

namespace App\Service;

use App\Entity\User;
use Stripe\Checkout\Session;
use Stripe\StripeClient;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

final class StripeService
{
    private StripeClient $stripe;

    public function __construct(
        private CartService $cartService,

        #[Autowire('%env(STRIPE_SECRET_KEY)%')]
        string $stripeSecretKey
    ) {
        // Initialize the Stripe API client.
        $this->stripe = new StripeClient($stripeSecretKey);
    }

    // Create a Stripe Checkout session for the customer's cart.
    public function createCheckoutSession(
        User $user,
        string $successUrl,
        string $cancelUrl
    ): Session
    {
        // Retrieve the current cart items from the database.
        $items = $this->cartService->getItems($user);

        // Prevent checkout with an empty cart.
        if (empty($items)) {
            throw new \DomainException(
                'Votre panier est vide.'
            );
        }

        $lineItems = [];

        // Prepare each cart item for Stripe Checkout.
        foreach ($items as $item) {

            $amount = $this->convertToCents(
                (string) $item['price']
            );

            $lineItems[] = [
                'price_data' => [
                    'currency' => 'eur',

                    'product_data' => [
                        'name' => $item['type'] . ' : ' . $item['title'],

                        'description' => 'Thème : ' . $item['theme'],

                        'metadata' => [
                            'formation_type' => $item['typeKey'],
                            'formation_id' => (string) $item['id'],
                        ],
                    ],

                    'unit_amount' => $amount,
                ],

                'quantity' => 1,
            ];
        }

        // Create a hosted Stripe Checkout session.
        return $this->stripe->checkout->sessions->create([

            'mode' => 'payment',

            'line_items' => $lineItems,

            'customer_email' => $user->getEmail(),

            'client_reference_id' => (string) $user->getId(),

            'metadata' => [
                'application' => 'knowledge-learning',
                'user_id' => (string) $user->getId(),
            ],

            'locale' => 'fr',

            'success_url' => $successUrl,

            'cancel_url' => $cancelUrl,
        ]);
    }

    // Retrieve a Stripe Checkout session from the API.
    public function retrieveCheckoutSession(
        string $sessionId
    ): Session
    {
        return $this->stripe->checkout->sessions->retrieve(
            $sessionId,
            []
        );
    }

    // Check whether a test checkout session has been paid.
    public function isPaymentSuccessful(Session $session): bool
    {
        return $session->livemode === false
            && $session->mode === 'payment'
            && $session->status === 'complete'
            && $session->payment_status === 'paid'
            && $session->currency === 'eur';
    }

    // Retrieve all items associated with a Stripe Checkout session.
    public function getCheckoutItems(string $sessionId): array
    {
        $items = [];

        $lineItems = $this->stripe->checkout->sessions->allLineItems(
            $sessionId,
            [
                'limit' => 100,
                'expand' => ['data.price.product'],
            ]
        );

        foreach ($lineItems->autoPagingIterator() as $lineItem) {

            $product = $lineItem->price->product;

            $items[] = [
                'type' => (string) $product->metadata->formation_type,
                'id' => (int) $product->metadata->formation_id,
                'amount' => $lineItem->amount_total,
                'currency' => $lineItem->currency,
                'quantity' => $lineItem->quantity,
            ];
        }

        return $items;
    }

    // Convert a decimal price into an integer amount in cents.
    private function convertToCents(string $price): int
    {
        if (!preg_match('/^\d+(\.\d{1,2})?$/D', $price)) {
            throw new \DomainException(
                'Le prix de la formation est invalide.'
            );
        }

        $parts = explode('.', $price);

        $euros = (int) $parts[0];

        $cents = (int) str_pad(
            $parts[1] ?? '',
            2,
            '0',
            STR_PAD_RIGHT
        );

        $amount = ($euros * 100) + $cents;

        if ($amount <= 0) {
            throw new \DomainException(
                'Le montant de la formation doit être positif.'
            );
        }

        return $amount;
    }
}