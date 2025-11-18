<?php
session_start();
require_once '../Controller/UserController.php';

// Check if user is admin
if (!isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'admin') {
    header('Location: login.html');
    exit;
}

$message = '';
$messageType = ''; // 'success' or 'error'

// Handle form submissions using controller methods
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $controller = new UserController();
    
    if (isset($_POST['action']) && $_POST['action'] === 'update') {
        // Handle update - capture output and redirect
        ob_start();
        $controller->update();
        $output = ob_get_clean();
        
        // Parse JSON response
        $result = json_decode($output, true);
        if ($result && isset($result['success'])) {
            if ($result['success']) {
                $_SESSION['admin_message'] = $result['message'];
                $_SESSION['admin_message_type'] = 'success';
            } else {
                $_SESSION['admin_message'] = $result['message'];
                $_SESSION['admin_message_type'] = 'error';
            }
        } else {
            $_SESSION['admin_message'] = 'Erreur lors de la modification';
            $_SESSION['admin_message_type'] = 'error';
        }
        header('Location: admin.php');
        exit;
        
    } elseif (isset($_POST['action']) && $_POST['action'] === 'delete') {
        // Handle delete - capture output and redirect
        ob_start();
        $controller->delete();
        $output = ob_get_clean();
        
        // Parse JSON response
        $result = json_decode($output, true);
        if ($result && isset($result['success'])) {
            if ($result['success']) {
                $_SESSION['admin_message'] = $result['message'];
                $_SESSION['admin_message_type'] = 'success';
            } else {
                $_SESSION['admin_message'] = $result['message'];
                $_SESSION['admin_message_type'] = 'error';
            }
        } else {
            $_SESSION['admin_message'] = 'Erreur lors de la suppression';
            $_SESSION['admin_message_type'] = 'error';
        }
        header('Location: admin.php');
        exit;
    }
}

// Get and clear session messages
if (isset($_SESSION['admin_message'])) {
    $message = $_SESSION['admin_message'];
    $messageType = $_SESSION['admin_message_type'] ?? 'success';
    unset($_SESSION['admin_message']);
    unset($_SESSION['admin_message_type']);
}

// Fetch all users using controller
$controller = new UserController();
$usersData = $controller->getAllUsers();

