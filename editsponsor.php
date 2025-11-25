<?php
require_once "C:/xampp/htdocs/projetweb/cnx.php";

$success = false;
$errors = [];

// Vérifier si un id est passé
if (!isset($_GET['id'])) {
    header("Location: index.php");
    exit;
}

$id = (int) $_GET['id'];

// Charger l'événement existant
$stmt = $conn->prepare("SELECT * FROM sponsor WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();
$sponsor = $result->fetch_assoc();

if (!$sponsor) {
    echo "sponsor introuvable.";
    exit;
}

// Traitement du formulaire
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nom       = trim($_POST['nom'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $teleohone  = $_POST['telephone'] ?? null;
       $societe      = trim($_POST['societe'] ?? '');
    $contribution     = $_POST['contribution'] ?? ;

    // Validation
    if (empty($nom)) $errors[] = "Le nom est obligatoire.";
    if (empty($teleohone)  = "Le telephone est obligatoire ";
    
    if (empty($email)) $errors[] = "L'email est obligatoire.";

    if (empty($errors)) {
        $stmt = $conn->prepare("UPDATE event SET nom=?, email=?, telephone=?, societe=?, contribution=? WHERE id=?");
        $stmt->bind_param("sssssi", $nom, $email, $telephone, $societe, $contribution, $id);

        if ($stmt->execute()) {
            header("Location: index.php?updated=1");
            exit;
        } else {
            $errors[] = "Erreur lors de la mise à jour.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <title>Modifier un sponsor</title>
  <style>
    body { font-family: Inter, Arial, sans-serif; background:#04121a; color:#e8fff4; padding:40px; }
    h1 { color:#00ff99; }
    form { max-width:600px; margin:auto; background:rgba(255,255,255,0.02); padding:20px; border-radius:12px; }
    label { display:block; margin-top:12px; }
    input, textarea, select { width:100%; padding:8px; margin-top:6px; border-radius:6px; border:none; }
    button { margin-top:20px; padding:10px 20px; background:#00ffaa; color:#04121a; font-weight:bold; border:none; border-radius:6px; cursor:pointer; }
    button:hover { background:#00ff99; }
    .error { color:red; }
  </style>
</head>
<body>
  <h1>✏️ Modifier un sponsor</h1>

  <?php if (!empty($errors)): ?>
    <?php foreach ($errors as $e): ?>
      <p class="error"><?= htmlspecialchars($e) ?></p>
    <?php endforeach; ?>
  <?php endif; ?>

  <form method="post">
    <label>nom</label>
    <input type="text" name="nom" value="<?= htmlspecialchars($sponsor['nom']) ?>" required>

    <label>email</label>
    <textarea name="email"><?= htmlspecialchars($sponsor['email']) ?></textarea>

    
    <label>teleohone</label>
    <input type="text" name="teleohone" value="<?= htmlspecialchars($sponsor['telephone']) ?>" required>

     <label>societe</label>
    <input type="text" name="societe" value="<?= htmlspecialchars($sponsor['societe']) ?>" required>

     <label>contribution</label>
    <input type="text" name="contribution" value="<?= htmlspecialchars($sponsor['contribution']) ?>" required>


    

    <button type="submit">Mettre à jour</button>
  </form>
</body>
</html>
