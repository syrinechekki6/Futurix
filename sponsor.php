<?php
require_once "C:/xampp/htdocs/projetweb/cnx.php";

class SponsorModel {
    private $id;
    private $nom;
    private $email;
    private $telephone;
    private $societe;
    private $contribution;
    private $conn;

    // Constructeur
    public function __construct($data = []) {
        $this->conn = config::getConnexion();
        $this->id = $data['id'] ?? null;
        $this->nom = $data['nom'] ?? '';
        $this->email = $data['email'] ?? '';
        $this->telephone = $data['telephone'] ?? '';
        $this->societe = $data['societe'] ?? '';
        $this->contribution = $data['contribution'] ?? '';
          }

    // Getters
    public function getId() { return $this->id; }
    public function getnom() { return $this->nom; }
    public function getemail() { return $this->email; }
    public function gettelephone() { return $this->telephone; }
    public function getsociete() { return $this->societe; }
    public function getcontribution() { return $this->contribution; }
   

    // Setters
    public function setnom($nom) { $this->nom = $nom; }
    public function setemail($email) { $this->email = $email; }
    public function settelephobe($telephone) { $this->telephone = $telephone; }
    public function setsociete($societe) { $this->societe = $societe; }
    public function setcontribution($contribution) { $this->contribution = $contribution; }
    

   
}
?>
