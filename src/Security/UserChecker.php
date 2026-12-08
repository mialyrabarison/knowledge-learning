<?php

namespace App\Security;

use App\Entity\User;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Exception\CustomUserMessageAccountStatusException;
use Symfony\Component\Security\Core\User\UserCheckerInterface;
use Symfony\Component\Security\Core\User\UserInterface;

final class UserChecker implements UserCheckerInterface
{
    // Perform checks before authentication.
    public function checkPreAuth(UserInterface $user): void
    {
        // Account checks are performed after credential validation.
    }

    // Check account status after credential validation.
    public function checkPostAuth(
        UserInterface $user,
        ?TokenInterface $token = null
    ): void {
        if (!$user instanceof User) {
            return;
        }

        // Prevent deactivated users from logging in.
        if (!$user->isActive()) {
            throw new CustomUserMessageAccountStatusException(
                'Votre compte est désactivé. Veuillez contacter l’administration.'
            );
        }

        // Prevent unverified users from logging in.
        if (!$user->isVerified()) {
            throw new CustomUserMessageAccountStatusException(
                'Veuillez confirmer votre adresse e-mail avant de vous connecter.'
            );
        }
    }
}