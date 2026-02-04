<?php
require "libraries/fpdf/fpdf.php";

class CertificatMandigo extends FPDF {
    private $gold = [198, 147, 74]; 

    function drawExactCorner($x, $y, $flipX = false, $flipY = false) {
        $this->SetLineWidth(0.8);
        $this->SetDrawColor($this->gold[0], $this->gold[1], $this->gold[2]);
        $mX = $flipX ? -1 : 1;
        $mY = $flipY ? -1 : 1;

        $this->Rect($x, $y, 6, 6);
        $this->Rect($x + 4*$mX, $y + 4*$mY, 6, 6);
        $this->Rect($x, $y + 8*$mY, 6, 6);

        $this->Line($x + 6*$mX, $y + 2*$mY, $x + 40*$mX, $y + 2*$mY);
        $this->Line($x + 10*$mX, $y + 6*$mY, $x + 30*$mX, $y + 6*$mY);
        $this->Line($x + 6*$mX, $y + 10*$mY, $x + 20*$mX, $y + 10*$mY);

        $this->Line($x + 2*$mX, $y + 6*$mY, $x + 2*$mX, $y + 40*$mY);
        $this->Line($x + 6*$mX, $y + 10*$mY, $x + 6*$mX, $y + 30*$mY);
        $this->Line($x + 10*$mX, $y + 6*$mY, $x + 10*$mX, $y + 20*$mY);
    }

    function generate() {
        $this->AddPage('L', 'A4');
        $this->SetFillColor(254, 252, 249); 
        $this->Rect(0, 0, 297, 210, 'F');

        $this->SetLineWidth(1.2);
        $this->SetDrawColor($this->gold[0], $this->gold[1], $this->gold[2]);
        $this->Rect(9, 8, 285, 199);

        $this->drawExactCorner(15, 15, false, false);
        $this->drawExactCorner(282, 15, true, false);
        $this->drawExactCorner(15, 195, false, true);
        $this->drawExactCorner(282, 195, true, true);

        if(file_exists('logo1.png')) { $this->Image('logo1.png', 235, 30, 27); }
        if(file_exists('log.jpg')) { $this->Image('log.jpg', 40, 32, 27); }

        // --- CONFIGURATION ZONE DE TEXTE ANTI-DÉBORDEMENT ---
        // On définit des marges larges pour que le texte revienne à la ligne avant le cadre
        $this->SetLeftMargin(45);
        $this->SetRightMargin(45);
        $this->SetAutoPageBreak(false); 

        // 1. TITRE DE RECONNAISSANCE
        $this->SetY(45);
        $this->SetTextColor($this->gold[0], $this->gold[1], $this->gold[2]);
        $fontSizeTitle = 35; // Taille augmentée
        $this->SetFont('Arial', 'B', 35);
        // MultiCell avec hauteur proportionnelle (fontSize * 0.4)
        $this->MultiCell(0, 14, ('CERTIFICAT DE RECONNAISSANCE'), 0, 'C');

        // 2. NOM ET INFOS
        $this->Ln(5);
        $this->SetTextColor(50, 50, 50);
        $this->SetFont('Arial', '', 14);
        $this->MultiCell(0, 7, ("Ehie Aman Richard\n[Né(e) le 02/02/1885 à Tiebissou]\nMatricule : 78945151551 - Niveau : Professionnel"), 0, 'C');

        // 3. TITRE FORMATION (S'adapte automatiquement à la largeur)
        $this->Ln(5);
        $this->SetTextColor($this->gold[0], $this->gold[1], $this->gold[2]);
        $sizeFormation = 28; 
        $this->SetFont('Arial', 'B', $sizeFormation);
        // Ici, si le texte est trop long, il passera sur 2 ou 3 lignes sans déborder
        $this->MultiCell(0, $sizeFormation * 0.45, ('DEVELOPPEMENT MOBILE EN REACT NATIVE'), 0, 'C');

        // 4. TEXTE DE DESCRIPTION
        $this->Ln(8);
        $this->SetTextColor(30, 30, 30);
        $this->SetFont('Arial', '', 13);
        $this->MultiCell(0, 6, ("Pour son leadership inspirant et son encadrement exceptionnel. Nous vous remercions pour l'environnement d'apprentissage précieux que vous nous offrez et votre soutien continu."), 0, 'C');

        // 5. PHRASE FINALE
        $this->Ln(8);
        $this->SetFont('Arial', 'B', 14);
        $this->MultiCell(0, 7, ('En foi de quoi, nous lui délivrons le présent certificat pour servir et valoir ce que de droit !'), 0, 'C');

        // 6. PIED DE PAGE
        $this->SetY(175);
        $this->SetLeftMargin(20); // Reset marge pour le footer
        $this->SetX(45);
        $this->SetFont('Arial', '', 12);
        $this->Cell(0, 8, ('fait le 9 Octobre 2025'), 0, 0, 'L');

        $this->SetX(200);
        $this->SetFont('Arial', 'B', 12);
        $this->Cell(50, 1, 'Signature', 0, 1, 'C');
        $this->Line(205, 185, 245, 185); 
        
        $this->SetTextColor(20, 30, 120);
        $this->SetFont('Courier', 'BI', 20);
        $this->SetX(200);
        $this->Cell(50, 10, ('Eric Koffi'), 0, 0, 'C');

        $this->Output();
    }
}

$pdf = new CertificatMandigo();
$pdf->generate();
?>