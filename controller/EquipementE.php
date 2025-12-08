<?php
// Gestion des équipements

require_once '../../config.php';
require_once '../../model/Equipement.php';

class EquipementE
{
    
public function listEquipements($column = 'quantite', $order = 'ASC')
{
    $order = strtoupper($order) === 'DESC' ? 'DESC' : 'ASC';
    $allowedColumns = ['quantite', 'id_equipement', 'materiel'];
    if (!in_array($column, $allowedColumns)) {
        $column = 'quantite';
    }

    $sql = "SELECT * FROM equipement ORDER BY $column $order";
    $db = config::getConnexion();

    try {
        $liste = $db->query($sql);
        return $liste->fetchAll();
    } catch (Exception $e) {
        die('Erreur : ' . $e->getMessage());
    }
}


    public function deleteEquipement($id_equipement)
    {
        $sql = "DELETE FROM equipement WHERE id_equipement = :id_equipement";
        $db = config::getConnexion();
        $req = $db->prepare($sql);
        $req->bindValue(':id_equipement', $id_equipement);

        try {
            $result = $req->execute();
            if ($result) {
                self::logAction('Suppression', $id_equipement);
            }
            return $result;
        } catch (Exception $e) {
            die('Erreur : ' . $e->getMessage());
        }
    }

    // Ajouter un équipement
    public function addEquipement($equipement)
    {
        $sql = "INSERT INTO equipement (materiel, description, quantite) 
                VALUES (:materiel, :description, :quantite)";
                    
        $db = config::getConnexion();

        try {
            $query = $db->prepare($sql);

            $query->execute([
                'materiel' => $equipement->getMateriel(),
                'description' => $equipement->getDescription(),
                'quantite' => $equipement->getQuantite()
            ]);
            self::logAction('Ajout', $db->lastInsertId(), "Materiel: ".$equipement->getMateriel());

            return true; 
        } catch (Exception $e) {
            echo 'Erreur : ' . $e->getMessage();
            return false;
        }
    }

    // Mettre à jour un équipement
    public function updateEquipement($id_equipement, $materiel, $description, $quantite)
    {
        $db = config::getConnexion();

        try {
            $query = $db->prepare(
                'UPDATE equipement 
                 SET materiel = :materiel, 
                     description = :description, 
                     quantite = :quantite 
                 WHERE id_equipement = :id_equipement'
            );

            $query->execute([
                'id_equipement' => $id_equipement,
                'materiel' => $materiel,
                'description' => $description,
                'quantite' => $quantite
            ]);
            self::logAction('Modification', $id_equipement, "Materiel: $materiel, Quantite: $quantite");


        } catch (PDOException $e) {
            echo $e->getMessage();
        }
    }

    // Afficher un équipement spécifique
    public function afficherEquipement($id)
    {
        $db = config::getConnexion();
        try {
            $query = $db->prepare(
                'SELECT * FROM equipement WHERE id_equipement = :id'
            );
            $query->execute(['id' => $id]);
            return $query->fetchAll();
        } catch (PDOException $e) {
            echo "Erreur : " . $e->getMessage();
        }
    }

    // Récupérer un équipement par ID
    public function getEquipementById($id_equipement)
    {
        $db = config::getConnexion();

        try {
            $query = $db->prepare("SELECT * FROM equipement WHERE id_equipement = :id_equipement");
            $query->execute(['id_equipement' => $id_equipement]);
            return $query->fetch(PDO::FETCH_ASSOC);

        } catch (PDOException $e) {
            echo "Erreur : " . $e->getMessage();
            return false;
        }
    }

    // Recherche par nom de matériel
    public function chercher($recherche)
    {
        $sql = "SELECT * FROM equipement WHERE materiel = :recherche";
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

    public function searchEquipment($term) {
        $sql = "SELECT * FROM equipements WHERE materiel LIKE :term ORDER BY quantite ASC";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute(['term' => "%$term%"]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    ////////////historiqueeeeeee
    private static function logAction($action, $id_equipement = null, $additional_info = '') {
        $logFile = '../../historiqueequipements/equipements_history.txt'; 
        $date = new DateTime();
        $formattedDate = $date->format('Y-m-d H:i:s');

        $logMessage = "[$formattedDate] - Action: $action";
        if ($id_equipement) {
            $logMessage .= " - ID Equipement: $id_equipement";
        }
        if ($additional_info) {
            $logMessage .= " - Info: $additional_info";
        }
        $logMessage .= "\n";

        file_put_contents($logFile, $logMessage, FILE_APPEND);
    }

}

?>
