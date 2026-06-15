<?php
require_once 'verifier_admin.php';

// Pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 20;
$offset = ($page - 1) * $limit;

// Filtres
$where = "WHERE 1=1";
$params = [];

if(isset($_GET['statut']) && $_GET['statut'] != '') {
    $where .= " AND s.statut = ?";
    $params[] = $_GET['statut'];
}

// Traiter un signalement
if(isset($_GET['traiter']) && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $action = $_GET['traiter']; // 'accepter' ou 'rejeter'
    
    if($action == 'accepter') {
        // Marquer l'annonce comme signalée
        $stmt = $pdo->prepare("
            UPDATE signalements SET statut = 'traite', traite_le = NOW() WHERE id = ?
        ");
        $stmt->execute([$id]);
        
        // Récupérer l'annonce_id
        $stmt = $pdo->prepare("SELECT annonce_id FROM signalements WHERE id = ?");
        $stmt->execute([$id]);
        $sig = $stmt->fetch();
        
        // Désactiver l'annonce
        $stmt = $pdo->prepare("UPDATE annonces SET statut = 'signalee' WHERE id = ?");
        $stmt->execute([$sig['annonce_id']]);
    } else {
        // Rejeter le signalement
        $stmt = $pdo->prepare("
            UPDATE signalements SET statut = 'rejete', traite_le = NOW() WHERE id = ?
        ");
        $stmt->execute([$id]);
    }
    
    header('Location: gestion_signalements.php');
    exit();
}

// Compter le nombre total
$stmt = $pdo->prepare("SELECT COUNT(*) FROM signalements s $where");
$stmt->execute($params);
$total = $stmt->fetchColumn();
$total_pages = ceil($total / $limit);

// Récupérer les signalements
$stmt = $pdo->prepare("
    SELECT s.*, a.marque, a.modele, a.prix, a.utilisateur_id as vendeur_id,
           u.nom as signalant_nom, u.email as signalant_email,
           v.nom as vendeur_nom
    FROM signalements s
    JOIN annonces a ON s.annonce_id = a.id
    JOIN utilisateurs u ON s.utilisateur_id = u.id
    JOIN utilisateurs v ON a.utilisateur_id = v.id
    $where
    ORDER BY s.created_at DESC
    LIMIT $limit OFFSET $offset
");
$stmt->execute($params);
$signalements = $stmt->fetchAll();

// Statistiques
$stmt = $pdo->query("SELECT COUNT(*) FROM signalements WHERE statut = 'en_attente'");
$nb_attente = $stmt->fetchColumn();
$stmt = $pdo->query("SELECT COUNT(*) FROM signalements WHERE statut = 'traite'");
$nb_traites = $stmt->fetchColumn();
$stmt = $pdo->query("SELECT COUNT(*) FROM signalements WHERE statut = 'rejete'");
$nb_rejetes = $stmt->fetchColumn();
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion des signalements - Admin AutoNova</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body class="bg-gray-100">

<div class="flex min-h-screen">
    <!-- Sidebar -->
    <div class="w-64 bg-gray-800 text-white fixed h-full">
        <div class="p-4 border-b border-gray-700">
            <div class="flex items-center gap-2">
                <i class="fas fa-car text-blue-400 text-2xl"></i>
                <span class="text-xl font-bold">AutoNova<span class="text-red-400">Admin</span></span>
            </div>
        </div>
        <nav class="p-4">
            <a href="dashboard.php" class="flex items-center gap-3 p-3 hover:bg-gray-700 rounded-lg mb-2">
                <i class="fas fa-tachometer-alt w-5"></i> Dashboard
            </a>
            <a href="gestion_annonces.php" class="flex items-center gap-3 p-3 hover:bg-gray-700 rounded-lg mb-2">
                <i class="fas fa-car w-5"></i> Annonces
            </a>
            <a href="gestion_utilisateurs.php" class="flex items-center gap-3 p-3 hover:bg-gray-700 rounded-lg mb-2">
                <i class="fas fa-users w-5"></i> Utilisateurs
            </a>
            <a href="gestion_signalements.php" class="flex items-center gap-3 p-3 bg-gray-700 rounded-lg mb-2">
                <i class="fas fa-flag w-5"></i> Signalements
                <?php if($nb_attente > 0): ?>
                    <span class="ml-auto bg-red-500 text-xs px-2 py-1 rounded-full"><?= $nb_attente ?></span>
                <?php endif; ?>
            </a>
            <a href="statistiques.php" class="flex items-center gap-3 p-3 hover:bg-gray-700 rounded-lg mb-2">
                <i class="fas fa-chart-line w-5"></i> Statistiques
            </a>
            <hr class="my-4 border-gray-700">
            <a href="/auth/logout.php" class="flex items-center gap-3 p-3 hover:bg-red-600 rounded-lg">
                <i class="fas fa-sign-out-alt w-5"></i> Déconnexion
            </a>
        </nav>
    </div>

    <!-- Main content -->
    <div class="ml-64 flex-1 p-6">
        <div class="flex justify-between items-center mb-6">
            <h1 class="text-3xl font-bold text-gray-800">
                <i class="fas fa-flag text-red-600"></i> Gestion des signalements
            </h1>
        </div>

        <!-- Statistiques -->
        <div class="grid grid-cols-3 gap-4 mb-6">
            <div class="bg-yellow-100 rounded-lg p-4 text-center">
                <p class="text-2xl font-bold text-yellow-700"><?= $nb_attente ?></p>
                <p class="text-sm text-yellow-600">En attente</p>
            </div>
            <div class="bg-green-100 rounded-lg p-4 text-center">
                <p class="text-2xl font-bold text-green-700"><?= $nb_traites ?></p>
                <p class="text-sm text-green-600">Traités</p>
            </div>
            <div class="bg-red-100 rounded-lg p-4 text-center">
                <p class="text-2xl font-bold text-red-700"><?= $nb_rejetes ?></p>
                <p class="text-sm text-red-600">Rejetés</p>
            </div>
        </div>

        <!-- Filtres -->
        <div class="bg-white rounded-xl shadow-lg p-4 mb-6">
            <form method="GET" action="" class="flex flex-wrap gap-4">
                <select name="statut" class="border rounded-lg px-4 py-2">
                    <option value="">Tous les statuts</option>
                    <option value="en_attente" <?= ($_GET['statut'] ?? '') == 'en_attente' ? 'selected' : '' ?>>En attente</option>
                    <option value="traite" <?= ($_GET['statut'] ?? '') == 'traite' ? 'selected' : '' ?>>Traités</option>
                    <option value="rejete" <?= ($_GET['statut'] ?? '') == 'rejete' ? 'selected' : '' ?>>Rejetés</option>
                </select>
                <button type="submit" class="bg-blue-600 text-white px-4 py-2 rounded-lg">
                    <i class="fas fa-search"></i> Filtrer
                </button>
                <a href="gestion_signalements.php" class="bg-gray-300 text-gray-700 px-4 py-2 rounded-lg">
                    Reset
                </a>
            </form>
        </div>
        
        <!-- Tableau des signalements -->
        <div class="bg-white rounded-xl shadow-lg overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead class="bg-gray-50 border-b">
                        <tr>
                            <th class="px-6 py-3 text-left">ID</th>
                            <th class="px-6 py-3 text-left">Annonce</th>
                            <th class="px-6 py-3 text-left">Vendeur</th>
                            <th class="px-6 py-3 text-left">Signalé par</th>
                            <th class="px-6 py-3 text-left">Motif</th>
                            <th class="px-6 py-3 text-left">Statut</th>
                            <th class="px-6 py-3 text-left">Date</th>
                            <th class="px-6 py-3 text-left">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        <?php foreach($signalements as $sig): ?>
                            <tr class="hover:bg-gray-50">
                                <td class="px-6 py-4">#<?= $sig['id'] ?></td>
                                <td class="px-6 py-4">
                                    <p class="font-semibold"><?= $sig['marque'] ?> <?= $sig['modele'] ?></p>
                                    <p class="text-sm text-gray-500"><?= number_format($sig['prix']) ?> DH</p>
                                 </td>
                                <td class="px-6 py-4">
                                    <?= $sig['vendeur_nom'] ?>
                                    <a href="utilisateur_detail.php?id=<?= $sig['vendeur_id'] ?>" 
                                       class="text-xs text-blue-600 hover:underline ml-2">
                                        [voir]
                                    </a>
                                 </td>
                                <td class="px-6 py-4">
                                    <?= $sig['signalant_nom'] ?>
                                    <p class="text-xs text-gray-500"><?= $sig['signalant_email'] ?></p>
                                 </td>
                                <td class="px-6 py-4">
                                    <span class="bg-red-100 text-red-700 px-2 py-1 rounded-full text-xs">
                                        <?= $sig['motif'] ?>
                                    </span>
                                    <?php if($sig['description']): ?>
                                        <p class="text-xs text-gray-500 mt-1"><?= substr($sig['description'], 0, 50) ?>...</p>
                                    <?php endif; ?>
                                 </td>
                                <td class="px-6 py-4">
                                    <?php if($sig['statut'] == 'en_attente'): ?>
                                        <span class="text-yellow-600">⏳ En attente</span>
                                    <?php elseif($sig['statut'] == 'traite'): ?>
                                        <span class="text-green-600">✅ Traité</span>
                                    <?php else: ?>
                                        <span class="text-red-600">❌ Rejeté</span>
                                    <?php endif; ?>
                                 </td>
                                <td class="px-6 py-4 text-sm text-gray-500">
                                    <?= date('d/m/Y H:i', strtotime($sig['created_at'])) ?>
                                 </td>
                                <td class="px-6 py-4">
                                    <?php if($sig['statut'] == 'en_attente'): ?>
                                        <div class="flex gap-2">
                                            <a href="?traiter=accepter&id=<?= $sig['id'] ?>" 
                                               class="bg-red-600 text-white px-3 py-1 rounded-lg text-sm hover:bg-red-700"
                                               onclick="return confirm('Accepter ce signalement ? L\'annonce sera désactivée.')">
                                                ⚠️ Accepter
                                            </a>
                                            <a href="?traiter=rejeter&id=<?= $sig['id'] ?>" 
                                               class="bg-gray-300 text-gray-700 px-3 py-1 rounded-lg text-sm hover:bg-gray-400"
                                               onclick="return confirm('Rejeter ce signalement ?')">
                                                ❌ Rejeter
                                            </a>
                                        </div>
                                    <?php else: ?>
                                        <span class="text-gray-400 text-sm">Déjà traité</span>
                                    <?php endif; ?>
                                 </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        
        <!-- Pagination -->
        <?php if($total_pages > 1): ?>
            <div class="flex justify-center gap-2 mt-6">
                <?php for($i = 1; $i <= $total_pages; $i++): ?>
                    <a href="?page=<?= $i ?>&<?= http_build_query(array_filter($_GET, function($k) { return $k != 'page'; }, ARRAY_FILTER_USE_KEY)) ?>"
                       class="px-4 py-2 <?= $i == $page ? 'bg-blue-600 text-white' : 'bg-gray-200 text-gray-700' ?> rounded-lg">
                        <?= $i ?>
                    </a>
                <?php endfor; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

</body>
</html>
