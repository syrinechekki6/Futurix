<?php
include '../../controller/EquipementE.php';

if (isset($_GET['id']) && !empty($_GET['id'])) {

    $id_equipement = $_GET['id'];
    $equipementE = new EquipementE();

    if ($equipementE->deleteEquipement($id_equipement)) {
        header('Location: listequipement.php');
        exit();
    } else {
        echo 'Erreur lors de la suppression de l\'équipement. L\'équipement avec ID ' . htmlspecialchars($id_equipement) . ' n\'a pas été trouvé ou une erreur SQL s\'est produite.';
    }

} else {
    echo 'ID invalide spécifié pour la suppression.';
}
?>
