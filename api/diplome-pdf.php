<?php
require "../libraries/fpdf/fpdf.php";

// Connexion à la base de données (à adapter selon ton hébergement)
require '../database/database.php'; 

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

    function generate($data) {
        $this->AddPage('L', 'A4');
        $this->SetFillColor(254, 252, 249);
        $this->Rect(0, 0, 297, 210, 'F');

        // Cadre principal doré
        $this->SetLineWidth(1.2);
        $this->SetDrawColor($this->gold[0], $this->gold[1], $this->gold[2]);
        $this->Rect(9, 8, 285, 199);

        // Coins décoratifs
        $this->drawExactCorner(15, 15, false, false);
        $this->drawExactCorner(282, 15, true, false);
        $this->drawExactCorner(15, 195, false, true);
        $this->drawExactCorner(282, 195, true, true);

        // Logos (si existants)
        if (file_exists('../assets/diplome/medaille1.jpeg')) { 
            $this->Image('../assets/diplome/medaille2.jpeg', 235, 30, 27); 
        }
        if (file_exists('../assets/diplome/logo.jpg')) { 
            $this->Image('../assets/diplome/logo.jpg', 40, 32, 27); 
        }

        // Zone texte sécurisée (pas de débordement)
        $this->SetLeftMargin(45);
        $this->SetRightMargin(45);
        $this->SetAutoPageBreak(false);

        // 1. Titre principal
        $this->SetY(40);
        $this->SetTextColor($this->gold[0], $this->gold[1], $this->gold[2]);
        $this->SetFont('Arial', 'B', 35);
        $diplome = $data['diplome'] ?: 'CERTIFICAT DE FORMATION';
        $this->MultiCell(0, 14, utf8_decode($diplome), 0, 'C');

        // 2. Nom, date de naissance, matricule, niveau
        $this->Ln(15);
        $this->SetTextColor(50, 50, 50);
        $this->SetFont('Arial', 'I', 14);
        $nomComplet = $data['nom_prenom'] ?: 'Nom du bénéficiaire'; // À améliorer selon ta structure
        $dateLieuNaissance = 'Né(e) le '.$data['date_naissance'].' à '.$data['lieu_naissance'];
        $infos = $nomComplet."\n".$dateLieuNaissance . "\nMatricule : " . $data['matricule'] . " - Niveau : " . ucfirst($data['niveau']);
        
        $this->MultiCell(0, 7, utf8_decode($infos), 0, 'C');

        // 3. Titre de la formation / diplôme
        $this->Ln(5);
        $this->SetTextColor($this->gold[0], $this->gold[1], $this->gold[2]);
        $this->SetFont('Arial', 'B', 28);
        $this->MultiCell(0, 13, utf8_decode(strtoupper($data['titre'])), 0, 'C');

        // 4. Texte de description (observation)
        $this->Ln(8);
        $this->SetTextColor(30, 30, 30);
        $this->SetFont('Arial', '', 13);
        $observation = "Pour avoir suivi avec succès la formation et démontré un excellent niveau de compétence.";
        $this->MultiCell(0, 7, utf8_decode($observation), 0, 'C');

        // 5. Phrase finale
        $this->Ln(2);
        $this->SetFont('Arial', 'B', 14);
        $this->MultiCell(0, 8, utf8_decode('En foi de quoi, nous lui délivrons le présent certificat pour servir et valoir ce que de droit !'), 0, 'C');

        // 6. Pied de page : date et signature
        $this->SetY(175);
        $this->SetLeftMargin(20);
        $this->SetFont('Arial', '', 12);
        $this->SetX(45);
        $dateDelivrance = $data['date'] ? date('d F Y', strtotime($data['date'])) : date('d F Y');
        $this->Cell(0, 8, utf8_decode('Fait le ' . $dateDelivrance), 0, 0, 'L');

        // Signature
        $this->SetX(200);
        $this->SetFont('Arial', 'B', 12);
        $this->Cell(50, 8, utf8_decode('Signature'), 0, 1, 'C');
        $this->Line(205, 185, 245, 185);

        $this->SetTextColor(20, 30, 120);
        $this->SetFont('Courier', 'BI', 20);
        $this->SetX(200);
        $signataire = $data['signature'] ?: 'Eric Koffi';
        $this->Cell(50, 10, utf8_decode($signataire), 0, 0, 'C');

        // Optionnel : Afficher l'organisme
        if (!empty($data['organisme'])) {
            $this->SetY(195);
            $this->SetFont('Arial', 'I', 11);
            $this->SetTextColor(100, 100, 100);
            $this->MultiCell(0, 6, utf8_decode('Délivré par : ' . $data['organisme']), 0, 'C');
        }

        // Sortie du PDF
        $this->Output('I', 'Certificat_' . $data['matricule'] . '.pdf');
    }
}

// ================ RÉCUPÉRATION DU MATRICULE ET DONNÉES ================
if (!isset($_GET['matricule']) || empty(trim($_GET['matricule']))) {
    die('Erreur : Aucun matricule fourni. Utilisation : diplome.php?matricule=123456');
}

$matricule = trim($_GET['matricule']);

$stmt = $con->prepare("SELECT * FROM registres,cartes WHERE cartes.utilisateur_id=registres.utilisateur_id and registres.matricule = ? AND registres.etat = 'Actif' LIMIT 1");
$stmt->execute([$matricule]);
$data = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$data) {
    die('Erreur : Aucun certificat trouvé pour ce matricule ou il est inactif.');
}

// ================ GÉNÉRATION DU PDF ================
$pdf = new CertificatMandigo();
$pdf->generate($data);
?>