$porteurs = $usersData['porteurs'];
$donateurs = $usersData['donateurs'];
$entreprises = $usersData['entreprises'];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Administration - Gestion des Utilisateurs</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: Arial, sans-serif;
            background-color:rgb(5, 22, 1);
            padding: 20px 5%;
        }
        
        .container {
            max-width: 1400px;
            margin: 0 auto;
        }
        
        .admin-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
        }
        
        .admin-header h1 {
            margin: 0;
            color:white;
        }
        
        .nav-links {
            display: flex;
            gap: 15px;
        }
        
        .nav-links a {
            padding: 8px 15px;
            background-color: #25b501;
            color: white;
            text-decoration: none;
            border-radius: 4px;
            font-size: 14px;
        }
        
        .nav-links a:hover {
            background-color: #0f3c02;
        }
        
        .stats {
            display: flex;
            gap: 20px;
            margin-bottom: 30px;
            flex-wrap: wrap;
        }
        
        .stat-card {
            flex: 1;
            min-width: 200px;
            background-color: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }
        
        .stat-card h3 {
            margin: 0 0 10px 0;
            color: #25b501;
            font-size: 18px;
        }
        
        .stat-card .number {
            font-size: 32px;
            font-weight: bold;
            color: #333;
        }
        
        .users-section {
            margin-bottom: 40px;
        }
        
        .section-title {
            background-color: #25b501;
            color: white;
            padding: 12px 20px;
            margin: 0;
            border-radius: 8px 8px 0 0;
            font-size: 20px;
        }
        
        .users-table-container {
            background-color: white;
            border-radius: 0 0 8px 8px;
            overflow-x: auto;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
        }
        
        thead {
            background-color: #f5f5f5;
        }
        
        th, td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #ddd;
        }
        
        th {
            font-weight: bold;
            color: #333;
        }
        
        tr:hover {
            background-color: #f9f9f9;
        }
        
        .action-buttons {
            display: flex;
            gap: 8px;
        }
        
        .btn-edit, .btn-delete {
            padding: 6px 12px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 14px;
            transition: background-color 0.3s;
        }
        
        .btn-edit {
            background-color: #25b501;
            color: white;
        }
        
        .btn-edit:hover {
            background-color: #0f3c02;
        }
        
        .btn-delete {
            background-color: #d32f2f;
            color: white;
        }
        
        .btn-delete:hover {
            background-color: #b71c1c;
        }
        
        .empty-message {
            padding: 20px;
            text-align: center;
            color: #666;
            font-style: italic;
        }
        
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0,0,0,0.5);
            overflow: auto;
        }
        
        .modal-content {
            background-color: white;
            margin: 5% auto;
            padding: 30px;
            border-radius: 8px;
            width: 90%;
            max-width: 600px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.3);
        }
        
        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }
        
        .modal-header h2 {
            margin: 0;
            color: #25b501;
        }
        
        .close {
            color: #aaa;
            font-size: 28px;
            font-weight: bold;
            cursor: pointer;
        }
        
        .close:hover {
            color: #000;
        }
        
        .form-group {
            margin-bottom: 15px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: bold;
            color: #333;
        }
        
        .form-group input {
            width: 100%;
            padding: 10px;
            border: 1px solid #ccc;
            border-radius: 4px;
            font-size: 16px;
        }
        
        .modal-actions {
            display: flex;
            gap: 10px;
            justify-content: flex-end;
            margin-top: 20px;
        }
        
        .btn-cancel, .btn-save {
            padding: 10px 20px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 16px;
        }
        
        .btn-cancel {
            background-color: #ccc;
            color: #333;
        }
        
        .btn-cancel:hover {
            background-color: #bbb;
        }
        
        .btn-save {
            background-color: #25b501;
            color: white;
        }
        
        .btn-save:hover {
            background-color: #0f3c02;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="admin-header">
            <h1>Administration - Gestion des Utilisateurs</h1>
            <div class="nav-links">
                <a href="index.html">Accueil</a>
                <a href="../api/logout.php">Déconnexion</a>
            </div>
        </div>

        <?php if (!empty($message)): ?>
            <div class="message-alert <?php echo $messageType === 'success' ? 'message-success' : 'message-error'; ?>" style="padding: 15px; margin-bottom: 20px; border-radius: 4px; background-color: <?php echo $messageType === 'success' ? '#d4edda' : '#f8d7da'; ?>; color: <?php echo $messageType === 'success' ? '#155724' : '#721c24'; ?>; border: 1px solid <?php echo $messageType === 'success' ? '#c3e6cb' : '#f5c6cb'; ?>;">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <div class="stats">
            <div class="stat-card">
                <h3>Porteurs d'Idées</h3>
                <div class="number"><?php echo count($porteurs); ?></div>
            </div>
            <div class="stat-card">
                <h3>Donateurs</h3>
                <div class="number"><?php echo count($donateurs); ?></div>
            </div>
            <div class="stat-card">
                <h3>Entreprises</h3>
                <div class="number"><?php echo count($entreprises); ?></div>
            </div>
        </div>

        <!-- Porteurs d'Idées Section -->
        <div class="users-section">
            <h2 class="section-title">Porteurs d'Idées</h2>
            <div class="users-table-container">
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Username</th>
                            <th>Nom</th>
                            <th>Prénom</th>
                            <th>Date de Naissance</th>
                            <th>Date de Création</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($porteurs)): ?>
                            <tr>
                                <td colspan="7" class="empty-message">Aucun porteur d'idées enregistré</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($porteurs as $porteur): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($porteur['id']); ?></td>
                                    <td><?php echo htmlspecialchars($porteur['username']); ?></td>
                                    <td><?php echo htmlspecialchars($porteur['nom'] ?? ''); ?></td>
                                    <td><?php echo htmlspecialchars($porteur['prenom'] ?? ''); ?></td>
                                    <td><?php echo htmlspecialchars($porteur['date_naissance'] ?? ''); ?></td>
                                    <td><?php echo htmlspecialchars($porteur['created_at'] ?? ''); ?></td>
                                    <td>
                                        <div class="action-buttons">
                                            <button class="btn-edit" onclick='editUser(<?php echo json_encode($porteur); ?>, "porteur")'>Modifier</button>
                                            <form method="POST" action="admin.php" style="display: inline;" onsubmit="return confirm('Êtes-vous sûr de vouloir supprimer cet utilisateur ?');">
                                                <input type="hidden" name="action" value="delete">
                                                <input type="hidden" name="user_type" value="porteur">
                                                <input type="hidden" name="user_id" value="<?php echo $porteur['id']; ?>">
                                                <button type="submit" class="btn-delete">Supprimer</button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Donateurs Section -->
        <div class="users-section">
            <h2 class="section-title">Donateurs</h2>
            <div class="users-table-container">
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Username</th>
                            <th>Nom</th>
                            <th>Prénom</th>
                            <th>Date de Naissance</th>
                            <th>Email</th>
                            <th>Date de Création</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($donateurs)): ?>
                            <tr>
                                <td colspan="8" class="empty-message">Aucun donateur enregistré</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($donateurs as $donateur): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($donateur['id']); ?></td>
                                    <td><?php echo htmlspecialchars($donateur['username']); ?></td>
                                    <td><?php echo htmlspecialchars($donateur['nom'] ?? ''); ?></td>
                                    <td><?php echo htmlspecialchars($donateur['prenom'] ?? ''); ?></td>
                                    <td><?php echo htmlspecialchars($donateur['date_naissance'] ?? ''); ?></td>
                                    <td><?php echo htmlspecialchars($donateur['email'] ?? ''); ?></td>
                                    <td><?php echo htmlspecialchars($donateur['created_at'] ?? ''); ?></td>
                                    <td>
                                        <div class="action-buttons">
                                            <button class="btn-edit" onclick='editUser(<?php echo json_encode($donateur); ?>, "donateur")'>Modifier</button>
                                            <form method="POST" action="admin.php" style="display: inline;" onsubmit="return confirm('Êtes-vous sûr de vouloir supprimer cet utilisateur ?');">
                                                <input type="hidden" name="action" value="delete">
                                                <input type="hidden" name="user_type" value="donateur">
                                                <input type="hidden" name="user_id" value="<?php echo $donateur['id']; ?>">
                                                <button type="submit" class="btn-delete">Supprimer</button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Entreprises Section -->
        <div class="users-section">
            <h2 class="section-title">Entreprises</h2>
            <div class="users-table-container">
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Username</th>
                            <th>Nom d'Entreprise</th>
                            <th>Lieu</th>
                            <th>Domaine</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($entreprises)): ?>
                            <tr>
                                <td colspan="6" class="empty-message">Aucune entreprise enregistrée</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($entreprises as $entreprise): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($entreprise['id']); ?></td>
                                    <td><?php echo htmlspecialchars($entreprise['username']); ?></td>
                                    <td><?php echo htmlspecialchars($entreprise['nom_entreprise'] ?? ''); ?></td>
                                    <td><?php echo htmlspecialchars($entreprise['lieu'] ?? ''); ?></td>
                                    <td><?php echo htmlspecialchars($entreprise['domaine'] ?? ''); ?></td>
                                    <td>
                                        <div class="action-buttons">
                                            <button class="btn-edit" onclick='editUser(<?php echo json_encode($entreprise); ?>, "entreprise")'>Modifier</button>
                                            <form method="POST" action="admin.php" style="display: inline;" onsubmit="return confirm('Êtes-vous sûr de vouloir supprimer cet utilisateur ?');">
                                                <input type="hidden" name="action" value="delete">
                                                <input type="hidden" name="user_type" value="entreprise">
                                                <input type="hidden" name="user_id" value="<?php echo $entreprise['id']; ?>">
                                                <button type="submit" class="btn-delete">Supprimer</button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Edit Modal -->
    <div id="editModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>Modifier l'utilisateur</h2>
                <span class="close" onclick="closeModal()">&times;</span>
            </div>
            <form id="editForm" method="POST" action="admin.php" onsubmit="closeModal();">
                <input type="hidden" name="action" value="update">
                <input type="hidden" id="user-type" name="user_type">
                <input type="hidden" id="user-id" name="user_id">
                
                <div class="form-group">
                    <label for="username">Username:</label>
                    <input type="text" id="username" name="username" required>
                </div>

                <div id="porteur-donateur-fields" style="display: none;">
                    <div class="form-group">
                        <label for="nom">Nom:</label>
                        <input type="text" id="nom" name="nom">
                    </div>
                    <div class="form-group">
                        <label for="prenom">Prénom:</label>
                        <input type="text" id="prenom" name="prenom">
                    </div>
                    <div class="form-group">
                        <label for="date_naissance">Date de Naissance:</label>
                        <input type="date" id="date_naissance" name="date_naissance">
                    </div>
                </div>

                <div id="donateur-email" style="display: none;">
                    <div class="form-group">
                        <label for="email">Email:</label>
                        <input type="email" id="email" name="email">
                    </div>
                </div>

                <div id="entreprise-fields" style="display: none;">
                    <div class="form-group">
                        <label for="nom_entreprise">Nom d'Entreprise:</label>
                        <input type="text" id="nom_entreprise" name="nom_entreprise">
                    </div>
                    <div class="form-group">
                        <label for="lieu">Lieu:</label>
                        <input type="text" id="lieu" name="lieu">
                    </div>
                    <div class="form-group">
                        <label for="domaine">Domaine:</label>
                        <input type="text" id="domaine" name="domaine">
                    </div>
                </div>

                <div class="form-group">
                    <label for="password">Nouveau Mot de Passe (laisser vide pour ne pas changer):</label>
                    <input type="password" id="password" name="password" minlength="8">
                </div>

                <div class="modal-actions">
                    <button type="button" class="btn-cancel" onclick="closeModal()">Annuler</button>
                    <button type="submit" class="btn-save">Enregistrer</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function editUser(user, userType) {
            document.getElementById('user-type').value = userType;
            document.getElementById('user-id').value = user.id;
            document.getElementById('username').value = user.username;
            document.getElementById('password').value = '';
            
            document.getElementById('porteur-donateur-fields').style.display = 'none';
            document.getElementById('donateur-email').style.display = 'none';
            document.getElementById('entreprise-fields').style.display = 'none';
            
            if (userType === 'porteur') {
                document.getElementById('porteur-donateur-fields').style.display = 'block';
                document.getElementById('nom').value = user.nom || '';
                document.getElementById('prenom').value = user.prenom || '';
                document.getElementById('date_naissance').value = user.date_naissance || '';
            } else if (userType === 'donateur') {
                document.getElementById('porteur-donateur-fields').style.display = 'block';
                document.getElementById('donateur-email').style.display = 'block';
                document.getElementById('nom').value = user.nom || '';
                document.getElementById('prenom').value = user.prenom || '';
                document.getElementById('date_naissance').value = user.date_naissance || '';
                document.getElementById('email').value = user.email || '';
            } else if (userType === 'entreprise') {
                document.getElementById('entreprise-fields').style.display = 'block';
                document.getElementById('nom_entreprise').value = user.nom_entreprise || '';
                document.getElementById('lieu').value = user.lieu || '';
                document.getElementById('domaine').value = user.domaine || '';
            }
            
            document.getElementById('editModal').style.display = 'block';
        }

        function closeModal() {
            document.getElementById('editModal').style.display = 'none';
        }

        // Close modal when clicking outside
        window.onclick = function(event) {
            const modal = document.getElementById('editModal');
            if (event.target === modal) {
                closeModal();
            }
        };
    </script>
</body>
</html>