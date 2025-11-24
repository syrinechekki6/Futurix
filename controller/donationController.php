<?php
require __DIR__ . "/../model/config.php";
require __DIR__ . "/../model/donation.php";

class DonationController{

    // Helper to choose theeee correct table name. Prefer `quantite`, fallback to `donation` if present.
    private function getTableName(){
        $db = config::getConnexion();
        try{
            $check = $db->prepare("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name IN ('quantite','donation')");
            $check->execute();
            // If quantite exists prefer it; query information_schema for exact presence
            $q = $db->prepare("SELECT table_name FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name IN ('quantite','donation') ORDER BY FIELD(table_name,'quantite','donation') LIMIT 1");
            $q->execute();
            $t = $q->fetchColumn();
            if($t) return $t;
        }catch(Exception $e){ }
        // default
        return 'quantite';
    }

    // Detect columns present in the table and return a mapping to standard aliases
    private function getColumnMap(string $table){
        $db = config::getConnexion();
        $map = [
            'id' => 'id',
            'projet_id' => 'projet_id',
            'montant' => 'montant',
            'date' => 'date_ajout',
            'type' => 'type_monnaie',
            'origin' => 'origin',
            'status' => 'status'
        ];
        try{
            $q = $db->prepare("SELECT column_name FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = :table");
            $q->execute(['table' => $table]);
            $cols = $q->fetchAll(PDO::FETCH_COLUMN);
            // normalize availability
            $idCol = in_array('id', $cols) ? 'id' : (in_array('id_don', $cols) ? 'id_don' : (in_array('id_don', $cols) ? 'id_don' : 'id'));
            $projCol = in_array('projet_id', $cols) ? 'projet_id' : (in_array('id_project', $cols) ? 'id_project' : (in_array('id_project', $cols) ? 'id_project' : 'projet_id'));
            $montantCol = in_array('montant', $cols) ? 'montant' : (in_array('total', $cols) ? 'total' : (in_array('amount', $cols) ? 'amount' : 'montant'));
            $dateCol = in_array('date_ajout', $cols) ? 'date_ajout' : (in_array('date_don', $cols) ? 'date_don' : (in_array('date', $cols) ? 'date' : null));
            $typeCol = in_array('type_monnaie', $cols) ? 'type_monnaie' : (in_array('type', $cols) ? 'type' : null);
            $originCol = in_array('nom', $cols) ? 'nom' : (in_array('origin', $cols) ? 'origin' : null);
            $statusCol = in_array('status', $cols) ? 'status' : (in_array('statut', $cols) ? 'statut' : null);

            return [
                'id' => $idCol,
                'projet' => $projCol,
                'montant' => $montantCol,
                'date' => $dateCol,
                'type' => $typeCol,
                'origin' => $originCol,
                'status' => $statusCol,
                'columns' => $cols
            ];
        }catch(Exception $e){
            // fallback to defaults
            return [
                'id' => 'id', 'projet' => 'projet_id', 'montant' => 'montant', 'date' => null, 'type' => 'type_monnaie', 'origin' => null, 'status' => null, 'columns' => []
            ];
        }
    }

