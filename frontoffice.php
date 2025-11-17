<?php
$host = 'localhost';
$dbname = 'Futurix';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    die("Erreur connexion : " . $e->getMessage());
}

// === MODEL ===
class Idee {
    private string $titre;
    private string $description;
    private string $categorie;
    private string $impact;
    private string $importance;
    private int $niveau_priorite;
    private ?string $fichier_joint;

    public function __construct(string $titre, string $description, string $categorie, string $impact, string $importance, int $niveau_priorite, ?string $fichier_joint) {
        $this->titre = $titre;
        $this->description = $description;
        $this->categorie = $categorie;
        $this->impact = $impact;
        $this->importance = $importance;
        $this->niveau_priorite = $niveau_priorite;
        $this->fichier_joint = $fichier_joint;
    }

    public function getTitre() { return $this->titre; }
    public function getDescription() { return $this->description; }
    public function getCategorie() { return $this->categorie; }
    public function getImpact() { return $this->impact; }
    public function getImportance() { return $this->importance; }
    public function getNiveauPriorite() { return $this->niveau_priorite; }
    public function getFichierJoint() { return $this->fichier_joint; }
}

// === CONTROLLER ===
class IdeeController {
    public function addIdee(Idee $idee) {
        global $pdo;
        $sql = "INSERT INTO idee (titre, description, categorie, impact, importance, niveau_priorite, fichier_joint)
                VALUES (:titre, :description, :categorie, :impact, :importance, :niveau_priorite, :fichier_joint)";
        $query = $pdo->prepare($sql);
        $query->execute([
            ':titre' => $idee->getTitre(),
            ':description' => $idee->getDescription(),
            ':categorie' => $idee->getCategorie(),
            ':impact' => $idee->getImpact(),
            ':importance' => $idee->getImportance(),
            ':niveau_priorite' => $idee->getNiveauPriorite(),
            ':fichier_joint' => $idee->getFichierJoint(),
        ]);
    }
}

// === TRAITEMENT FORMULAIRE ===
if($_SERVER['REQUEST_METHOD'] === 'POST') {
    $titre = $_POST['title'] ?? '';
    $description = $_POST['description'] ?? '';
    $categorie = $_POST['category'] ?? '';
    $impact = $_POST['impact'] ?? '';
    $importance = $_POST['importance'] ?? '';
    $priorite = intval($_POST['priority'] ?? 0);
    $fichier_joint = $_FILES['file']['name'] ?? null;

    if ($fichier_joint && $_FILES['file']['error'] === UPLOAD_ERR_OK) {
        if(!is_dir('uploads')) mkdir('uploads',0777,true);
        move_uploaded_file($_FILES['file']['tmp_name'], 'uploads/'.$fichier_joint);
    }

    $idee = new Idee($titre, $description, $categorie, $impact, $importance, $priorite, $fichier_joint);
    (new IdeeController())->addIdee($idee);

    echo "<p style='color:green; text-align:center;'>Idée soumise avec succès !</p>";
}
?>
