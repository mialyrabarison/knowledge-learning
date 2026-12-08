<?php

namespace App\Controller;

use App\Entity\User;
use App\Repository\CertificationRepository;
use App\Service\CertificatePdfService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\HeaderUtils;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_USER')]
final class CertificateController extends AbstractController
{
    // Display the authenticated customer's certificates.
    #[Route(
        '/mes-certificats',
        name: 'app_certificates',
        methods: ['GET']
    )]
    public function index(
        CertificationRepository $certificationRepository
    ): Response
    {
        // Retrieve the authenticated customer.
        $user = $this->getUser();

        if (!$user instanceof User) {
            throw $this->createAccessDeniedException();
        }

        // Restrict certificate access to customer accounts.
        if ($this->isGranted('ROLE_ADMIN')) {
            throw $this->createAccessDeniedException();
        }

        // Retrieve only the certificates belonging to the customer.
        $certificates = $certificationRepository->findBy(
            ['user' => $user],
            ['obtainedAt' => 'DESC']
        );

        // Send the certificates to the existing template.
        return $this->render(
            'certificate/certificates.html.twig',
            [
                'certificates' => $certificates,
            ]
        );
    }

    // Download a certificate belonging to the authenticated customer.
    #[Route(
        '/mes-certificats/{id}/telecharger',
        name: 'app_certificate_download',
        requirements: ['id' => '\d+'],
        methods: ['GET']
    )]
    public function download(
        int $id,
        CertificationRepository $certificationRepository,
        CertificatePdfService $certificatePdfService
    ): Response
    {
        // Retrieve the authenticated customer.
        $user = $this->getUser();

        if (!$user instanceof User) {
            throw $this->createAccessDeniedException();
        }

        // Restrict certificate downloads to customer accounts.
        if ($this->isGranted('ROLE_ADMIN')) {
            throw $this->createAccessDeniedException();
        }

        // Retrieve the certificate only if it belongs to the customer.
        $certification = $certificationRepository->findOneBy([
            'id' => $id,
            'user' => $user,
        ]);

        // Prevent access to missing or unauthorized certificates.
        if ($certification === null) {
            throw $this->createNotFoundException(
                'Ce certificat est introuvable.'
            );
        }

        // Generate the certificate PDF document.
        $pdfContent = $certificatePdfService->generatePdf(
            $certification
        );

        // Create a unique PDF filename.
        $filename = sprintf(
            'certificat-KL-%06d.pdf',
            $certification->getId()
        );

        // Prepare the PDF download response.
        $response = new Response($pdfContent);

        $response->headers->set(
            'Content-Type',
            'application/pdf'
        );

        $response->headers->set(
            'Content-Disposition',
            HeaderUtils::makeDisposition(
                HeaderUtils::DISPOSITION_ATTACHMENT,
                $filename
            )
        );

        // Prevent caching of personal certificate documents.
        $response->headers->set(
            'Cache-Control',
            'private, no-store'
        );

        return $response;
    }
}