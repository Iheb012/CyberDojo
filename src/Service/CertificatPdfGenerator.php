<?php

namespace App\Service;

use App\Entity\Certificat;
use Dompdf\Dompdf;
use Twig\Environment;

/** Génère le certificat PDF « international » CyberDojo. */
final class CertificatPdfGenerator
{
    public function __construct(private readonly Environment $twig)
    {
    }

    public function generate(Certificat $certificat): string
    {
        $html = $this->twig->render('certificat/pdf.html.twig', [
            'certificat' => $certificat,
        ]);

        $dompdf = new Dompdf([
            'enable_remote' => false,
            'isPhpEnabled' => false,
            'isJavascriptEnabled' => false,
            'defaultFont' => 'DejaVu Sans',
        ]);
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->setPaper('A4', 'landscape');
        $dompdf->render();

        return $dompdf->output();
    }

    /**
     * Lit le PDF déjà généré lorsqu'il existe, sinon le produit à la volée.
     * Le chemin est vérifié pour rester dans le dossier public/certificats du projet.
     */
    public function contenu(Certificat $certificat, string $projectDir): string
    {
        $fichier = $certificat->getFichierPdf();
        if ($fichier !== null && $fichier !== '') {
            $racine = realpath($projectDir.'/public/certificats');
            $chemin = realpath($projectDir.'/public/'.$fichier);
            if ($racine !== false && $chemin !== false && str_starts_with($chemin, $racine.DIRECTORY_SEPARATOR) && is_file($chemin)) {
                return (string) file_get_contents($chemin);
            }
        }

        return $this->generate($certificat);
    }

    public function ecrire(Certificat $certificat, string $cheminAbsolu): string
    {
        $dossier = dirname($cheminAbsolu);
        if (!is_dir($dossier)) {
            mkdir($dossier, 0775, true);
        }

        file_put_contents($cheminAbsolu, $this->generate($certificat));

        return $cheminAbsolu;
    }
}
