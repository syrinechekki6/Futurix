<?php
require_once "C:/xampp/htdocs/projetweb/cnx.php";

// Vérifier si un id est passé en paramètre
if (isset($_GET['id'])) {
    $id = (int) $_GET['id'];

    // Préparer la requête de suppression
    $stmt = $conn->prepare("DELETE FROM sponsor WHERE id = ?");
    $stmt->bind_param("i", $id);

    if ($stmt->execute()) {
        // Redirection vers la liste avec message de succès
        header("Location: index.php?deleted=1");
        exit;
    } else {
        // Redirection avec message d'erreur
        header("Location: index.php?error=1");
        exit;
    }
} else {
    // Si aucun id n'est fourni
    header("Location: index.php");
    exit;
}
?>
