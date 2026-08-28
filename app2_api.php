<?php
header('Content-Type: application/json; charset=utf-8');

$pdo = new PDO('mysql:host=localhost;dbname=gestion_stages;charset=utf8', 'root', '');

$sql = "SELECT s.id_stage, s.sujet, s.date_debut, s.date_fin, 
               ent.nom_entreprise, 
               CONCAT(enc.nom, ' ', enc.prenom) AS encadreur, 
               ev.note, ev.commentaire 
        FROM stage s
        JOIN entreprise ent ON s.id_entreprise = ent.id_entreprise
        JOIN encadreur enc ON s.id_encadreur = enc.id_encadreur
        LEFT JOIN evaluation ev ON s.id_stage = ev.id_stage";

$query = $pdo->query($sql);
$data = $query->fetchAll(PDO::FETCH_ASSOC);

echo json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);