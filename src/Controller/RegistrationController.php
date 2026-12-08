<?php

namespace App\Controller;

use App\Entity\User;
use App\Security\EmailVerifier;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
use SymfonyCasts\Bundle\VerifyEmail\Exception\VerifyEmailExceptionInterface;

final class RegistrationController extends AbstractController
{
    // Display the registration form and process new registrations.
    #[Route('/inscription', name: 'app_registration', methods: ['GET', 'POST'])]
    public function index(
        Request $request,
        EntityManagerInterface $entityManager,
        UserPasswordHasherInterface $passwordHasher,
        EmailVerifier $emailVerifier
    ): Response {
        // Display the registration page for GET requests.
        if (!$request->isMethod('POST')) {
            return $this->render('registration/register.html.twig');
        }

        // Validate the CSRF token before processing the form.
        if (!$this->isCsrfTokenValid(
            'registration',
            (string) $request->request->get('_token', '')
        )) {
            throw $this->createAccessDeniedException('Invalid CSRF token.');
        }

        // Retrieve submitted form values.
        $fullName = trim((string) $request->request->get('full_name', ''));
        $email = mb_strtolower(trim((string) $request->request->get('email', '')));
        $password = (string) $request->request->get('password', '');
        $confirmPassword = (string) $request->request->get('confirm_password', '');

        // Validate required fields and the email format.
        if (
            $fullName === ''
            || mb_strlen($fullName) > 255
            || !filter_var($email, FILTER_VALIDATE_EMAIL)
            || mb_strlen($email) > 180
            || $password === ''
        ) {
            $this->addFlash('error', 'Veuillez vérifier les informations saisies.');

            return $this->redirectToRoute('app_registration');
        }

        // Check that both passwords match.
        if ($password !== $confirmPassword) {
            $this->addFlash('error', 'Les mots de passe ne correspondent pas.');

            return $this->redirectToRoute('app_registration');
        }

        // Apply a minimum password length.
        if (mb_strlen($password) < 8) {
            $this->addFlash('error', 'Le mot de passe doit contenir au moins 8 caractères.');

            return $this->redirectToRoute('app_registration');
        }

        // Prevent duplicate email registrations.
        $existingUser = $entityManager
            ->getRepository(User::class)
            ->findOneBy(['email' => $email]);

        if ($existingUser !== null) {
            $this->addFlash('error', 'Cette adresse e-mail est déjà utilisée.');

            return $this->redirectToRoute('app_registration');
        }

        // Create the new user account as unverified.
        $user = new User();
        $user->setFullName($fullName);
        $user->setEmail($email);
        $user->setRoles(['ROLE_USER']);
        $user->setIsVerified(false);

        // Hash the password before storing it.
        $user->setPassword(
            $passwordHasher->hashPassword($user, $password)
        );

        // Save the user to obtain the database identifier.
        $entityManager->persist($user);
        $entityManager->flush();

        // Send the confirmation email using Mailtrap.
        $emailVerifier->sendEmailConfirmation($user);

        // Inform the user that email verification is required.
       
        
        // Inform the user that a confirmation email has been sent.
        $this->addFlash(
            'success',
            'Votre compte a été créé avec succès ! Un e-mail de confirmation vous a été envoyé. Veuillez consulter votre boîte de réception et cliquer sur le lien pour activer votre compte.'
        );



        return $this->redirectToRoute('app_login');
    }

    // Verify the signed email confirmation link.
    #[Route('/verification-email', name: 'app_verify_email', methods: ['GET'])]
    public function verifyUserEmail(
        Request $request,
        EntityManagerInterface $entityManager,
        EmailVerifier $emailVerifier
    ): Response {
        // Retrieve the user identifier from the confirmation link.
        $id = $request->query->get('id');

        if (!is_string($id) || !ctype_digit($id)) {
            throw $this->createNotFoundException('Invalid verification link.');
        }

        // Find the corresponding user.
        $user = $entityManager
            ->getRepository(User::class)
            ->find((int) $id);

        if ($user === null) {
            throw $this->createNotFoundException('User not found.');
        }

        // Validate the link and verify the user's email.
        try {
            $emailVerifier->handleEmailConfirmation($request, $user);
        } catch (VerifyEmailExceptionInterface $exception) {
            $this->addFlash(
                'error',
                'Le lien de confirmation est invalide ou expiré.'
            );

            return $this->redirectToRoute('app_login');
        }

        
        // Remove previous registration success messages.
        $request->getSession()->getFlashBag()->get('success');

        // Display the email verification success message.
        $this->addFlash(
            'success',
            'Votre adresse e-mail a été confirmée avec succès. Vous pouvez maintenant vous connecter.'
        );

        return $this->redirectToRoute('app_login');
    }

}