    public function getAllDonations(){
        // Use UNIX_TIMESTAMP so clients receive a numeric seconds value (we multiply by 1000 later)
        $table = $this->getTableName();
        $map = $this->getColumnMap($table);
        // Build select with aliases so rest of code can use fixed keys
        $select = [];
        $select[] = "`{$map['id']}` AS id";
        $select[] = ($map['projet'] ? "`{$map['projet']}` AS projet_id" : "NULL AS projet_id");
        $select[] = ($map['type'] ? "`{$map['type']}` AS type_monnaie" : "NULL AS type_monnaie");
        $select[] = "`{$map['montant']}` AS montant";
        $select[] = ($map['date'] ? "UNIX_TIMESTAMP(`{$map['date']}`) AS date_ajout" : "UNIX_TIMESTAMP(NOW()) AS date_ajout");
        $select[] = ($map['origin'] ? "`{$map['origin']}` AS origin" : "NULL AS origin");
        $select[] = ($map['status'] ? "`{$map['status']}` AS status" : "NULL AS status");
        $orderBy = $map['date'] ?? $map['id'];
        if(is_array($map['columns']) && !in_array($orderBy, $map['columns'])){ $orderBy = $map['id']; }
        $sql = "SELECT " . implode(', ', $select) . " FROM {$table} ORDER BY `{$orderBy}` DESC";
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
        $table = $this->getTableName();
        $map = $this->getColumnMap($table);
        $select = [];
        $select[] = "`{$map['id']}` AS id";
        $select[] = ($map['projet'] ? "`{$map['projet']}` AS projet_id" : "NULL AS projet_id");
        $select[] = ($map['type'] ? "`{$map['type']}` AS type_monnaie" : "NULL AS type_monnaie");
        $select[] = "`{$map['montant']}` AS montant";
        $select[] = ($map['date'] ? "UNIX_TIMESTAMP(`{$map['date']}`) AS date_ajout" : "UNIX_TIMESTAMP(NOW()) AS date_ajout");
        $select[] = ($map['origin'] ? "`{$map['origin']}` AS origin" : "NULL AS origin");
        $select[] = ($map['status'] ? "`{$map['status']}` AS status" : "NULL AS status");
        $sql = "SELECT " . implode(', ', $select) . " FROM {$table} WHERE `{$map['id']}` = :id";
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
        $table = $this->getTableName();
        $map = $this->getColumnMap($table);
        $db = config::getConnexion();
        // Build insert dynamically based on available columns
        $cols = [];
        $placeholders = [];
        $params = [];
            // project
            if(!empty($map['projet']) && in_array($map['projet'], $map['columns'])){ $cols[] = "`{$map['projet']}`"; $placeholders[] = ':projet_id'; $params['projet_id'] = ($donation->getProjetId() === null || $donation->getProjetId() === '') ? 0 : intval($donation->getProjetId()); }
            // type
            if(!empty($map['type']) && in_array($map['type'], $map['columns'])){ $cols[] = "`{$map['type']}`"; $placeholders[] = ':type_monnaie'; $params['type_monnaie'] = $donation->getTypeMonnaie(); }
            // montant (required) - ensure actual column exists
            if(!in_array($map['montant'], $map['columns'])){ // fallback: try common names
                if(in_array('total', $map['columns'])) $map['montant'] = 'total';
                elseif(in_array('montant', $map['columns'])) $map['montant'] = 'montant';
                elseif(in_array('amount', $map['columns'])) $map['montant'] = 'amount';
            }
            $cols[] = "`{$map['montant']}`"; $placeholders[] = ':montant'; $params['montant'] = $donation->getMontant();
            // date
            if(!empty($map['date']) && in_array($map['date'], $map['columns'])){ $cols[] = "`{$map['date']}`"; $placeholders[] = "FROM_UNIXTIME(:date_ajout)"; $params['date_ajout'] = (int)$donation->getDateAjout(); }

        $sql = "INSERT INTO {$table} (" . implode(', ', $cols) . ") VALUES (" . implode(', ', $placeholders) . ")";
        $query = $db->prepare($sql);
        try{
            $query->execute($params);
        }catch(PDOException $e){
            // log detailed error for debugging
            try{
                $logDir = __DIR__ . '/../logs'; if(!is_dir($logDir)) @mkdir($logDir,0755,true);
                $msg = date('c') . " addDonation error: " . $e->getMessage() . " | SQL: " . $sql . " | params: " . json_encode($params) . PHP_EOL;
                file_put_contents($logDir . '/controller_error.log', $msg, FILE_APPEND);
            }catch(Exception $_){}
            return false;
        }

        // If there is an alternate table (the other of quantite/donation), attempt to mirror the insert there too.
        try{
            $altTable = ($table === 'quantite') ? 'donation' : 'quantite';
            $chk = $db->prepare("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = :t");
            $chk->execute(['t' => $altTable]);
            if($chk->fetchColumn()){
                $altMap = $this->getColumnMap($altTable);
                $colsAlt = [];
                $placeholdersAlt = [];
                $paramsAlt = [];
                if(!empty($altMap['projet']) && in_array($altMap['projet'], $altMap['columns'])){ $colsAlt[] = "`{$altMap['projet']}`"; $placeholdersAlt[] = ':projet_id'; $paramsAlt['projet_id'] = ($donation->getProjetId() === null || $donation->getProjetId() === '') ? 0 : intval($donation->getProjetId()); }
                if(!empty($altMap['type']) && in_array($altMap['type'], $altMap['columns'])){ $colsAlt[] = "`{$altMap['type']}`"; $placeholdersAlt[] = ':type_monnaie'; $paramsAlt['type_monnaie'] = $donation->getTypeMonnaie(); }
                if(!in_array($altMap['montant'], $altMap['columns'])){ if(in_array('total', $altMap['columns'])) $altMap['montant'] = 'total'; elseif(in_array('montant', $altMap['columns'])) $altMap['montant'] = 'montant'; elseif(in_array('amount', $altMap['columns'])) $altMap['montant'] = 'amount'; }
                if(in_array($altMap['montant'], $altMap['columns'])){ $colsAlt[] = "`{$altMap['montant']}`"; $placeholdersAlt[] = ':montant'; $paramsAlt['montant'] = $donation->getMontant(); }
                if(!empty($altMap['date']) && in_array($altMap['date'], $altMap['columns'])){ $colsAlt[] = "`{$altMap['date']}`"; $placeholdersAlt[] = "FROM_UNIXTIME(:date_ajout)"; $paramsAlt['date_ajout'] = (int)$donation->getDateAjout(); }
                if(count($colsAlt) > 0){
                    $sqlAlt = "INSERT INTO {$altTable} (" . implode(', ', $colsAlt) . ") VALUES (" . implode(', ', $placeholdersAlt) . ")";
                    $qAlt = $db->prepare($sqlAlt);
                    try{ $qAlt->execute($paramsAlt); }catch(PDOException $e){
                        try{ $logDir = __DIR__ . '/../logs'; if(!is_dir($logDir)) @mkdir($logDir,0755,true); $msg = date('c') . " mirror addDonation error (".$altTable.") : " . $e->getMessage() . " | SQL: " . $sqlAlt . " | params: " . json_encode($paramsAlt) . PHP_EOL; file_put_contents($logDir . '/controller_error.log', $msg, FILE_APPEND); }catch(Exception $_){}
                    }
                }
            }
        }catch(Exception $e){ /* ignore mirror failures */ }
        // Some PDO drivers may return 0 for rowCount on INSERT even when successful.
        // Use lastInsertId() when available; otherwise return true to indicate success.
        $lastId = $db->lastInsertId();
        if ($lastId && $lastId !== '0') {
            return $lastId;
        }
        return true;
    }

