<?php
require_once 'verifier_admin.php';

// Statistiques globales
$stats = [];

// Nombre total d'utilisateurs
$stmt = $pdo->query("SELECT COUNT(*) FROM utilisateurs");
$stats['total_users'] = $stmt->fetchColumn();

// Nombre total d'annonces
$stmt = $pdo->query("SELECT COUNT(*) FROM annonces");
$stats['total_annonces'] = $stmt->fetchColumn();

// Annonces actives
$stmt = $pdo->query("SELECT COUNT(*) FROM annonces WHERE statut = 'active'");
$stats['annonces_actives'] = $stmt->fetchColumn();

// Annonces signalées
$stmt = $pdo->query("SELECT COUNT(*) FROM annonces WHERE statut = 'signalee'");
$stats['annonces_signalees'] = $stmt->fetchColumn();

// Signalements en attente
$stmt = $pdo->query("SELECT COUNT(*) FROM signalements WHERE statut = 'en_attente'");
$stats['signalements_attente'] = $stmt->fetchColumn();

// Vendeurs vérifiés
$stmt = $pdo->query("SELECT COUNT(*) FROM utilisateurs WHERE est_verifie = 1 AND role = 'vendeur'");
$stats['vendeurs_verifies'] = $stmt->fetchColumn();

// Messages non lus
$stmt = $pdo->query("SELECT COUNT(*) FROM messages WHERE lu = 0");
$stats['messages_non_lus'] = $stmt->fetchColumn();

// Chiffre d'affaires estimé (somme des prix des annonces)
$stmt = $pdo->query("SELECT SUM(prix) FROM annonces WHERE statut = 'active'");
$stats['ca_estime'] = $stmt->fetchColumn() ?: 0;

