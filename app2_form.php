<?php
// -------------------------------------------------------------------
// A. ENDPOINT API POUR L'APPLICATION 1 (JSON)
// -------------------------------------------------------------------
if (isset($_GET['action']) && $_GET['action'] === 'api_get_stages') {
    header('Content-Type: application/json; charset=utf-8');
    try {
        $pdo = new PDO('mysql:host=localhost;dbname=gestion_stages;charset=utf8', 'root', '', [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
        ]);
        $sql = "SELECT s.id_stage, s.sujet, s.date_debut, s.date_fin, s.etudiant_nom,
                       ent.nom_entreprise, 
                       CONCAT(enc.nom, ' ', enc.prenom) AS nom_encadreur, 
                       ev.note, ev.commentaire 
                FROM stage s
                JOIN entreprise ent ON s.id_entreprise = ent.id_entreprise
                JOIN encadreur enc ON s.id_encadreur = enc.id_encadreur
                LEFT JOIN evaluation ev ON s.id_stage = ev.id_stage
                ORDER BY s.id_stage DESC";
        $stmt = $pdo->query($sql);
        echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(["status" => "error", "message" => $e->getMessage()]);
    }
    exit;
}

// -------------------------------------------------------------------
// B. RÉCUPÉRATION DES ÉTUDIANTS DE L'APP 1 VIA API HTTP (JSON)
// -------------------------------------------------------------------
$etudiants_app1 = [];
$url_api_app1 = "http://localhost/GestionUniversitaire/app1_form.php?action=api_get_etudiants";

$ch = curl_init($url_api_app1);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_TIMEOUT, 3);
$response = curl_exec($ch);
curl_close($ch);

if ($response) {
    $decoded = json_decode($response, true);
    if (is_array($decoded)) {
        $etudiants_app1 = $decoded;
    }
}

// -------------------------------------------------------------------
// C. GESTION DU FORMULAIRE ET BASE DE DONNÉES LOCALES
// -------------------------------------------------------------------
$pdo2 = new PDO('mysql:host=localhost;dbname=gestion_stages;charset=utf8', 'root', '', [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
]);

// Vérification / Ajout de la colonne etudiant_nom si absente
try {
    $pdo2->exec("ALTER TABLE stage ADD COLUMN etudiant_nom VARCHAR(150) NULL");
} catch (PDOException $e) {
    // La colonne existe déjà
}

$message = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $sujet = trim($_POST['sujet'] ?? '');
    $date_debut = $_POST['date_debut'] ?? '';
    $date_fin = $_POST['date_fin'] ?? '';
    $etudiant_nom = trim($_POST['etudiant_nom'] ?? '');
    
    $nom_entreprise = trim($_POST['nom_entreprise'] ?? '');
    $adresse_entreprise = trim($_POST['adresse_entreprise'] ?? '');
    
    $nom_encadreur = trim($_POST['nom_encadreur'] ?? '');
    $prenom_encadreur = trim($_POST['prenom_encadreur'] ?? '');
    $email_encadreur = trim($_POST['email_encadreur'] ?? '');
    
    $note = $_POST['note'] ?? '';
    $commentaire = trim($_POST['commentaire'] ?? '');

    if (!empty($sujet) && !empty($date_debut) && !empty($date_fin) && !empty($nom_entreprise) && !empty($nom_encadreur)) {
        try {
            // Entreprise
            $stmtEnt = $pdo2->prepare("INSERT INTO entreprise (nom_entreprise, adresse) VALUES (?, ?)");
            $stmtEnt->execute([$nom_entreprise, $adresse_entreprise]);
            $id_entreprise = $pdo2->lastInsertId();

            // Encadreur
            $stmtEnc = $pdo2->prepare("INSERT INTO encadreur (nom, prenom, email) VALUES (?, ?, ?)");
            $stmtEnc->execute([$nom_encadreur, $prenom_encadreur, $email_encadreur]);
            $id_encadreur = $pdo2->lastInsertId();

            // Stage avec le nom de l'étudiant sélectionné depuis App 1
            $stmtStg = $pdo2->prepare("INSERT INTO stage (sujet, date_debut, date_fin, id_entreprise, id_encadreur, etudiant_nom) VALUES (?, ?, ?, ?, ?, ?)");
            $stmtStg->execute([$sujet, $date_debut, $date_fin, $id_entreprise, $id_encadreur, $etudiant_nom]);
            $id_stage = $pdo2->lastInsertId();

            // Évaluation
            if ($note !== '') {
                $stmtEv = $pdo2->prepare("INSERT INTO evaluation (id_stage, note, commentaire) VALUES (?, ?, ?)");
                $stmtEv->execute([$id_stage, $note, $commentaire]);
            }

            $message = "<div class='alert success'>Stage et évaluation enregistrés avec succès !</div>";
        } catch (PDOException $e) {
            $message = "<div class='alert error'>Erreur : " . htmlspecialchars($e->getMessage()) . "</div>";
        }
    } else {
        $message = "<div class='alert error'>Veuillez remplir tous les champs obligatoires.</div>";
    }
}

// Liste locale des stages
$sql_list = "SELECT s.sujet, s.date_debut, s.date_fin, s.etudiant_nom,
                    ent.nom_entreprise, 
                    CONCAT(enc.nom, ' ', enc.prenom) AS nom_encadreur, 
                    ev.note, ev.commentaire 
             FROM stage s
             JOIN entreprise ent ON s.id_entreprise = ent.id_entreprise
             JOIN encadreur enc ON s.id_encadreur = enc.id_encadreur
             LEFT JOIN evaluation ev ON s.id_stage = ev.id_stage
             ORDER BY s.id_stage DESC";

