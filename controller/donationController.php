<?php
require __DIR__ . "/../model/config.php";
require __DIR__ . "/../model/donation.php";

class DonationController{

    // Helper to choose theeee correct table name. Prefer `quantite`, fallback to `donation` if present.
    private function getTableName(){
        // Always operate primarily on the `donation` table for CRUD operations.
        // The `equipement` table is a separate child table (one-to-many) and will
        // be handled explicitly when needed.
        return 'donation';
    }

    // Return exact column mapping for the donation table
    // Database schema: nom, id_don, montant, date_don, projet_id
    private function getColumnMap(string $table){
        return [
            'id' => 'id_don',
            'projet' => 'projet_id',
            'montant' => 'montant',
            'date' => 'date_don',
            'type' => 'type_monnaie',  // This column doesn't exist in the actual table
            'nom' => 'nom',
            'status' => 'status'  // This column doesn't exist in the actual table
        ];
    }

    public function getAllDonations(){
        $db = config::getConnexion();
        $sql = "SELECT id_don AS id, projet_id, montant, UNIX_TIMESTAMP(date_don) AS date_ajout, nom AS origin 
                FROM donation 
                ORDER BY date_don DESC";
        try{
            $query = $db->prepare($sql);
            $query->execute();
            return $query->fetchAll();
        }
        catch(Exception $e){
            return [];
        }
    }

