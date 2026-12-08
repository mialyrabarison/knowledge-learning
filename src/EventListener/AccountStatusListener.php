<?php

namespace App\EventListener;

use App\Entity\User;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpKernel\Event\ControllerEvent;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

#[AsEventListener(event: 'kernel.controller')]
final class AccountStatusListener
{
    public function __construct(
        private Security $security,
        private TokenStorageInterface $tokenStorage,
        private UrlGeneratorInterface $urlGenerator
    ) {
    }

    // Prevent deactivated accounts from using existing sessions.
    public function __invoke(ControllerEvent $event): void
    {
        // Process only the main request.
        if (!$event->isMainRequest()) {
            return;
        }

        // Retrieve the currently authenticated user.
        $user = $this->security->getUser();

        // Allow anonymous visitors and active users.
        if (!$user instanceof User || $user->isActive()) {
            return;
        }

        // Clear authentication and invalidate the existing session.
        $this->tokenStorage->setToken(null);

        $request = $event->getRequest();

        if ($request->hasSession()) {
            $request->getSession()->invalidate();
        }

        // Reject non-safe requests before executing the controller.
        if (!$request->isMethodSafe()) {
            throw new HttpException(
                403,
                'Votre compte est désactivé.'
            );
        }

        // Redirect the deactivated user to the login page.
        $url = $this->urlGenerator->generate('app_login');

        $event->setController(
            static fn (): RedirectResponse =>
                new RedirectResponse($url)
        );
    }
}