$liste_stages = $pdo2->query($sql_list)->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Application 2 - Gestion des Stages</title>
    <style>
        * { box-sizing: border-box; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        body { background-color: #f4f7f6; margin: 0; padding: 30px; }
        .main-wrapper { max-width: 1000px; margin: 0 auto; display: flex; flex-direction: column; gap: 30px; }
        .card { background: #ffffff; padding: 25px; border-radius: 10px; box-shadow: 0 4px 12px rgba(0,0,0,0.08); }
        h2 { margin-top: 0; color: #2c3e50; text-align: center; border-bottom: 2px solid #3498db; padding-bottom: 10px; }
        .section-title { font-size: 14px; color: #3498db; margin: 15px 0 10px; text-transform: uppercase; font-weight: bold; }
        .form-group { margin-bottom: 15px; }
        .row { display: flex; gap: 15px; }
        .row .form-group { flex: 1; }
        label { display: block; margin-bottom: 5px; color: #555; font-weight: 600; font-size: 13px; }
        input, select, textarea { width: 100%; padding: 10px; border: 1px solid #ccc; border-radius: 5px; font-size: 14px; }
        textarea { resize: vertical; height: 60px; }
        button { width: 100%; padding: 12px; background-color: #3498db; color: white; border: none; border-radius: 5px; font-size: 16px; font-weight: bold; cursor: pointer; }
        button:hover { background-color: #2980b9; }
        .alert { padding: 10px; border-radius: 5px; margin-bottom: 15px; text-align: center; font-size: 14px; }
        .success { background-color: #d4edda; color: #155724; }
        .error { background-color: #f8d7da; color: #721c24; }
        table { width: 100%; border-collapse: collapse; margin-top: 15px; }
        th, td { padding: 10px; text-align: left; border-bottom: 1px solid #ddd; font-size: 13px; }
        th { background-color: #3498db; color: white; text-transform: uppercase; font-size: 11px; }
        .api-tag { display: inline-block; background: #27ae60; color: white; padding: 2px 6px; border-radius: 4px; font-size: 10px; margin-left: 8px; }
    </style>
</head>
<body>

<div class="main-wrapper">

    <!-- FORMULAIRE APP 2 -->
    <div class="card">
        <h2>App 2 : Création de Stage</h2>
        <?= $message; ?>

        <form method="POST">
            <!-- SÉLECTION ÉTUDIANT DEPUIS APP 1 VIA API -->
            <div class="section-title">Étudiant de l'App 1 <span class="api-tag">JSON HTTP API</span></div>
            <div class="form-group">
                <label for="etudiant_nom">Sélectionner l'étudiant (Provenant de l'App 1) :</label>
                <select id="etudiant_nom" name="etudiant_nom" required>
                    <option value="">-- Choisir un étudiant --</option>
                    <?php foreach ($etudiants_app1 as $etd): ?>
                        <?php $fullName = htmlspecialchars($etd['nom'] . ' ' . $etd['prenom'] . ' (' . $etd['formation'] . ')'); ?>
                        <option value="<?= $fullName ?>"><?= $fullName ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <!-- SECTION STAGE -->
            <div class="section-title">Informations du Stage</div>
            <div class="form-group">
                <label>Sujet du stage :</label>
                <input type="text" name="sujet" required placeholder="Ex: Développement API REST">
            </div>
            <div class="row">
                <div class="form-group"><label>Date Début :</label><input type="date" name="date_debut" required></div>
                <div class="form-group"><label>Date Fin :</label><input type="date" name="date_fin" required></div>
            </div>

            <!-- SECTION ENTREPRISE -->
            <div class="section-title">Entreprise</div>
            <div class="row">
                <div class="form-group"><label>Nom Entreprise :</label><input type="text" name="nom_entreprise" required></div>
                <div class="form-group"><label>Adresse :</label><input type="text" name="adresse_entreprise"></div>
            </div>

            <!-- SECTION ENCADREUR -->
            <div class="section-title">Encadreur</div>
            <div class="row">
                <div class="form-group"><label>Nom :</label><input type="text" name="nom_encadreur" required></div>
                <div class="form-group"><label>Prénom :</label><input type="text" name="prenom_encadreur"></div>
            </div>
            <div class="form-group"><label>Email Encadreur :</label><input type="email" name="email_encadreur"></div>

            <!-- SECTION ÉVALUATION -->
            <div class="section-title">Évaluation</div>
            <div class="row">
                <div class="form-group"><label>Note (/20) :</label><input type="number" name="note" min="0" max="20" required></div>
                <div class="form-group"><label>Appréciation :</label><textarea name="commentaire"></textarea></div>
            </div>

            <button type="submit">Enregistrer le Stage</button>
        </form>
    </div>

    <!-- TABLEAU LOCAL DES STAGES -->
    <div class="card">
        <h2>Liste des Stages Enregistrés</h2>
        <table>
            <thead>
                <tr><th>Étudiant</th><th>Sujet</th><th>Entreprise</th><th>Encadreur</th><th>Période</th><th>Note</th></tr>
            </thead>
            <tbody>
                <?php foreach ($liste_stages as $stg): ?>
                    <tr>
                        <td><strong><?= htmlspecialchars($stg['etudiant_nom'] ?? 'Non assigné') ?></strong></td>
                        <td><?= htmlspecialchars($stg['sujet']) ?></td>
                        <td><?= htmlspecialchars($stg['nom_entreprise']) ?></td>
                        <td><?= htmlspecialchars($stg['nom_encadreur']) ?></td>
                        <td><?= htmlspecialchars($stg['date_debut']) ?> au <?= htmlspecialchars($stg['date_fin']) ?></td>
                        <td><strong><?= htmlspecialchars($stg['note'] ?? '-') ?>/20</strong></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

</div>

</body>
</html>