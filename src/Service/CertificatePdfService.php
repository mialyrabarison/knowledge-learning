<?php

namespace App\Service;

use App\Entity\Certification;
use Dompdf\Dompdf;
use Dompdf\Options;
use Twig\Environment;

final class CertificatePdfService
{
    public function __construct(
        private Environment $twig
    ) {
    }

    // Generate a PDF document from the customer's certification.
    public function generatePdf(
        Certification $certification
    ): string
    {
        // Render the certificate HTML template.
        $html = $this->twig->render(
            'certificate/certificate_pdf.html.twig',
            [
                'certificate' => $certification,
            ]
        );

        // Configure the PDF generation options.
        $options = new Options();

        $options->setDefaultFont('DejaVu Sans');
        $options->setIsRemoteEnabled(false);
        $options->setIsPhpEnabled(false);
        $options->setIsJavascriptEnabled(false);

        // Create a new Dompdf instance.
        $dompdf = new Dompdf($options);

        // Load the HTML content using UTF-8 encoding.
        $dompdf->loadHtml($html, 'UTF-8');

        // Set the certificate paper size and orientation.
        $dompdf->setPaper('A4', 'landscape');

        // Generate the PDF document.
        $dompdf->render();

        // Return the generated PDF content.
        return $dompdf->output();
    }
}