<?php

class Donation
{
    private ?int $id_donation = null;
    private ?string $nom = null;
    private ?float $montant = null;
    private ?string $date_don = null;
    private ?string $status = null;
    private ?int $equipement = null;

    public function __construct($id_donation = null, $nom, $montant, $date_don, $status, $equipement)
    {
        $this->id_donation = $id_donation;
        $this->nom = $nom;
        $this->montant = (float)$montant;
        $this->date_don = $date_don;
        $this->status = $status;
        $this->equipement = (int)$equipement;
    }

    public function getIdDonation(): ?int
    {
        return $this->id_donation;
    }

    public function getNom(): ?string
    {
        return $this->nom;
    }

    public function getMontant(): ?float
    {
        return $this->montant;
    }

    public function getDateDon(): ?string
    {
        return $this->date_don;
    }

    public function getStatus(): ?string
    {
        return $this->status;
    }

    public function getEquipement(): ?int
    {
        return $this->equipement;
    }

    public function setEquipement(?int $equipement): void
    {
        $this->equipement = $equipement;
    }
}
