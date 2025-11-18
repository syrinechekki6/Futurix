<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Futurix backoffice - Partenaires</title>
  <link rel="stylesheet" href="C:\xampp\htdocs\suivi2\style.css">
</head>

<body>
  <header class="header">
    <div>
      <h1>Dashboard Admin</h1>
      <p>Gestion des partenaires</p>
    </div>
  </header>

  <main>
    <section class="box">
      <h3>Liste des Partenaires</h3>
      
      <table id="table-partenaires">
        <thead>
          <tr>
            <th>Nom</th>
            <th>Type</th>
            <th>Domaine</th>
            <th>Adresse</th>
            <th>Email</th>
            <th>Téléphone</th>
            <th>Logo</th>
            <th>Actions</th>
          </tr>
        </thead>

        <tbody>
          <?php
          include_once "C:\xampp\htdocs\suivi2\MVC\config.php";
          $sql = "SELECT * FROM entreprise";
          $result = mysqli_query($conn, $sql);

          if (mysqli_num_rows($result) > 0) {
              while ($row = mysqli_fetch_assoc($result)) {
          ?>
              <tr>
                <td><?= $row['nom'] ?></td>
                <td><?= $row['type'] ?></td>
                <td><?= $row['domaine'] ?></td>
                <td><?= $row['adresse'] ?></td>
                <td><?= $row['email'] ?></td>
                <td><?= $row['telephone'] ?></td>
                <td><?= $row['logo'] ?></td>

                <td>
                  <a href="modifier.php?id=<?= $row['id'] ?>">
                    <button class="btn-modifier">Modifier</button>
                  </a>

                  <a href="supprimer.php?id=<?= $row['id'] ?>" 
                     onclick="return confirm('Voulez-vous vraiment supprimer ce partenaire ?');">
                    <button class="btn-supprimer">Supprimer</button>
                  </a>
                </td>
              </tr>
          <?php
              }
            }
           else {
            echo "<p class='message'>0 entreprises présent !</p> ";
          }
          ?>
            
        </tbody>
      </table>
    </section>

    <div class="line"></div>
  </main>

</body>
</html>
