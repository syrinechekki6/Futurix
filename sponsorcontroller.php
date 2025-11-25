<?php
require_once "C:/xampp/htdocs/projetweb/cnx.php";
require_once "C:/xampp/htdocs/projetweb/model/sponsor.php";

class SponsorController {

    public static function addSponsor($conn, $data) {
        $stmt = $conn->prepare("INSERT INTO sponsor (nom, email, telephone, societe, contribution) 
                                VALUES (:nom, :email, :telephone, :societe, :contribution)");
        return $stmt->execute([
            ':nom'          => $data['nom'],
            ':email'        => $data['email'],
            ':telephone'    => $data['telephone'],
            ':societe'      => $data['societe'],
            ':contribution' => $data['contribution']
        ]);
    }

    public static function editSponsor($conn, $id, $data) {
        $stmt = $conn->prepare("UPDATE sponsor 
                                SET nom=:nom, email=:email, telephone=:telephone, societe=:societe, contribution=:contribution 
                                WHERE id=:id");
        return $stmt->execute([
            ':nom'          => $data['nom'],
            ':email'        => $data['email'],
            ':telephone'    => $data['telephone'],
            ':societe'      => $data['societe'],
            ':contribution' => $data['contribution'],
            ':id'           => $id
        ]);
    }

    public static function removeSponsor($conn, $id) {
        $stmt = $conn->prepare("DELETE FROM sponsor WHERE id=:id");
        return $stmt->execute([':id' => $id]);
    }

    public static function listSponsor($conn) {
        try {
            $sql = "SELECT * FROM sponsor ORDER BY nom";
            $stmt = $conn->prepare($sql);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            echo "Erreur: " . $e->getMessage();
            return [];
        }
    }
     public static function getSponsorById($conn, $id) {
        try {
            $sql = "SELECT * FROM sponsor WHERE id = ?";
            $stmt = $conn->prepare($sql);
            $stmt->execute([$id]);
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            echo "Erreur: " . $e->getMessage();
            return false;
        }
    }
    

    public static function showSponsor($conn, $id) {
        $stmt = $conn->prepare("SELECT * FROM sponsor WHERE id=:id");
        $stmt->execute([':id' => $id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
}