    public function updateDonation(Donation $donation, $id){
        $table = $this->getTableName();
        $map = $this->getColumnMap($table);
        // build update dynamically
        $sets = [];
        $params = ['id'=>$id];
        if($map['projet']){ $sets[] = "`{$map['projet']}` = :projet_id"; $params['projet_id'] = $donation->getProjetId(); }
        if($map['type']){ $sets[] = "`{$map['type']}` = :type_monnaie"; $params['type_monnaie'] = $donation->getTypeMonnaie(); }
        $sets[] = "`{$map['montant']}` = :montant"; $params['montant'] = $donation->getMontant();
        if($map['date']){ $sets[] = "`{$map['date']}` = :date_ajout"; $params['date_ajout'] = $donation->getDateAjout(); }
        $sql = "UPDATE {$table} SET " . implode(', ', $sets) . " WHERE `{$map['id']}` = :id";
        $db = config::getConnexion();
        try{
            $query = $db->prepare($sql);
            $query->execute($params);
            return $query->rowCount();
        }catch(Exception $e){
            return false;
        }
    }

    public function deleteDonation($id){
        $table = $this->getTableName();
        $map = $this->getColumnMap($table);
        $idCol = $map['id'];
        $sql = "DELETE FROM {$table} WHERE `{$idCol}` = :id";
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
        $db = config::getConnexion();
        try{
            // Check if the `status` column exists in the chosen table; if so, update status to 'Approuvé' when assigning.
            $table = $this->getTableName();
            $map = $this->getColumnMap($table);
            $idCol = $map['id'];
            // Check if the `status` column exists in the chosen table; if so, update status to 'Approuvé' when assigning.
            $check = $db->prepare("SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = :table AND column_name = :statuscol");
            $statusColName = $map['status'] ?? null;
            $check->execute(['table'=>$table, 'statuscol' => $statusColName ?? 'status']);
            $hasStatus = (bool)$check->fetchColumn();

            if ($hasStatus && $statusColName) {
                $sql = "UPDATE {$table} SET `{$map['projet']}` = :projet_id, `{$statusColName}` = 'Approuvé' WHERE `{$idCol}` = :id";
            } else {
                $sql = "UPDATE {$table} SET `{$map['projet']}` = :projet_id WHERE `{$idCol}` = :id";
            }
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
