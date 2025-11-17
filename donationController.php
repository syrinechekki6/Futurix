<?php
require __DIR__ . "/../model/config.php";
require __DIR__ . "/../model/donation.php";

class DonationController{

    public function getAllDonations(){
        // Use UNIX_TIMESTAMP so clients receive a numeric seconds value (we multiply by 1000 later)
        $sql = "SELECT id, projet_id, type_monnaie, montant, UNIX_TIMESTAMP(date_ajout) AS date_ajout FROM quantite ORDER BY date_ajout DESC";
        $db = config::getConnexion();
        try{
            $query = $db->prepare($sql);
            $query->execute();
            return $query->fetchAll();
        }
        catch(Exception $e){
            return [];
        }
    }

    public function getDonationById($id){
        $sql = "SELECT id, projet_id, type_monnaie, montant, UNIX_TIMESTAMP(date_ajout) AS date_ajout FROM quantite WHERE id = :id";
        $db = config::getConnexion();
        try{
            $query = $db->prepare($sql);
            $query->execute(['id' => $id]);
            return $query->fetch();
        }catch(Exception $e){
            return null;
        }
    }

    public function addDonation(Donation $donation){
        // date_ajout column is TIMESTAMP in the DB; use FROM_UNIXTIME to convert seconds -> timestamp
        $sql = "INSERT INTO quantite (projet_id, type_monnaie, montant, date_ajout) VALUES (:projet_id, :type_monnaie, :montant, FROM_UNIXTIME(:date_ajout))";
        $db = config::getConnexion();
        try{
            $query = $db->prepare($sql);
            $params = [
                // normalize projet_id: if not provided use 0 (table currently requires NOT NULL)
                'projet_id' => ($donation->getProjetId() === null || $donation->getProjetId() === '') ? 0 : intval($donation->getProjetId()),
                'type_monnaie' => $donation->getTypeMonnaie(),
                'montant' => $donation->getMontant(),
                // controller expects seconds; ensure we pass seconds (not ms)
                'date_ajout' => (int)$donation->getDateAjout()
            ];
            $query->execute($params);
            // Some PDO drivers may return 0 for rowCount on INSERT even when successful.
            // Use lastInsertId() when available; otherwise return true to indicate success.
            $lastId = $db->lastInsertId();
            if ($lastId && $lastId !== '0') {
                return $lastId;
            }
            return true;
        }catch(Exception $e){
            return false;
        }
    }

    public function updateDonation(Donation $donation, $id){
        $sql = "UPDATE quantite SET projet_id = :projet_id, type_monnaie = :type_monnaie, montant = :montant, date_ajout = :date_ajout WHERE id = :id";
        $db = config::getConnexion();
        try{
            $query = $db->prepare($sql);
            $query->execute([
                'id' => $id,
                'projet_id' => $donation->getProjetId(),
                'type_monnaie' => $donation->getTypeMonnaie(),
                'montant' => $donation->getMontant(),
                'date_ajout' => $donation->getDateAjout()
            ]);
            return $query->rowCount();
        }catch(Exception $e){
            return false;
        }
    }

    public function deleteDonation($id){
        $sql = "DELETE FROM quantite WHERE id = :id";
        $db = config::getConnexion();
        try{
            $query = $db->prepare($sql);
            $query->execute(['id' => $id]);
            return true;
        }catch(Exception $e){
            return false;
        }
    }

    // Helper: assign project
    public function assignToProject($donationId, $projectId){
        $sql = "UPDATE quantite SET projet_id = :projet_id WHERE id = :id";
        $db = config::getConnexion();
        try{
            $query = $db->prepare($sql);
            $query->execute(['projet_id' => $projectId, 'id' => $donationId]);
            return $query->rowCount();
        }catch(Exception $e){
            return false;
        }
    }
}

?>

