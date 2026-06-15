<?php
// admin/verifier_admin.php
session_start();

// Vérifier si l'utilisateur est connecté
if(!isset($_SESSION['user_id'])) {
    header('Location: /auth/login.php');
    exit();
}

// Vérifier si c'est un admin
if($_SESSION['user_role'] != 'admin') {
    header('Location: /index.php');
    exit();
}

// Connexion à la base de données
require_once __DIR__ . '/../config/database.php';
?>
