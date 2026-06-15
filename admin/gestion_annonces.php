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
    $where .= " AND a.statut = ?";
    $params[] = $_GET['statut'];
}

if(isset($_GET['search']) && !empty($_GET['search'])) {
    $where .= " AND (a.marque LIKE ? OR a.modele LIKE ? OR u.nom LIKE ?)";
    $search = '%' . $_GET['search'] . '%';
    $params = array_merge($params, [$search, $search, $search]);
}

// Changer statut d'une annonce
if(isset($_GET['action']) && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $statut = $_GET['statut'];
    
    $stmt = $pdo->prepare("UPDATE annonces SET statut = ? WHERE id = ?");
    $stmt->execute([$statut, $id]);
    
    header('Location: gestion_annonces.php');
    exit();
}

// Supprimer une annonce
if(isset($_GET['supprimer'])) {
    $id = (int)$_GET['supprimer'];
    $stmt = $pdo->prepare("DELETE FROM annonces WHERE id = ?");
    $stmt->execute([$id]);
    
    header('Location: gestion_annonces.php');
    exit();
}

// Compter le nombre total
$stmt = $pdo->prepare("SELECT COUNT(*) FROM annonces a $where");
$stmt->execute($params);
$total = $stmt->fetchColumn();
$total_pages = ceil($total / $limit);

// Récupérer les annonces
$stmt = $pdo->prepare("
    SELECT a.*, u.nom as vendeur_nom, u.email as vendeur_email
    FROM annonces a
    JOIN utilisateurs u ON a.utilisateur_id = u.id
    $where
    ORDER BY a.created_at DESC
    LIMIT $limit OFFSET $offset
");
$stmt->execute($params);
$annonces = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion des annonces - Admin AutoNova</title>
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
            <a href="gestion_annonces.php" class="flex items-center gap-3 p-3 bg-gray-700 rounded-lg mb-2">
                <i class="fas fa-car w-5"></i> Annonces
            </a>
            <a href="gestion_utilisateurs.php" class="flex items-center gap-3 p-3 hover:bg-gray-700 rounded-lg mb-2">
                <i class="fas fa-users w-5"></i> Utilisateurs
            </a>
            <a href="gestion_signalements.php" class="flex items-center gap-3 p-3 hover:bg-gray-700 rounded-lg mb-2">
                <i class="fas fa-flag w-5"></i> Signalements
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
        <h1 class="text-3xl font-bold mb-6">📋 Gestion des annonces</h1>
        
        <!-- Filtres -->
        <div class="bg-white rounded-xl shadow-lg p-4 mb-6">
            <form method="GET" action="" class="flex flex-wrap gap-4">
                <input type="text" name="search" placeholder="Rechercher..." 
                       value="<?= $_GET['search'] ?? '' ?>"
                       class="border rounded-lg px-4 py-2 w-64">
                <select name="statut" class="border rounded-lg px-4 py-2">
                    <option value="">Tous les statuts</option>
                    <option value="active" <?= ($_GET['statut'] ?? '') == 'active' ? 'selected' : '' ?>>Active</option>
                    <option value="signalee" <?= ($_GET['statut'] ?? '') == 'signalee' ? 'selected' : '' ?>>Signalée</option>
                    <option value="vendue" <?= ($_GET['statut'] ?? '') == 'vendue' ? 'selected' : '' ?>>Vendue</option>
                </select>
                <button type="submit" class="bg-blue-600 text-white px-4 py-2 rounded-lg">Filtrer</button>
                <a href="gestion_annonces.php" class="bg-gray-300 text-gray-700 px-4 py-2 rounded-lg">Reset</a>
            </form>
        </div>
        
        <!-- Tableau des annonces -->
        <div class="bg-white rounded-xl shadow-lg overflow-hidden">
            <table class="w-full">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left">ID</th>
                        <th class="px-6 py-3 text-left">Véhicule</th>
                        <th class="px-6 py-3 text-left">Vendeur</th>
                        <th class="px-6 py-3 text-left">Prix</th>
                        <th class="px-6 py-3 text-left">Car Score</th>
                        <th class="px-6 py-3 text-left">Vues</th>
                        <th class="px-6 py-3 text-left">Statut</th>
                        <th class="px-6 py-3 text-left">Date</th>
                        <th class="px-6 py-3 text-left">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y">
                    <?php foreach($annonces as $annonce): ?>
                        <tr class="hover:bg-gray-50">
                            <td class="px-6 py-4">#<?= $annonce['id'] ?></td>
                            <td class="px-6 py-4 font-semibold">
                                <?= $annonce['marque'] ?> <?= $annonce['modele'] ?>
                                <p class="text-xs text-gray-500"><?= $annonce['annee'] ?> • <?= number_format($annonce['kilometrage']) ?> km</p>
                            </td>
                            <td class="px-6 py-4">
                                <?= $annonce['vendeur_nom'] ?>
                                <p class="text-xs text-gray-500"><?= $annonce['vendeur_email'] ?></p>
                            </td>
                            <td class="px-6 py-4 font-bold text-blue-600">
                                <?= number_format($annonce['prix']) ?> DH
                            </td>
                            <td class="px-6 py-4">
                                <span class="px-2 py-1 rounded-full text-xs font-semibold
                                    <?= $annonce['car_score'] >= 80 ? 'bg-green-100 text-green-700' : 
                                       ($annonce['car_score'] >= 60 ? 'bg-blue-100 text-blue-700' : 
                                       ($annonce['car_score'] >= 40 ? 'bg-yellow-100 text-yellow-700' : 'bg-red-100 text-red-700')) ?>">
                                    <?= $annonce['car_score'] ?>/100
                                </span>
                            </td>
                            <td class="px-6 py-4 text-center"><?= number_format($annonce['nb_vues']) ?></td>
                            <td class="px-6 py-4">
                                <?php if($annonce['statut'] == 'active'): ?>
                                    <span class="text-green-600">✅ Active</span>
                                <?php elseif($annonce['statut'] == 'signalee'): ?>
                                    <span class="text-yellow-600">⚠️ Signalée</span>
                                <?php else: ?>
                                    <span class="text-gray-500">📦 Vendue</span>
                                <?php endif; ?>
                            </td>
                            <td class="px-6 py-4 text-sm text-gray-500">
                                <?= date('d/m/Y', strtotime($annonce['created_at'])) ?>
                            </td>
                            <td class="px-6 py-4">
                                <div class="flex gap-2">
                                    <a href="/pages/annonce.php?id=<?= $annonce['id'] ?>" 
                                       class="text-blue-600 hover:underline text-sm">
                                        Voir
                                    </a>
                                    <?php if($annonce['statut'] == 'active'): ?>
                                        <a href="?action=statut&id=<?= $annonce['id'] ?>&statut=vendue" 
                                           class="text-green-600 hover:underline text-sm"
                                           onclick="return confirm('Marquer comme vendue ?')">
                                            Vendre
                                        </a>
                                    <?php endif; ?>
                                    <a href="?supprimer=<?= $annonce['id'] ?>" 
                                       class="text-red-600 hover:underline text-sm"
                                       onclick="return confirm('Supprimer cette annonce définitivement ?')">
                                        Supprimer
                                    </a>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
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
