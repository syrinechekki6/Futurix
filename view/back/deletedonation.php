<?php
include '../../controller/DonationD.php';

if (isset($_GET['id']) && !empty($_GET['id'])) {

    $id_donation = $_GET['id'];
    $donationD = new DonationD();

    // Appel de la méthode pour supprimer le don
    if ($donationD->deleteDonation($id_donation)) {
        // Redirection vers la liste des donations
        header('Location: listdonation.php');
        exit();
    } else {
        echo 'Erreur lors de la suppression du don. Le don avec ID ' . htmlspecialchars($id_donation) . ' n\'a pas été trouvé ou une erreur SQL s\'est produite.';
    }

} else {
    echo 'ID invalide spécifié pour la suppression.';
}
?>

