<?php
require_once '../includes/header.php';

if(!isset($_SESSION['user_id'])) {
    header('Location: /auth/login.php');
    exit();
}

if($_SERVER['REQUEST_METHOD'] == 'POST') {
    $annonce_id = $_POST['annonce_id'];
    $motif = $_POST['motif'];
    $description = $_POST['description'];
    
    $stmt = $pdo->prepare("
        INSERT INTO signalements (annonce_id, utilisateur_id, motif, description) 
        VALUES (?, ?, ?, ?)
    ");
    $stmt->execute([$annonce_id, $_SESSION['user_id'], $motif, $description]);
    
    // Compter les signalements pour cette annonce
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM signalements WHERE annonce_id = ? AND statut = 'en_attente'");
    $stmt->execute([$annonce_id]);
    $nb_signalements = $stmt->fetchColumn();
    
    // Si plus de 3 signalements, marquer l'annonce comme suspecte
    if($nb_signalements >= 3) {
        $stmt = $pdo->prepare("UPDATE annonces SET statut = 'signalee' WHERE id = ?");
        $stmt->execute([$annonce_id]);
    }
    
    header('Location: annonce.php?id=' . $annonce_id . '&signalement=ok');
    exit();
}
?>