// Dernières annonces
$stmt = $pdo->query("
    SELECT a.*, u.nom as vendeur_nom 
    FROM annonces a
    JOIN utilisateurs u ON a.utilisateur_id = u.id
    ORDER BY a.created_at DESC 
    LIMIT 5
");
$dernieres_annonces = $stmt->fetchAll();

// Derniers signalements
$stmt = $pdo->query("
    SELECT s.*, a.marque, a.modele, u.nom as utilisateur_nom
    FROM signalements s
    JOIN annonces a ON s.annonce_id = a.id
    JOIN utilisateurs u ON s.utilisateur_id = u.id
    WHERE s.statut = 'en_attente'
    ORDER BY s.created_at DESC
    LIMIT 5
");
$derniers_signalements = $stmt->fetchAll();

// Évolution des annonces (7 derniers jours)
$evolution = [];
for($i = 6; $i >= 0; $i--) {
    $date = date('Y-m-d', strtotime("-$i days"));
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM annonces WHERE DATE(created_at) = ?");
    $stmt->execute([$date]);
    $evolution[$date] = $stmt->fetchColumn();
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - AutoNova.ma</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .sidebar { transition: all 0.3s; }
        .stat-card { transition: transform 0.2s; }
        .stat-card:hover { transform: translateY(-5px); }
    </style>
</head>
<body class="bg-gray-100">

<div class="flex min-h-screen">
    <!-- Sidebar -->
    <div class="sidebar w-64 bg-gray-800 text-white fixed h-full">
        <div class="p-4 border-b border-gray-700">
            <div class="flex items-center gap-2">
                <i class="fas fa-car text-blue-400 text-2xl"></i>
                <span class="text-xl font-bold">AutoNova<span class="text-red-400">Admin</span></span>
            </div>
        </div>
        
        <nav class="p-4">
            <a href="dashboard.php" class="flex items-center gap-3 p-3 bg-gray-700 rounded-lg mb-2">
                <i class="fas fa-tachometer-alt w-5"></i>
                <span>Dashboard</span>
            </a>
            <a href="gestion_annonces.php" class="flex items-center gap-3 p-3 hover:bg-gray-700 rounded-lg mb-2">
                <i class="fas fa-car w-5"></i>
                <span>Annonces</span>
                <?php if($stats['annonces_signalees'] > 0): ?>
                    <span class="ml-auto bg-red-500 text-xs px-2 py-1 rounded-full"><?= $stats['annonces_signalees'] ?></span>
                <?php endif; ?>
            </a>
            <a href="gestion_utilisateurs.php" class="flex items-center gap-3 p-3 hover:bg-gray-700 rounded-lg mb-2">
                <i class="fas fa-users w-5"></i>
                <span>Utilisateurs</span>
            </a>
            <a href="gestion_signalements.php" class="flex items-center gap-3 p-3 hover:bg-gray-700 rounded-lg mb-2">
                <i class="fas fa-flag w-5"></i>
                <span>Signalements</span>
                <?php if($stats['signalements_attente'] > 0): ?>
                    <span class="ml-auto bg-red-500 text-xs px-2 py-1 rounded-full"><?= $stats['signalements_attente'] ?></span>
                <?php endif; ?>
            </a>
            <a href="statistiques.php" class="flex items-center gap-3 p-3 hover:bg-gray-700 rounded-lg mb-2">
                <i class="fas fa-chart-line w-5"></i>
                <span>Statistiques</span>
            </a>
            <a href="parametres.php" class="flex items-center gap-3 p-3 hover:bg-gray-700 rounded-lg mb-2">
                <i class="fas fa-cog w-5"></i>
                <span>Paramètres</span>
            </a>
            <hr class="my-4 border-gray-700">
            <a href="/index.php" class="flex items-center gap-3 p-3 hover:bg-gray-700 rounded-lg mb-2">
                <i class="fas fa-globe w-5"></i>
                <span>Voir le site</span>
            </a>
            <a href="/auth/logout.php" class="flex items-center gap-3 p-3 hover:bg-red-600 rounded-lg">
                <i class="fas fa-sign-out-alt w-5"></i>
                <span>Déconnexion</span>
            </a>
        </nav>
    </div>

    <!-- Main content -->
    <div class="ml-64 flex-1 p-6">
        <div class="flex justify-between items-center mb-6">
            <h1 class="text-3xl font-bold text-gray-800">
                <i class="fas fa-tachometer-alt text-blue-600"></i> Dashboard
            </h1>
            <div class="text-gray-500">
                <i class="fas fa-calendar-alt"></i> <?= date('d/m/Y') ?>
            </div>
        </div>

        <!-- Statistiques cards -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
            <div class="stat-card bg-white rounded-xl shadow-lg p-6 border-l-4 border-blue-500">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-gray-500 text-sm">Utilisateurs</p>
                        <p class="text-3xl font-bold"><?= number_format($stats['total_users']) ?></p>
                    </div>
                    <i class="fas fa-users text-4xl text-blue-500 opacity-50"></i>
                </div>
                <p class="text-sm text-green-600 mt-2">
                    <i class="fas fa-check-circle"></i> <?= $stats['vendeurs_verifies'] ?> vérifiés
                </p>
            </div>

            <div class="stat-card bg-white rounded-xl shadow-lg p-6 border-l-4 border-green-500">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-gray-500 text-sm">Annonces</p>
                        <p class="text-3xl font-bold"><?= number_format($stats['total_annonces']) ?></p>
                    </div>
                    <i class="fas fa-car text-4xl text-green-500 opacity-50"></i>
                </div>
                <p class="text-sm text-gray-500 mt-2">
                    <i class="fas fa-check-circle text-green-600"></i> <?= $stats['annonces_actives'] ?> actives
                </p>
            </div>

            <div class="stat-card bg-white rounded-xl shadow-lg p-6 border-l-4 border-yellow-500">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-gray-500 text-sm">Signalements</p>
                        <p class="text-3xl font-bold"><?= number_format($stats['signalements_attente']) ?></p>
                    </div>
                    <i class="fas fa-flag text-4xl text-yellow-500 opacity-50"></i>
                </div>
                <p class="text-sm text-red-600 mt-2">
                    <i class="fas fa-exclamation-triangle"></i> <?= $stats['annonces_signalees'] ?> annonces signalées
                </p>
            </div>

            <div class="stat-card bg-white rounded-xl shadow-lg p-6 border-l-4 border-purple-500">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-gray-500 text-sm">CA estimé</p>
                        <p class="text-3xl font-bold"><?= number_format($stats['ca_estime']) ?> DH</p>
                    </div>
                    <i class="fas fa-chart-line text-4xl text-purple-500 opacity-50"></i>
                </div>
                <p class="text-sm text-gray-500 mt-2">
                    <i class="fas fa-envelope"></i> <?= $stats['messages_non_lus'] ?> messages non lus
                </p>
            </div>
        </div>

        <!-- Graphique évolution et signalements -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-8">
            <!-- Évolution des annonces -->
            <div class="bg-white rounded-xl shadow-lg p-6">
                <h2 class="text-lg font-bold mb-4">📈 Évolution des annonces (7 derniers jours)</h2>
                <div class="flex items-end gap-2 h-48">
                    <?php foreach($evolution as $date => $count): ?>
                        <?php $hauteur = max(20, $count * 20); ?>
                        <div class="flex-1 flex flex-col items-center">
                            <div class="bg-blue-500 rounded-t-lg w-full" style="height: <?= $hauteur ?>px"></div>
                            <p class="text-xs text-gray-500 mt-2"><?= date('d/m', strtotime($date)) ?></p>
                            <p class="text-sm font-bold"><?= $count ?></p>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Derniers signalements -->
            <div class="bg-white rounded-xl shadow-lg p-6">
                <h2 class="text-lg font-bold mb-4">🚨 Derniers signalements</h2>
                <?php if(count($derniers_signalements) > 0): ?>
                    <div class="space-y-3">
                        <?php foreach($derniers_signalements as $signalement): ?>
                            <div class="flex items-center justify-between p-3 bg-yellow-50 rounded-lg">
                                <div>
                                    <p class="font-semibold"><?= $signalement['marque'] ?> <?= $signalement['modele'] ?></p>
                                    <p class="text-sm text-gray-500">Signalé par: <?= $signalement['utilisateur_nom'] ?></p>
                                    <p class="text-xs text-gray-400"><?= $signalement['motif'] ?></p>
                                </div>
                                <a href="gestion_signalements.php?id=<?= $signalement['id'] ?>" 
                                   class="bg-blue-600 text-white px-3 py-1 rounded-lg text-sm hover:bg-blue-700">
                                    Traiter
                                </a>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <p class="text-gray-500 text-center py-8">Aucun signalement en attente</p>
                <?php endif; ?>
            </div>
        </div>

        <!-- Dernières annonces -->
        <div class="bg-white rounded-xl shadow-lg p-6">
            <div class="flex justify-between items-center mb-4">
                <h2 class="text-lg font-bold">📋 Dernières annonces</h2>
                <a href="gestion_annonces.php" class="text-blue-600 text-sm hover:underline">Voir tout</a>
            </div>
            
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-4 py-3 text-left">Véhicule</th>
                            <th class="px-4 py-3 text-left">Vendeur</th>
                            <th class="px-4 py-3 text-left">Prix</th>
                            <th class="px-4 py-3 text-left">Car Score</th>
                            <th class="px-4 py-3 text-left">Statut</th>
                            <th class="px-4 py-3 text-left">Date</th>
                            <th class="px-4 py-3 text-left">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        <?php foreach($dernieres_annonces as $annonce): ?>
                            <tr class="hover:bg-gray-50">
                                <td class="px-4 py-3 font-semibold">
                                    <?= $annonce['marque'] ?> <?= $annonce['modele'] ?>
                                </td>
                                <td class="px-4 py-3"><?= $annonce['vendeur_nom'] ?></td>
                                <td class="px-4 py-3 font-bold text-blue-600">
                                    <?= number_format($annonce['prix']) ?> DH
                                </td>
                                <td class="px-4 py-3">
                                    <span class="px-2 py-1 rounded-full text-xs font-semibold
                                        <?= $annonce['car_score'] >= 80 ? 'bg-green-100 text-green-700' : 
                                           ($annonce['car_score'] >= 60 ? 'bg-blue-100 text-blue-700' : 
                                           ($annonce['car_score'] >= 40 ? 'bg-yellow-100 text-yellow-700' : 'bg-red-100 text-red-700')) ?>">
                                        <?= $annonce['car_score'] ?>/100
                                    </span>
                                </td>
                                <td class="px-4 py-3">
                                    <?php if($annonce['statut'] == 'active'): ?>
                                        <span class="text-green-600">✅ Active</span>
                                    <?php elseif($annonce['statut'] == 'signalee'): ?>
                                        <span class="text-yellow-600">⚠️ Signalée</span>
                                    <?php else: ?>
                                        <span class="text-gray-500">📦 Vendue</span>
                                    <?php endif; ?>
                                </td>
                                <td class="px-4 py-3 text-sm text-gray-500">
                                    <?= date('d/m/Y H:i', strtotime($annonce['created_at'])) ?>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="flex gap-2">
                                        <a href="/pages/annonce.php?id=<?= $annonce['id'] ?>" 
                                           class="text-blue-600 hover:underline text-sm">
                                            Voir
                                        </a>
                                        <button onclick="changerStatut(<?= $annonce['id'] ?>, 'vendue')" 
                                                class="text-green-600 hover:underline text-sm">
                                            Vendre
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
function changerStatut(id, statut) {
    if(confirm('Changer le statut de cette annonce ?')) {
        window.location.href = 'gestion_annonces.php?action=statut&id=' + id + '&statut=' + statut;
    }
}
</script>

</body>
</html>
