<?php

require_once('../../config.php');
require_once('../../controller/DonationD.php');
require_once('../../tcpdf/tcpdf.php');  // Assurez-vous que TCPDF est correctement inclus

class PDFGenerator
{
    public function generatePDF()
    {
        $donationD = new DonationD();
        $list = $donationD->listDonations();

        $pdf = new TCPDF('L', PDF_UNIT, 'A4', true, 'UTF-8', false);
        $pdf->SetCreator(PDF_CREATOR);
        $pdf->SetAuthor('Votre Organisation');
        $pdf->SetTitle('Liste des Donations');
        $pdf->SetMargins(10, 20, 10);
        $pdf->SetHeaderMargin(10);
        $pdf->SetFooterMargin(10);
        $pdf->SetAutoPageBreak(TRUE, 15);
        $pdf->AddPage();

        // Titre
        $pdf->SetFont('helvetica', 'B', 20);
        $pdf->SetTextColor(0, 64, 128);
        $pdf->Cell(0, 15, 'Liste des Donations', 0, 1, 'C');
        $pdf->Ln(5);

        // Table header
        $pdf->SetFont('helvetica', 'B', 12);
        $pdf->SetFillColor(40, 116, 166); // bleu foncé
        $pdf->SetTextColor(0); // texte en noir pour header
        $pdf->SetDrawColor(255, 255, 255);
        $pdf->SetLineWidth(0.3);

        $pdf->Cell(20, 10, 'ID', 1, 0, 'C', 1);
        $pdf->Cell(50, 10, 'Nom du Donateur', 1, 0, 'C', 1);
        $pdf->Cell(30, 10, 'Montant', 1, 0, 'C', 1);
        $pdf->Cell(30, 10, 'Date', 1, 0, 'C', 1);
        $pdf->Cell(50, 10, 'Équipement', 1, 0, 'C', 1);
        $pdf->Cell(30, 10, 'Statut', 1, 1, 'C', 1);

        // Table data
        $pdf->SetFont('helvetica', '', 11);
        $fill = false;
        foreach ($list as $donation) {
            $pdf->SetFillColor($fill ? 230 : 245, $fill ? 245 : 255, $fill ? 255 : 255);
            
            // Texte noir pour tous les champs sauf statut
            $pdf->SetTextColor(0); 
            $pdf->Cell(20, 10, $donation['id_donation'], 1, 0, 'C', 1);
            $pdf->Cell(50, 10, htmlspecialchars($donation['nom']), 1, 0, 'L', 1);
            $pdf->Cell(30, 10, number_format($donation['montant'], 2) . ' DT', 1, 0, 'R', 1);
            $pdf->Cell(30, 10, $donation['date_don'], 1, 0, 'C', 1);
            $pdf->Cell(50, 10, htmlspecialchars($donation['equipement_materiel'] ?? 'Aucun'), 1, 0, 'L', 1);

            // Statut en couleur
            switch (strtolower($donation['status'])) {
                case 'validé':
                    $pdf->SetTextColor(0, 128, 0); // vert
                    break;
                case 'en attente':
                    $pdf->SetTextColor(255, 165, 0); // orange
                    break;
                case 'annulé':
                    $pdf->SetTextColor(255, 0, 0); // rouge
                    break;
                default:
                    $pdf->SetTextColor(0); // noir par défaut
            }
            $pdf->Cell(30, 10, ucfirst($donation['status']), 1, 1, 'C', 1);

            $fill = !$fill;
        }

        // Pied de page
        $pdf->Ln(5);
        $pdf->SetFont('helvetica', 'I', 10);
        $pdf->SetTextColor(0);
        $pdf->Cell(0, 10, 'Généré le ' . date('d/m/Y H:i'), 0, 0, 'R');

        $pdf->Output('liste_donations.pdf', 'D');
    }
}
?>
