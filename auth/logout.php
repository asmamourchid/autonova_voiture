<?php
session_start();

// Journaliser la déconnexion
if(isset($_SESSION['user_id'])) {
    require_once '../config/database.php';
    $stmt = $pdo->prepare("INSERT INTO logs (utilisateur_id, action, ip_address) VALUES (?, 'deconnexion', ?)");
    $stmt->execute([$_SESSION['user_id'], $_SERVER['REMOTE_ADDR']]);
}

// Détruire la session
session_destroy();

// Rediriger vers l'accueil
header('Location: /index.php');
exit();
?>
