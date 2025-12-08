<?php
// Gestion des donations

require_once '../../config.php';
require_once '../../model/Donation.php';

class DonationD
{
    public function listDonations($order = 'ASC')
{
    $sql = "SELECT d.id_donation, 
                   d.nom, 
                   d.montant, 
                   d.date_don, 
                   d.status, 
                   e.materiel AS equipement_materiel
            FROM donation d
            LEFT JOIN equipement e ON d.equipement = e.id_equipement
            ORDER BY d.id_donation " . $order;

    $db = config::getConnexion();
    try {
        $liste = $db->query($sql);
        return $liste->fetchAll();
    } catch (Exception $e) {
        die('Erreur : ' . $e->getMessage());
    }
}

    public function addDonation($donation)
    {
        $sql = "INSERT INTO donation (nom, montant, date_don, status, equipement) 
                VALUES (:nom, :montant, :date_don, :status, :equipement)";

        $db = config::getConnexion();
        try {
            $query = $db->prepare($sql);
            $query->execute([
                'nom'        => $donation->getNom(),
                'montant'    => $donation->getMontant(),
                'date_don'   => $donation->getDateDon(),
                'status'     => $donation->getStatus(),
                'equipement' => $donation->getEquipement() // peut être null
            ]);
            self::logAction('Ajout', $db->lastInsertId(), "Nom: ".$donation->getNom());

            return true;
        } catch (Exception $e) {
            echo 'Erreur : ' . $e->getMessage();
            return false;
        }
    }

    public function listEquipements()
    {
        $sql = "SELECT * FROM equipement ORDER BY materiel ASC";
        $db = config::getConnexion();
        try {
            $liste = $db->query($sql);
            return $liste->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            die('Erreur : ' . $e->getMessage());
        }
    }
    
    public function deleteDonation($id_donation)
    {
        $sql = "DELETE FROM donation WHERE id_donation = :id_donation";
        $db = config::getConnexion();
        $req = $db->prepare($sql);
        $req->bindValue(':id_donation', $id_donation);

        try {
            $result = $req->execute();
            if ($result) {
                self::logAction('Suppression', $id_donation);
            }
            return $result;
        }catch (Exception $e) {
            die('Erreur : ' . $e->getMessage());
        }
    }

   

    public function updateDonation($id_donation, $nom, $montant, $date_don, $status, $equipement)
    {
        $db = config::getConnexion();

        try {
            $query = $db->prepare(
                "UPDATE donation 
                 SET nom = :nom,
                     montant = :montant,
                     date_don = :date_don,
                     status = :status,
                     equipement = :equipement
                 WHERE id_donation = :id_donation"
            );

            $query->execute([
                'id_donation' => $id_donation,
                'nom' => $nom,
                'montant' => $montant,
                'date_don' => $date_don,
                'status' => $status,
                'equipement' => $equipement
            ]);
            self::logAction('Modification', $id_donation, "Nom: $nom, Montant: $montant");


        } catch (PDOException $e) {
            echo $e->getMessage();
        }
    }

    public function afficherDonation($id)
    {
        $db = config::getConnexion();
        try {
            $query = $db->prepare(
                "SELECT * FROM donation WHERE id_donation = :id"
            );
            $query->execute(['id' => $id]);
            return $query->fetchAll();
        } catch (PDOException $e) {
            echo "Erreur : " . $e->getMessage();
        }
    }

    public function chercher($recherche)
    {
        $sql = "SELECT * FROM donation WHERE nom = :recherche";
        $db = config::getConnexion();

        try {
            $query = $db->prepare($sql);
            $query->bindValue(":recherche", $recherche);
            $query->execute();
            return $query->fetchAll();
        } catch (Exception $e) {
            echo $e->getMessage();
        }
    }


public function getTotalDonations() {
    $sql = "SELECT SUM(montant) as total FROM donation WHERE status = 'Validée'";
}

public function getDonationStats() {
    $sql = "SELECT status, COUNT(*) as count FROM donation GROUP BY status";
}


private static function logAction($action, $id_donation = null, $additional_info = '') {
    $logFile = '../../historiquedonations/donations_history.txt'; 
    $date = new DateTime();
    $formattedDate = $date->format('Y-m-d H:i:s');
    
    $logMessage = "[$formattedDate] - Action: $action";
    if ($id_donation) {
        $logMessage .= " - ID Donation: $id_donation";
    }
    if ($additional_info) {
        $logMessage .= " - Info: $additional_info";
    }
    $logMessage .= "\n";

    file_put_contents($logFile, $logMessage, FILE_APPEND);
}



}
