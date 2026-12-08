<?php

namespace App\Controller;

use App\Entity\User;
use App\Repository\UserRepository;
use App\Repository\PurchaseRepository;
use App\Repository\LessonValidationRepository;
use App\Repository\CertificationRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_ADMIN')]
final class AdminUserController extends AbstractController
{
    // Display registered users and selected user details.
    #[Route(
        '/admin/utilisateurs',
        name: 'app_admin_users',
        methods: ['GET']
    )]
    public function index(
        Request $request,
        UserRepository $userRepository,
        PurchaseRepository $purchaseRepository,
        LessonValidationRepository $lessonValidationRepository,
        CertificationRepository $certificationRepository
    ): Response {
        // Retrieve search and filter parameters.
        $search = trim($request->query->getString('search'));
        $role = $request->query->getString('role');
        $status = $request->query->getString('status');
        $activity = $request->query->getString('activity');

        // Validate the selected filters.
        if (!in_array($role, ['', 'client', 'admin'], true)) {
            $role = '';
        }

        if (!in_array(
            $status,
            ['', 'verified', 'unverified'],
            true
        )) {
            $status = '';
        }

        if (!in_array(
            $activity,
            ['', 'active', 'inactive', 'pending'],
            true
        )) {
            $activity = '';
        }

        // Retrieve users matching the selected criteria.
        $users = $userRepository->searchUsers(
            $search,
            $role,
            $status,
            $activity
        );

        // Initialize selected user details.
        $selectedUser = null;
        $purchasedCursus = [];
        $purchasedLessons = [];
        $validatedLessons = 0;
        $certifications = [];

        // Retrieve the selected user identifier.
        $userId = $request->query->getInt('user');

        if ($request->query->has('user')) {
            $selectedUser = $userRepository->find($userId);

            if ($selectedUser === null) {
                throw $this->createNotFoundException(
                    'Cet utilisateur est introuvable.'
                );
            }

            // Retrieve completed purchases.
            $purchases = $purchaseRepository->findBy([
                'user' => $selectedUser,
                'status' => 'paid'
            ], [
                'purchasedAt' => 'DESC'
            ]);

            // Separate purchased cursus and individual lessons.
            foreach ($purchases as $purchase) {
                if ($purchase->getCursus() !== null) {
                    $cursus = $purchase->getCursus();

                    $purchasedCursus[$cursus->getId()] = $cursus;
                }

                if ($purchase->getLesson() !== null) {
                    $lesson = $purchase->getLesson();

                    $purchasedLessons[$lesson->getId()] = $lesson;
                }
            }

            // Count validated lessons.
            $validatedLessons = $lessonValidationRepository->count([
                'user' => $selectedUser
            ]);

            // Retrieve obtained certifications.
            $certifications = $certificationRepository->findBy([
                'user' => $selectedUser
            ], [
                'obtainedAt' => 'DESC'
            ]);
        }

        // Pass users, filters and selected user details to Twig.
        return $this->render('admin/admin_users.html.twig', [
            'users' => $users,
            'search' => $search,
            'role' => $role,
            'status' => $status,
            'activity' => $activity,
            'selectedUser' => $selectedUser,
            'purchasedCursus' => $purchasedCursus,
            'purchasedLessons' => $purchasedLessons,
            'validatedLessons' => $validatedLessons,
            'certifications' => $certifications
        ]);
    }

    // Activate or deactivate a customer account.
    #[Route(
        '/admin/utilisateurs/{id}/statut',
        name: 'app_admin_user_status',
        requirements: ['id' => '\d+'],
        methods: ['POST']
    )]
    public function changeStatus(
        int $id,
        Request $request,
        UserRepository $userRepository,
        EntityManagerInterface $entityManager
    ): Response {
        // Retrieve the selected user.
        $user = $userRepository->find($id);

        if ($user === null) {
            throw $this->createNotFoundException(
                'Cet utilisateur est introuvable.'
            );
        }

        // Validate the CSRF token.
        if (!$this->isCsrfTokenValid(
            'user_status_' . $id,
            $request->request->getString('_token')
        )) {
            throw $this->createAccessDeniedException(
                'Jeton de sécurité invalide.'
            );
        }

        // Prevent administrative accounts from being deactivated.
        if (in_array('ROLE_ADMIN', $user->getRoles(), true)) {
            throw $this->createAccessDeniedException(
                'Le statut d’un administrateur ne peut pas être modifié.'
            );
        }

        // Validate the requested account status.
        $action = $request->request->getString('account_action');

        if (!in_array($action, ['activate', 'deactivate'], true)) {
            throw $this->createAccessDeniedException(
                'Action non autorisée.'
            );
        }

        $newStatus = $action === 'activate';

        // Update the account without deleting its data.
        if ($user->isActive() !== $newStatus) {
            $user->setIsActive($newStatus);

            // Update audit information.
            $administrator = $this->getUser();

            if ($administrator instanceof User) {
                $user->setUpdatedBy($administrator);
            }

            $user->setUpdatedAt(new \DateTimeImmutable());

            // Save the new account status.
            $entityManager->flush();

            // Display the result of the administrative action.
            $this->addFlash(
                'success',
                $newStatus
                    ? 'Le compte a été réactivé avec succès.'
                    : 'Le compte a été désactivé avec succès.'
            );
        }

        return $this->redirectToUserDetails($request, $id);
    }

    // Modify the selected user's role.
    #[Route(
        '/admin/utilisateurs/{id}/role',
        name: 'app_admin_user_role',
        requirements: ['id' => '\d+'],
        methods: ['POST']
    )]
    public function changeRole(
        int $id,
        Request $request,
        UserRepository $userRepository,
        EntityManagerInterface $entityManager
    ): Response {
        // Retrieve the selected user.
        $user = $userRepository->find($id);

        if ($user === null) {
            throw $this->createNotFoundException(
                'Cet utilisateur est introuvable.'
            );
        }

        // Validate the CSRF token.
        if (!$this->isCsrfTokenValid(
            'user_role_' . $id,
            $request->request->getString('_token')
        )) {
            throw $this->createAccessDeniedException(
                'Jeton de sécurité invalide.'
            );
        }

        $administrator = $this->getUser();

        // Prevent administrators from modifying their own role.
        if (
            $administrator instanceof User
            && $administrator->getId() === $user->getId()
        ) {
            throw $this->createAccessDeniedException(
                'Vous ne pouvez pas modifier votre propre rôle.'
            );
        }

        // Validate the requested role.
        $newRole = $request->request->getString('new_role');

        if (!in_array(
            $newRole,
            ['ROLE_USER', 'ROLE_ADMIN'],
            true
        )) {
            throw $this->createAccessDeniedException(
                'Rôle non autorisé.'
            );
        }

        // Only active and verified users can become administrators.
        if (
            $newRole === 'ROLE_ADMIN'
            && (!$user->isActive() || !$user->isVerified())
        ) {
            $this->addFlash(
                'error',
                'Seul un compte actif et vérifié peut devenir administrateur.'
            );

            return $this->redirectToUserDetails($request, $id);
        }

        // Retrieve the current role.
        $currentRole = in_array(
            'ROLE_ADMIN',
            $user->getRoles(),
            true
        ) ? 'ROLE_ADMIN' : 'ROLE_USER';

        // Update the role and audit information.
        if ($currentRole !== $newRole) {
            $user->setRoles([$newRole]);

            if ($administrator instanceof User) {
                $user->setUpdatedBy($administrator);
            }

            $user->setUpdatedAt(new \DateTimeImmutable());

            // Save the new role.
            $entityManager->flush();

            $this->addFlash(
                'success',
                'Le rôle de l’utilisateur a été modifié avec succès.'
            );
        }

        return $this->redirectToUserDetails($request, $id);
    }

    // Return to the selected user while preserving search filters.
    private function redirectToUserDetails(
        Request $request,
        int $id
    ): Response {
        return $this->redirectToRoute(
            'app_admin_users',
            [
                'search' => $request->request->getString('search'),
                'role' => $request->request->getString('role'),
                'status' => $request->request->getString('status'),
                'activity' => $request->request->getString('activity'),
                'user' => $id,
                '_fragment' => 'user-details'
            ],
            Response::HTTP_SEE_OTHER
        );
    }
}