<?php

class Idee {
    private ?int $id;
    private ?string $titre;
    private ?string $description;
    private ?string $categorie;
    private ?int $niveau_priorite;
    private ?string $fichier_joint;
    private ?int $importance;

    public function __construct(
        ?int $id,
        ?string $titre,
        ?string $description,
        ?string $categorie,
        ?int $niveau_priorite,
        ?string $fichier_joint,
        ?int $importance
    ) {
        $this->id = $id;
        $this->titre = $titre;
        $this->description = $description;
        $this->categorie = $categorie;
        $this->niveau_priorite = $niveau_priorite;
        $this->fichier_joint = $fichier_joint;
        $this->importance = $importance;
    }

    public function getId(): ?int { return $this->id; }
    public function getTitre(): ?string { return $this->titre; }
    public function getDescription(): ?string { return $this->description; }
    public function getCategorie(): ?string { return $this->categorie; }
    public function getNiveauPriorite(): ?int { return $this->niveau_priorite; }
    public function getFichierJoint(): ?string { return $this->fichier_joint; }
    public function getImportance(): ?int { return $this->importance; }

    public function setId(?int $id): void { $this->id = $id; }
    public function setTitre(?string $titre): void { $this->titre = $titre; }
    public function setDescription(?string $description): void { $this->description = $description; }
    public function setCategorie(?string $categorie): void { $this->categorie = $categorie; }
    public function setNiveauPriorite(?int $niveau_priorite): void { $this->niveau_priorite = $niveau_priorite; }
    public function setFichierJoint(?string $fichier_joint): void { $this->fichier_joint = $fichier_joint; }
    public function setImportance(?int $importance): void { $this->importance = $importance; }
}
class Categorie {
    private ?int $id;
    private ?string $nom;

    public function __construct(?int $id, ?string $nom) {
        $this->id = $id;
        $this->nom = $nom;
    }

    public function getId(): ?int { return $this->id; }
    public function getNom(): ?string { return $this->nom; }

    public function setId(?int $id): void { $this->id = $id; }
    public function setNom(?string $nom): void { $this->nom = $nom; }
}

?>
