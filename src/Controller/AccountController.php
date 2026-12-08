<?php

namespace App\Controller;

use App\Entity\User;
use App\Form\AccountProfileType;
use App\Form\AccountPasswordType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_USER')]
final class AccountController extends AbstractController
{
    // Display the authenticated customer's account page.
    #[Route(
        '/mon-compte',
        name: 'app_account',
        methods: ['GET']
    )]
    public function index(): Response
    {
        // Retrieve the authenticated customer.
        $user = $this->getUser();

        if (!$user instanceof User) {
            throw $this->createAccessDeniedException();
        }

        // Restrict account page access to customer accounts.
        if ($this->isGranted('ROLE_ADMIN')) {
            throw $this->createAccessDeniedException();
        }

        // Send the authenticated customer's data to the template.
        return $this->render(
            'account/account.html.twig',
            [
                'account' => $user,
            ]
        );
    }

    // Allow the authenticated customer to edit their personal information.
    #[Route(
        '/mon-compte/modifier',
        name: 'app_account_edit',
        methods: ['GET', 'POST']
    )]
    public function editProfile(
        Request $request,
        EntityManagerInterface $entityManager
    ): Response
    {
        // Retrieve the authenticated customer.
        $user = $this->getUser();

        if (!$user instanceof User) {
            throw $this->createAccessDeniedException();
        }

        // Restrict profile editing to customer accounts.
        if ($this->isGranted('ROLE_ADMIN')) {
            throw $this->createAccessDeniedException();
        }

        // Initialize the form with the customer's current full name.
        $form = $this->createForm(
            AccountProfileType::class,
            [
                'fullName' => $user->getFullName(),
            ]
        );

        // Process the submitted form.
        $form->handleRequest($request);

        // Verify form submission, validation and CSRF protection.
        if ($form->isSubmitted() && $form->isValid()) {

            // Retrieve the validated form data.
            $data = $form->getData();

            // Update only the authorized personal information.
            $user->setFullName($data['fullName']);

            // Update audit information.
            $user->setUpdatedAt(new \DateTimeImmutable());
            $user->setUpdatedBy($user);

            // Save the updated information in the database.
            $entityManager->flush();

            // Display a success message.
            $this->addFlash(
                'success',
                'Vos informations personnelles ont été modifiées avec succès.'
            );

            // Redirect to the account page after submission.
            return $this->redirectToRoute(
                'app_account',
                [],
                Response::HTTP_SEE_OTHER
            );
        }

        // Display the profile editing form.
        return $this->render(
            'account/edit_profile.html.twig',
            [
                'form' => $form,
                'account' => $user,
            ]
        );
    }

    // Allow the authenticated customer to change their password.
    #[Route(
        '/mon-compte/mot-de-passe',
        name: 'app_account_password',
        methods: ['GET', 'POST']
    )]
    public function changePassword(
        Request $request,
        EntityManagerInterface $entityManager,
        UserPasswordHasherInterface $passwordHasher
    ): Response
    {
        // Retrieve the authenticated customer.
        $user = $this->getUser();

        if (!$user instanceof User) {
            throw $this->createAccessDeniedException();
        }

        // Restrict password changes to customer accounts.
        if ($this->isGranted('ROLE_ADMIN')) {
            throw $this->createAccessDeniedException();
        }

        // Create the secure password change form.
        $form = $this->createForm(AccountPasswordType::class);

        // Process the submitted form.
        $form->handleRequest($request);

        // Verify the current password, new password and CSRF token.
        if ($form->isSubmitted() && $form->isValid()) {

            // Retrieve the validated form data.
            $data = $form->getData();

            // Hash the new password before storing it.
            $hashedPassword = $passwordHasher->hashPassword(
                $user,
                $data['newPassword']
            );

            // Update the customer's password.
            $user->setPassword($hashedPassword);

            // Update audit information.
            $user->setUpdatedAt(new \DateTimeImmutable());
            $user->setUpdatedBy($user);

            // Save the new hashed password in the database.
            $entityManager->flush();

            // Regenerate the session identifier for security.
            $request->getSession()->migrate(true);

            // Display a success message.
            $this->addFlash(
                'success',
                'Votre mot de passe a été modifié avec succès.'
            );

            // Redirect to the account page after submission.
            return $this->redirectToRoute(
                'app_account',
                [],
                Response::HTTP_SEE_OTHER
            );
        }

        // Display the password change form.
        return $this->render(
            'account/change_password.html.twig',
            [
                'form' => $form,
            ]
        );
    }
}