<?php
// Simple CRUD handlers (same style as companiesController.php)
// This section implements minimal POST handling to add donations from a form
// and GET actions to return JSON for the backoffice.

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['amount'])) {
    // handle donation submission from front office form
    try {
        $don = new Donation();
        $don->setProjetId($_POST['projectId'] ?? null);
        $don->setTypeMonnaie($_POST['type'] ?? 'one-time');
        $don->setMontant(floatval($_POST['amount']));
        // date_ajout stored as UNIX timestamp (seconds)
        $don->setDateAjout(isset($_POST['date']) ? intval($_POST['date']/1000) : time());

        $ctrl = new DonationController();
        $res = $ctrl->addDonation($don);
        // Redirect back to a simple confirmation page or front page (adjust as needed)
        if ($res !== false) {
            header('Location: ../views/frontoffice/donate.html?success=1');
            exit;
        } else {
            header('Location: ../views/frontoffice/donate.html?error=1');
            exit;
        }
    } catch (Exception $e) {
        header('Location: ../views/frontoffice/donate.html?error=1');
        exit;
    }
}

// GET actions for admin/backoffice
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['action'])) {
    $ctrl = new DonationController();
    $action = $_GET['action'];
    $id = $_GET['id'] ?? null;

    if ($action === 'data') {
        // Return an HTML fragment (table rows) — no JSON ever.
        $rows = $ctrl->getAllDonations();
        $html = '';
        foreach ($rows as $r) {
            $id = htmlspecialchars($r['id']);
            $amount = isset($r['montant']) ? (float)$r['montant'] : 0;
            $type = htmlspecialchars($r['type_monnaie'] ?? ($r['type_monnae'] ?? 'one-time'));
            $proj = htmlspecialchars($r['projet_id'] ?? '');
            $date_ms = isset($r['date_ajout']) ? ((int)$r['date_ajout'] * 1000) : (time()*1000);
            $origin = '';
            $status = 'Disponible';

            $html .= "<tr data-id=\"{$id}\" data-amount=\"{$amount}\" data-type=\"{$type}\" data-origin=\"{$origin}\" data-projectid=\"{$proj}\" data-date=\"{$date_ms}\" data-status=\"{$status}\">";
            $html .= "<td style=\"border:1px solid rgba(255,255,255,0.05);padding:8px;\">{$id}</td>";
            $html .= "<td style=\"border:1px solid rgba(255,255,255,0.05);padding:8px;\">€ " . number_format($amount,2) . "</td>";
            $html .= "<td style=\"border:1px solid rgba(255,255,255,0.05);padding:8px;\">{$type}</td>";
            $html .= "<td style=\"border:1px solid rgba(255,255,255,0.05);padding:8px;\">{$origin}</td>";
            $html .= "<td style=\"border:1px solid rgba(255,255,255,0.05);padding:8px;\">{$proj}</td>";
            $html .= "<td style=\"border:1px solid rgba(255,255,255,0.05);padding:8px;\">" . date('Y-m-d H:i:s', intval($date_ms/1000)) . "</td>";
            $html .= "<td style=\"border:1px solid rgba(255,255,255,0.05);padding:8px;\">{$status}</td>";
            $html .= "<td style=\"border:1px solid rgba(255,255,255,0.05);padding:8px;\">";
            $html .= "<button data-id=\"{$id}\" class=\"approveBtn\" style=\"margin-right:6px;padding:6px;border-radius:6px;background:rgba(0,200,120,0.12);border:1px solid rgba(0,200,120,0.18);\">Approuver</button>";
            $html .= "<button data-id=\"{$id}\" class=\"delBtn\" style=\"padding:6px;border-radius:6px;background:rgba(255,0,80,0.06);border:1px solid rgba(255,0,80,0.12);\">Suppr</button>";
            $html .= "</td></tr>";
        }
        header('Content-Type: text/html; charset=utf-8');
        echo $html;
        exit;
    }

    if ($action === 'delete' && $id) {
        $ctrl->deleteDonation($id);
        header('Location: ../views/backoffice/donations.html?success=deleted');
        exit;
    }

    if ($action === 'assign' && $id && isset($_GET['projectId'])) {
        $ctrl->assignToProject($id, $_GET['projectId']);
        header('Location: ../views/backoffice/donations.html?success=assigned');
        exit;
    }
}
