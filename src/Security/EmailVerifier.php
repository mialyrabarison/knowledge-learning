<?php

namespace App\Security;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Address;
use SymfonyCasts\Bundle\VerifyEmail\VerifyEmailHelperInterface;

final class EmailVerifier
{
    public function __construct(
        private VerifyEmailHelperInterface $verifyEmailHelper,
        private MailerInterface $mailer,
        private EntityManagerInterface $entityManager
    ) {
    }

    // Generate a secure confirmation link and send the email.
    public function sendEmailConfirmation(User $user): void
    {
        // Generate a signed link for the registered user.
        $signature = $this->verifyEmailHelper->generateSignature(
            'app_verify_email',
            (string) $user->getId(),
            (string) $user->getEmail(),
            ['id' => $user->getId()]
        );

        // Prepare the confirmation email.
        $email = (new TemplatedEmail())
            ->from(new Address(
                'contact@knowledge-learning.com',
                'Knowledge Learning'
            ))
            ->to((string) $user->getEmail())
            ->subject('Confirmez votre inscription - Knowledge Learning')
            ->htmlTemplate('emails/confirmation_email.html.twig')
            ->context([
                'fullName' => $user->getFullName(),
                'signedUrl' => $signature->getSignedUrl(),
                'expiresAtMessageKey' => $signature->getExpirationMessageKey(),
                'expiresAtMessageData' => $signature->getExpirationMessageData(),
            ]);

        // Send the email using Symfony Mailer.
        $this->mailer->send($email);
    }

    // Validate the confirmation link and activate the user account.
    public function handleEmailConfirmation(
        Request $request,
        User $user
    ): void {
        // Check the signature and expiration of the link.
        $this->verifyEmailHelper->validateEmailConfirmationFromRequest(
            $request,
            (string) $user->getId(),
            (string) $user->getEmail()
        );

        // Mark the user's email address as verified.
        $user->setIsVerified(true);

        // Save the updated verification status.
        $this->entityManager->flush();
    }
}
