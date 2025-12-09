<?php
session_start();

$host = 'localhost';
$dbname = 'futurix4';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    die("Erreur connexion : " . $e->getMessage());
}

$loggedInUsername = $_SESSION['username'] ?? null;

echo "<h1>Test des idées dans la base de données</h1>";
echo "<p>Username connecté: " . ($loggedInUsername ?: 'NON CONNECTÉ') . "</p>";

// Compter toutes les idées
$stmt = $pdo->query("SELECT COUNT(*) as total FROM idee");
$total = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
echo "<h2>Total d'idées dans la base: $total</h2>";

// Afficher toutes les idées
$stmt = $pdo->query("SELECT id, titre, username, email, statut, date_soumission FROM idee ORDER BY id DESC LIMIT 10");
$allIdees = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo "<h2>Dernières 10 idées:</h2>";
echo "<table border='1' cellpadding='5'>";
echo "<tr><th>ID</th><th>Titre</th><th>Username</th><th>Email</th><th>Statut</th><th>Date</th></tr>";
foreach ($allIdees as $idee) {
    echo "<tr>";
    echo "<td>" . htmlspecialchars($idee['id']) . "</td>";
    echo "<td>" . htmlspecialchars($idee['titre'] ?? 'NULL') . "</td>";
    echo "<td>" . htmlspecialchars($idee['username'] ?? 'NULL') . "</td>";
    echo "<td>" . htmlspecialchars($idee['email'] ?? 'NULL') . "</td>";
    echo "<td>" . htmlspecialchars($idee['statut'] ?? 'NULL') . "</td>";
    echo "<td>" . htmlspecialchars($idee['date_soumission'] ?? 'NULL') . "</td>";
    echo "</tr>";
}
echo "</table>";

if ($loggedInUsername) {
    echo "<h2>Idées avec username = '$loggedInUsername':</h2>";
    $stmt = $pdo->prepare("SELECT id, titre, username, email, statut FROM idee WHERE username = ?");
    $stmt->execute([$loggedInUsername]);
    $myIdees = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo "<p>Nombre trouvé: " . count($myIdees) . "</p>";
    if (count($myIdees) > 0) {
        echo "<table border='1' cellpadding='5'>";
        echo "<tr><th>ID</th><th>Titre</th><th>Username</th><th>Email</th><th>Statut</th></tr>";
        foreach ($myIdees as $idee) {
            echo "<tr>";
            echo "<td>" . htmlspecialchars($idee['id']) . "</td>";
            echo "<td>" . htmlspecialchars($idee['titre']) . "</td>";
            echo "<td>" . htmlspecialchars($idee['username']) . "</td>";
            echo "<td>" . htmlspecialchars($idee['email'] ?? 'NULL') . "</td>";
            echo "<td>" . htmlspecialchars($idee['statut'] ?? 'NULL') . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    }
}

// Vérifier les idées sans username
$stmt = $pdo->query("SELECT COUNT(*) as total FROM idee WHERE username IS NULL OR username = ''");
$noUsername = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
echo "<h2>Idées sans username: $noUsername</h2>";

?>

