<?php
// Déclarer les attributs
class Equipement
{
    private ?int $id_equipement = null;
    private ?string $materiel = null;
    private ?string $description = null;
    private ?int $quantite = null;

    public function __construct($id_equipement = null, $materiel, $description, $quantite)
    {
        $this->id_equipement = $id_equipement;
        $this->materiel = $materiel;
        $this->description = $description;
        $this->quantite = $quantite;
    }

    // Getter pour id_equipement
    public function getIdEquipement(): ?int
    {
        return $this->id_equipement;
    }

    // Setter pour id_equipement
    public function setIdEquipement(?int $id_equipement): void
    {
        $this->id_equipement = $id_equipement;
    }

    // Getter pour materiel
    public function getMateriel(): ?string
    {
        return $this->materiel;
    }

    // Setter pour materiel
    public function setMateriel(?string $materiel): void
    {
        $this->materiel = $materiel;
    }

    // Getter pour description
    public function getDescription(): ?string
    {
        return $this->description;
    }

    // Setter pour description
    public function setDescription(?string $description): void
    {
        $this->description = $description;
    }

    // Getter pour quantite
    public function getQuantite(): ?int
    {
        return $this->quantite;
    }

    // Setter pour quantite
    public function setQuantite(?int $quantite): void
    {
        $this->quantite = $quantite;
    }
}
?>
