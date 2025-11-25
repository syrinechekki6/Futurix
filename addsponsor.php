<?php
require_once "C:/xampp/htdocs/projetweb/cnx.php";

$success = false;
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $titre       = trim($_POST['nom'] ?? '');
    $description = trim($_POST['email'] ?? '');
    $date_debut  = $_POST['telephone'] ?? null;
    $date_fin    = $_POST['societe'] ?? null;
    $lieu        = trim($_POST['contribution'] ?? '');
    

    // Validation
    if (empty($nom)) $errors[] = "Le titre est obligatoire.";
     if (empty($email)) $errors[] = "L'email est obligatoire.";
    if (empty($telephone)) $errors[] = "Le telephone est obligatoire.";
      if (empty($societe)) $errors[] = "le nom de la societe est obligatoire.";
        if (empty($contribution)) $errors[] = "La contribution est obligatoire.";
    if (empty($errors)) {
        $stmt = $conn->prepare("INSERT INTO event (nom, email, teleohone, societe, contributio) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("sssss", $nom, $email, $teleohone, $societe, $contribution);
        if ($stmt->execute()) {
            $success = true;
            // Redirection vers la liste
            header("Location: index.php?success=1");
            exit;
        } else {
            $errors[] = "Erreur lors de l'insertion.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <title>Créer un événement</title>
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
  <h1>➕ Créer un événement</h1>

  <?php if (!empty($errors)): ?>
    <?php foreach ($errors as $e): ?>
      <p class="error"><?= htmlspecialchars($e) ?></p>
    <?php endforeach; ?>
  <?php endif; ?>

  <form method="post">
    <label>Titre</label>
    <input type="text" name="titre" required>

    <label>Description</label>
    <textarea name="description"></textarea>

    <label>Date début</label>
    <input type="date" name="date_debut" required>

    <label>Date fin</label>
    <input type="date" name="date_fin" required>

    <label>Lieu</label>
    <input type="text" name="lieu" required>

    <label>Status</label>
    <select name="status">
      <option value="a_venir">À venir</option>
      <option value="en_cours">En cours</option>
      <option value="termine">Terminé</option>
    </select>

    <button type="submit">Créer</button>
  </form>
</body>
</html>
