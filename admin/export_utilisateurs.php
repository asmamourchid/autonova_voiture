<?php
require_once 'verifier_admin.php';

// Récupérer tous les utilisateurs
$stmt = $pdo->query("
    SELECT id, nom, email, telephone, ville, role, est_verifie, 
           note_moyenne, date_inscription, dernier_connexion, statut_compte
    FROM utilisateurs 
    ORDER BY id
");
$utilisateurs = $stmt->fetchAll();

// Définir les en-têtes CSV
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="utilisateurs_' . date('Y-m-d') . '.csv"');

// Créer le fichier CSV
$output = fopen('php://output', 'w');

// Ajouter les en-têtes
fputcsv($output, [
    'ID', 'Nom', 'Email', 'Téléphone', 'Ville', 'Rôle', 
    'Vérifié', 'Note', 'Date inscription', 'Dernière connexion', 'Statut'
]);

// Ajouter les données
foreach($utilisateurs as $user) {
    fputcsv($output, [
        $user['id'],
        $user['nom'],
        $user['email'],
        $user['telephone'],
        $user['ville'],
        $user['role'],
        $user['est_verifie'] ? 'Oui' : 'Non',
        $user['note_moyenne'],
        $user['date_inscription'],
        $user['dernier_connexion'],
        $user['statut_compte']
    ]);
}

fclose($output);
exit();
?>
