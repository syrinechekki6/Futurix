
<?php

class Donation{
    private ?int $id;
    private ?string $projet_id;
    private string $type_monnaie;
    private float $montant;
    private int $date_ajout; // UNIX timestamp

    public function __construct($id=null, $projet_id=null, $type_monnaie='EUR', $montant=0.0, $date_ajout=null){
        $this->id = $id;
        $this->projet_id = $projet_id;
        $this->type_monnaie = $type_monnaie;
        $this->montant = (float)$montant;
        $this->date_ajout = $date_ajout ?? time();
    }

    // Getters
    public function getId(){ return $this->id; }
    public function getProjetId(){ return $this->projet_id; }
    public function getTypeMonnaie(){ return $this->type_monnaie; }
    public function getMontant(){ return $this->montant; }
    public function getDateAjout(){ return $this->date_ajout; }

    // Setters
    public function setId($id){ $this->id = $id; }
    public function setProjetId($pid){ $this->projet_id = $pid; }
    public function setTypeMonnaie($t){ $this->type_monnaie = $t; }
    public function setMontant($m){ $this->montant = (float)$m; }
    public function setDateAjout($d){ $this->date_ajout = $d; }
}

?>
