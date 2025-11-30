
<?php

class Donation{
    private ?int $id_don;
    private ?string $projet_id;
    private string $type_monnaie;
    private float $montant;
    private ?string $nom; // Donor name/email
    private int $date_don; // UNIX timestamp

    public function __construct($id_don=null, $projet_id=null, $type_monnaie='EUR', $montant=0.0, $nom=null, $date_don=null){
        $this->id_don = $id_don;
        $this->projet_id = $projet_id;
        $this->type_monnaie = $type_monnaie;
        $this->montant = (float)$montant;
        $this->nom = $nom;
        $this->date_don = $date_don ?? time();
    }

    // Getters
    public function getIdDon(){ return $this->id_don; }
    public function getProjetId(){ return $this->projet_id; }
    public function getTypeMonnaie(){ return $this->type_monnaie; }
    public function getMontant(){ return $this->montant; }
    public function getNom(){ return $this->nom; }
    public function getDateDon(){ return $this->date_don; }

    // Setters
    public function setIdDon($id){ $this->id_don = $id; }
    public function setProjetId($pid){ $this->projet_id = $pid; }
    public function setTypeMonnaie($t){ $this->type_monnaie = $t; }
    public function setMontant($m){ $this->montant = (float)$m; }
    public function setNom($n){ $this->nom = $n; }
    public function setDateDon($d){ $this->date_don = $d; }
}

?>
