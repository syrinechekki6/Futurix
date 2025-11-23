<?php
include(__DIR__ . '/../config.php');
include(__DIR__ . '/../Model/Model.php');

class IdeeController 
{
    public function listIdees() {
        $sql = "SELECT * FROM idee";
        $db = $GLOBALS['pdo'];
        try {
            $list = $db->query($sql);
            return $list->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            die('Error:' . $e->getMessage());
        }
    }

    public function deleteIdee($id) 
    {
        $sql = "DELETE FROM idee WHERE id = :id";
        $db = $GLOBALS['pdo'];
        $req = $db->prepare($sql);
        $req->bindValue(':id', $id);
        try {
            $req->execute();
        } catch (Exception $e) {
            die('Error:' . $e->getMessage());
        }
    }

    public function addIdee(Idee $idee) {
        $sql = "INSERT INTO idee (titre, description, categorie, niveau_priorite, fichier_joint, importance)
                VALUES (:titre, :description, :categorie, :niveau_priorite, :fichier_joint, :importance)";
        $db = $GLOBALS['pdo'];
        try {
            $query = $db->prepare($sql);
            $query->execute([
                ':titre' => $idee->getTitre(),
                ':description' => $idee->getDescription(),
                ':categorie' => $idee->getCategorie(),
                ':niveau_priorite' => $idee->getNiveauPriorite(),
                ':fichier_joint' => $idee->getFichierJoint(),
                ':importance' => $idee->getImportance()
            ]);
        } catch (Exception $e) {
            echo 'Error: ' . $e->getMessage();
        }
    }

    public function updateIdee(Idee $idee, $id) 
    {
        $sql = "UPDATE idee SET 
                    titre = :titre,
                    description = :description,
                    categorie = :categorie,
                    niveau_priorite = :niveau_priorite,
                    fichier_joint = :fichier_joint,
                    importance = :importance
                WHERE id = :id";
        $db = $GLOBALS['pdo'];
        try {
            $query = $db->prepare($sql);
            $query->execute([
                ':id' => $id,
                ':titre' => $idee->getTitre(),
                ':description' => $idee->getDescription(),
                ':categorie' => $idee->getCategorie(),
                ':niveau_priorite' => $idee->getNiveauPriorite(),
                ':fichier_joint' => $idee->getFichierJoint(),
                ':importance' => $idee->getImportance()
            ]);
        } catch (Exception $e) {
            echo 'Error: ' . $e->getMessage();
        }
    }

    public function showIdee($id) 
    {
        $sql="SELECT * FROM idee WHERE id= :id";
        $db= $GLOBALS['pdo'];
        $query= $db->prepare($sql);
        $query->bindValue(':id', $id);
        try {
            $query->execute();
            return $query->fetch(PDO::FETCH_ASSOC);
        } catch(Exception $e) {
            die('Error: '. $e->getMessage());
        }
    }
}
class CategorieController {
    public function listCategories() {
        $sql = "SELECT * FROM categorie";
        $db = $GLOBALS['pdo'];
        try {
            $list = $db->query($sql);
            return $list->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            die('Error:' . $e->getMessage());
        }
    }

    public function addCategorie(Categorie $categorie) {
        $sql = "INSERT INTO categorie (nom) VALUES (:nom)";
        $db = $GLOBALS['pdo'];
        try {
            $stmt = $db->prepare($sql);
            $stmt->execute([':nom' => $categorie->getNom()]);
        } catch(Exception $e) {
            die('Error:' . $e->getMessage());
        }
    }

    public function updateCategorie(Categorie $categorie, $id) {
        $sql = "UPDATE categorie SET nom = :nom WHERE id = :id";
        $db = $GLOBALS['pdo'];
        try {
            $stmt = $db->prepare($sql);
            $stmt->execute([':nom' => $categorie->getNom(), ':id' => $id]);
        } catch(Exception $e) {
            die('Error:' . $e->getMessage());
        }
    }

    public function deleteCategorie($id) {
        $sql = "DELETE FROM categorie WHERE id = :id";
        $db = $GLOBALS['pdo'];
        try {
            $stmt = $db->prepare($sql);
            $stmt->execute([':id' => $id]);
        } catch(Exception $e) {
            die('Error:' . $e->getMessage());
        }
    }

    public function showCategorie($id) {
        $sql = "SELECT * FROM categorie WHERE id = :id";
        $db = $GLOBALS['pdo'];
        try {
            $stmt = $db->prepare($sql);
            $stmt->execute([':id' => $id]);
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch(Exception $e) {
            die('Error:' . $e->getMessage());
        }
    }
}

?>