    /**
     * Get donations with project totals (left join against aggregated quantite totals)
     * Returns an array of rows with keys: donation_id, projet_id, montant, date_ajout, projet_total
     */
    public function getDonationsWithProjectTotals($offset = 0, $count = 25){
        $db = config::getConnexion();
        try{
            // Aggregate equipment quantities per project by joining donation -> equipement
            $sql = "SELECT d.id_don AS donation_id, d.projet_id, d.montant, UNIX_TIMESTAMP(d.date_don) AS date_ajout, COALESCE(q.projet_total,0) AS projet_total
                    FROM donation d
                    LEFT JOIN (
                      SELECT d2.projet_id, SUM(e.quantite) AS projet_total
                      FROM donation d2
                      JOIN equipement e ON e.id_don = d2.id_don
                      GROUP BY d2.projet_id
                    ) q ON q.projet_id = d.projet_id
                    ORDER BY d.date_don DESC
                    LIMIT :offset, :count";
            $stmt = $db->prepare($sql);
            $stmt->bindValue(':offset', (int)$offset, PDO::PARAM_INT);
            $stmt->bindValue(':count', (int)$count, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        }catch(Exception $e){
            return [];
        }
    }

    /**
     * Insert a row into `equipement` linking to a donation.
     * Returns last insert id or false on failure.
     */
    public function addEquipement(int $donationId, string $materiel, int $quantite = 1, string $description = ''){
        $db = config::getConnexion();
        try{
            $sql = "INSERT INTO equipement (id_don, materiel, quantite, description) VALUES (:id_don, :materiel, :quantite, :description)";
            $stmt = $db->prepare($sql);
            $stmt->execute([
                'id_don' => $donationId,
                'materiel' => $materiel,
                'quantite' => $quantite,
                'description' => $description
            ]);
            return $db->lastInsertId();
        }catch(Exception $e){
            try{ $logDir = __DIR__ . '/../logs'; if(!is_dir($logDir)) @mkdir($logDir,0755,true); $msg = date('c') . " addEquipement error: " . $e->getMessage() . " | params: " . json_encode(func_get_args()) . PHP_EOL; file_put_contents($logDir . '/controller_error.log', $msg, FILE_APPEND); }catch(Exception $_){}
            return false;
        }
    }

    public function getDonationById($id){
        $db = config::getConnexion();
        $sql = "SELECT id_don AS id, projet_id, montant, UNIX_TIMESTAMP(date_don) AS date_ajout, nom AS origin 
                FROM donation 
                WHERE id_don = :id";
        try{
            $query = $db->prepare($sql);
            $query->execute(['id' => $id]);
            return $query->fetch();
        }catch(Exception $e){
            return null;
        }
    }

    public function addDonation(Donation $donation){
        $db = config::getConnexion();
        // Insert into exact database schema: nom, id_don, montant, date_don, projet_id
        // Note: id_don is AUTO_INCREMENT, so we don't insert it
        $sql = "INSERT INTO donation (nom, montant, date_don, projet_id) 
                VALUES (:nom, :montant, FROM_UNIXTIME(:date_don), :projet_id)";
        
        $params = [
            'nom' => $donation->getNom(),
            'montant' => $donation->getMontant(),
            'date_don' => $donation->getDateDon(),
            'projet_id' => $donation->getProjetId()
        ];
        
        try{
            $query = $db->prepare($sql);
            $query->execute($params);
            $lastId = $db->lastInsertId();
            
            if ($lastId && $lastId !== '0') {
                return (int)$lastId;
            }
            return false;
        }catch(PDOException $e){
            // log detailed error for debugging
            try{
                $logDir = __DIR__ . '/../logs'; 
                if(!is_dir($logDir)) @mkdir($logDir,0755,true);
                $msg = date('c') . " addDonation error: " . $e->getMessage() . " | SQL: " . $sql . " | params: " . json_encode($params) . PHP_EOL;
                file_put_contents($logDir . '/controller_error.log', $msg, FILE_APPEND);
            }catch(Exception $_){}
            return false;
        }
    }

    public function updateDonation(Donation $donation, $id){
        $db = config::getConnexion();
        $sql = "UPDATE donation 
                SET nom = :nom, montant = :montant, date_don = FROM_UNIXTIME(:date_don), projet_id = :projet_id 
                WHERE id_don = :id";
        
        $params = [
            'nom' => $donation->getNom(),
            'montant' => $donation->getMontant(),
            'date_don' => $donation->getDateDon(),
            'projet_id' => $donation->getProjetId(),
            'id' => $id
        ];
        
        try{
            $query = $db->prepare($sql);
            $query->execute($params);
            return $query->rowCount();
        }catch(Exception $e){
            return false;
        }
    }

    public function deleteDonation($id){
        $db = config::getConnexion();
        $sql = "DELETE FROM donation WHERE id_don = :id";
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
        $db = config::getConnexion();
        try{
            $sql = "UPDATE donation SET projet_id = :projet_id WHERE id_don = :id";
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
    // Log raw POST for debugging
    try { $logDir = __DIR__ . '/../logs'; if(!is_dir($logDir)) @mkdir($logDir,0755,true); file_put_contents($logDir . '/controller_post_debug.log', date('c') . " POST:" . json_encode($_POST) . PHP_EOL, FILE_APPEND); }catch(Exception $_){}
    try {
        $don = new Donation();
        $don->setProjetId($_POST['projectId'] ?? null);
        $don->setTypeMonnaie($_POST['type'] ?? 'one-time');
        $don->setMontant(floatval($_POST['amount']));
        $don->setNom($_POST['origin'] ?? ''); // Set donor name/email
        // date_don stored as UNIX timestamp (seconds)
        $don->setDateDon(isset($_POST['date']) ? intval($_POST['date']/1000) : time());

        $ctrl = new DonationController();
        $res = $ctrl->addDonation($don);
        try{ $logDir = __DIR__ . '/../logs'; if(!is_dir($logDir)) @mkdir($logDir,0755,true); file_put_contents($logDir . '/controller_post_debug.log', date('c') . " addDonation result: " . json_encode($res) . PHP_EOL, FILE_APPEND); }catch(Exception $_){}
        // Redirect back to a simple confirmation page or front page (adjust as needed)
        if ($res !== false) {
            // If the form submitted equipment information (materiel), insert it into equipement table
            if (!empty($_POST['materiel'])) {
                $materiel = trim($_POST['materiel']);
                $quantite = isset($_POST['equip_quantite']) ? intval($_POST['equip_quantite']) : 1;
                $description = isset($_POST['equip_description']) ? trim($_POST['equip_description']) : '';
                // Only add equipment if we have a numeric donation id
                if (is_numeric($res) && (int)$res > 0) {
                    $ctrl->addEquipement((int)$res, $materiel, $quantite, $description);
                } else {
                    try{ $logDir = __DIR__ . '/../logs'; if(!is_dir($logDir)) @mkdir($logDir,0755,true); file_put_contents($logDir . '/controller_post_debug.log', date('c') . " addEquipement skipped because donation id invalid: " . json_encode($res) . PHP_EOL, FILE_APPEND); }catch(Exception $_){}
                }
            }
            header('Location: ../views/frontoffice/donate.html?success=1');
            exit;
        } else {
            // log POST payload for debugging
            try{ $logDir = __DIR__ . '/../logs'; if(!is_dir($logDir)) @mkdir($logDir,0755,true); file_put_contents($logDir . '/controller_error.log', date('c') . " addDonation returned false. POST: " . json_encode($_POST) . PHP_EOL, FILE_APPEND); }catch(Exception $_){}
            header('Location: ../views/frontoffice/donate.html?error=1&msg=' . urlencode('insert returned false'));
            exit;
        }
    } catch (Exception $e) {
        // Return an error redirect with a short message so we can debug on the client
        $err = substr($e->getMessage(), 0, 200); // keep it short
        try{ $logDir = __DIR__ . '/../logs'; if(!is_dir($logDir)) @mkdir($logDir,0755,true); file_put_contents($logDir . '/controller_error.log', date('c') . " addDonation exception: " . $e->getMessage() . " POST: " . json_encode($_POST) . PHP_EOL, FILE_APPEND); }catch(Exception $_){}
        header('Location: ../views/frontoffice/donate.html?error=1&msg=' . urlencode($err));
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
