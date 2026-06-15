<?php
require_once 'verifier_admin.php';

// Pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 20;
$offset = ($page - 1) * $limit;

// Filtres
$where = "WHERE 1=1";
$params = [];

if(isset($_GET['role']) && $_GET['role'] != '') {
    $where .= " AND role = ?";
    $params[] = $_GET['role'];
}

if(isset($_GET['statut']) && $_GET['statut'] != '') {
    $where .= " AND statut_compte = ?";
    $params[] = $_GET['statut'];
}

if(isset($_GET['verifie']) && $_GET['verifie'] != '') {
    $where .= " AND est_verifie = ?";
    $params[] = $_GET['verifie'];
}

if(isset($_GET['search']) && !empty($_GET['search'])) {
    $where .= " AND (nom LIKE ? OR email LIKE ?)";
    $search = '%' . $_GET['search'] . '%';
    $params = array_merge($params, [$search, $search]);
}

// Actions
if(isset($_GET['action'])) {
    $id = (int)$_GET['id'];
    
    switch($_GET['action']) {
        case 'verifier':
            $stmt = $pdo->prepare("UPDATE utilisateurs SET est_verifie = 1 WHERE id = ?");
            $stmt->execute([$id]);
            break;
        case 'suspendre':
            $stmt = $pdo->prepare("UPDATE utilisateurs SET statut_compte = 'suspendu' WHERE id = ?");
            $stmt->execute([$id]);
            break;
        case 'activer':
            $stmt = $pdo->prepare("UPDATE utilisateurs SET statut_compte = 'actif' WHERE id = ?");
            $stmt->execute([$id]);
            break;
        case 'bloquer':
            $stmt = $pdo->prepare("UPDATE utilisateurs SET statut_compte = 'bloque' WHERE id = ?");
            $stmt->execute([$id]);
            break;
        case 'supprimer':
            $stmt = $pdo->prepare("DELETE FROM utilisateurs WHERE id = ?");
            $stmt->execute([$id]);
            break;
    }
    header('Location: gestion_utilisateurs.php');
    exit();
}

// Compter le nombre total
$stmt = $pdo->prepare("SELECT COUNT(*) FROM utilisateurs $where");
$stmt->execute($params);
$total = $stmt->fetchColumn();
$total_pages = ceil($total / $limit);

// Récupérer les utilisateurs
$stmt = $pdo->prepare("
    SELECT * FROM utilisateurs 
    $where
    ORDER BY date_inscription DESC
    LIMIT $limit OFFSET $offset
");
$stmt->execute($params);
$utilisateurs = $stmt->fetchAll();

// Statistiques des utilisateurs
$stmt = $pdo->query("SELECT COUNT(*) FROM utilisateurs WHERE role = 'admin'");
$nb_admin = $stmt->fetchColumn();
$stmt = $pdo->query("SELECT COUNT(*) FROM utilisateurs WHERE role = 'vendeur'");
$nb_vendeurs = $stmt->fetchColumn();
$stmt = $pdo->query("SELECT COUNT(*) FROM utilisateurs WHERE role = 'acheteur'");
$nb_acheteurs = $stmt->fetchColumn();
$stmt = $pdo->query("SELECT COUNT(*) FROM utilisateurs WHERE est_verifie = 1");
$nb_verifies = $stmt->fetchColumn();
$stmt = $pdo->query("SELECT COUNT(*) FROM utilisateurs WHERE statut_compte != 'actif'");
$nb_suspendus = $stmt->fetchColumn();
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion des utilisateurs - Admin AutoNova</title>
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
            <a href="gestion_utilisateurs.php" class="flex items-center gap-3 p-3 bg-gray-700 rounded-lg mb-2">
                <i class="fas fa-users w-5"></i> Utilisateurs
                <?php if($nb_suspendus > 0): ?>
                    <span class="ml-auto bg-red-500 text-xs px-2 py-1 rounded-full"><?= $nb_suspendus ?></span>
                <?php endif; ?>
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
        <div class="flex justify-between items-center mb-6">
            <h1 class="text-3xl font-bold text-gray-800">
                <i class="fas fa-users text-blue-600"></i> Gestion des utilisateurs
            </h1>
            <div class="text-gray-500">
                <i class="fas fa-calendar-alt"></i> <?= date('d/m/Y') ?>
            </div>
        </div>

        <!-- Statistiques cards -->
        <div class="grid grid-cols-2 md:grid-cols-5 gap-4 mb-6">
            <div class="bg-white rounded-lg shadow p-4 text-center">
                <p class="text-2xl font-bold text-blue-600"><?= number_format($total) ?></p>
                <p class="text-sm text-gray-500">Total</p>
            </div>
            <div class="bg-white rounded-lg shadow p-4 text-center">
                <p class="text-2xl font-bold text-green-600"><?= number_format($nb_acheteurs) ?></p>
                <p class="text-sm text-gray-500">Acheteurs</p>
            </div>
            <div class="bg-white rounded-lg shadow p-4 text-center">
                <p class="text-2xl font-bold text-orange-600"><?= number_format($nb_vendeurs) ?></p>
                <p class="text-sm text-gray-500">Vendeurs</p>
            </div>
            <div class="bg-white rounded-lg shadow p-4 text-center">
                <p class="text-2xl font-bold text-purple-600"><?= number_format($nb_verifies) ?></p>
                <p class="text-sm text-gray-500">Vérifiés</p>
            </div>
            <div class="bg-white rounded-lg shadow p-4 text-center">
                <p class="text-2xl font-bold text-red-600"><?= number_format($nb_suspendus) ?></p>
                <p class="text-sm text-gray-500">Suspendus</p>
            </div>
        </div>

        <!-- Filtres -->
        <div class="bg-white rounded-xl shadow-lg p-4 mb-6">
            <form method="GET" action="" class="flex flex-wrap gap-4">
                <input type="text" name="search" placeholder="Rechercher par nom ou email..." 
                       value="<?= $_GET['search'] ?? '' ?>"
                       class="border rounded-lg px-4 py-2 w-64">
                
                <select name="role" class="border rounded-lg px-4 py-2">
                    <option value="">Tous les rôles</option>
                    <option value="acheteur" <?= ($_GET['role'] ?? '') == 'acheteur' ? 'selected' : '' ?>>Acheteur</option>
                    <option value="vendeur" <?= ($_GET['role'] ?? '') == 'vendeur' ? 'selected' : '' ?>>Vendeur</option>
                    <option value="admin" <?= ($_GET['role'] ?? '') == 'admin' ? 'selected' : '' ?>>Admin</option>
                </select>
                
                <select name="statut" class="border rounded-lg px-4 py-2">
                    <option value="">Tous les statuts</option>
                    <option value="actif" <?= ($_GET['statut'] ?? '') == 'actif' ? 'selected' : '' ?>>Actif</option>
                    <option value="suspendu" <?= ($_GET['statut'] ?? '') == 'suspendu' ? 'selected' : '' ?>>Suspendu</option>
                    <option value="bloque" <?= ($_GET['statut'] ?? '') == 'bloque' ? 'selected' : '' ?>>Bloqué</option>
                </select>
                
                <select name="verifie" class="border rounded-lg px-4 py-2">
                    <option value="">Tous</option>
                    <option value="1" <?= ($_GET['verifie'] ?? '') == '1' ? 'selected' : '' ?>>Vérifiés</option>
                    <option value="0" <?= ($_GET['verifie'] ?? '') == '0' ? 'selected' : '' ?>>Non vérifiés</option>
                </select>
                
                <button type="submit" class="bg-blue-600 text-white px-4 py-2 rounded-lg">
                    <i class="fas fa-search"></i> Filtrer
                </button>
                <a href="gestion_utilisateurs.php" class="bg-gray-300 text-gray-700 px-4 py-2 rounded-lg">
                    Reset
                </a>
            </form>
        </div>
        
        <!-- Tableau des utilisateurs -->
        <div class="bg-white rounded-xl shadow-lg overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead class="bg-gray-50 border-b">
                        <tr>
                            <th class="px-6 py-3 text-left">ID</th>
                            <th class="px-6 py-3 text-left">Utilisateur</th>
                            <th class="px-6 py-3 text-left">Contact</th>
                            <th class="px-6 py-3 text-left">Rôle</th>
                            <th class="px-6 py-3 text-left">Statut</th>
                            <th class="px-6 py-3 text-left">Vérifié</th>
                            <th class="px-6 py-3 text-left">Note</th>
                            <th class="px-6 py-3 text-left">Inscrit le</th>
                            <th class="px-6 py-3 text-left">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        <?php foreach($utilisateurs as $user): ?>
                            <tr class="hover:bg-gray-50">
                                <td class="px-6 py-4">#<?= $user['id'] ?></td>
                                <td class="px-6 py-4">
                                    <div class="flex items-center gap-3">
                                        <div class="w-10 h-10 bg-blue-100 rounded-full flex items-center justify-center">
                                            <span class="text-blue-600 font-bold">
                                                <?= strtoupper(substr($user['nom'], 0, 1)) ?>
                                            </span>
                                        </div>
                                        <div>
                                            <p class="font-semibold"><?= htmlspecialchars($user['nom']) ?></p>
                                            <p class="text-xs text-gray-500">ID: <?= $user['id'] ?></p>
                                        </div>
                                    </div>
                                 </td>
                                <td class="px-6 py-4">
                                    <p class="text-sm"><?= htmlspecialchars($user['email']) ?></p>
                                    <p class="text-xs text-gray-500"><?= $user['telephone'] ?: 'Pas de téléphone' ?></p>
                                    <p class="text-xs text-gray-400"><?= $user['ville'] ?: 'Ville non spécifiée' ?></p>
                                 </td>
                                <td class="px-6 py-4">
                                    <?php if($user['role'] == 'admin'): ?>
                                        <span class="bg-red-100 text-red-700 px-2 py-1 rounded-full text-xs font-semibold">
                                            👑 Admin
                                        </span>
                                    <?php elseif($user['role'] == 'vendeur'): ?>
                                        <span class="bg-green-100 text-green-700 px-2 py-1 rounded-full text-xs font-semibold">
                                            🚗 Vendeur
                                        </span>
                                    <?php else: ?>
                                        <span class="bg-blue-100 text-blue-700 px-2 py-1 rounded-full text-xs font-semibold">
                                            👤 Acheteur
                                        </span>
                                    <?php endif; ?>
                                 </td>
                                <td class="px-6 py-4">
                                    <?php if($user['statut_compte'] == 'actif'): ?>
                                        <span class="text-green-600">✅ Actif</span>
                                    <?php elseif($user['statut_compte'] == 'suspendu'): ?>
                                        <span class="text-yellow-600">⏸️ Suspendu</span>
                                    <?php else: ?>
                                        <span class="text-red-600">🚫 Bloqué</span>
                                    <?php endif; ?>
                                 </td>
                                <td class="px-6 py-4">
                                    <?php if($user['est_verifie']): ?>
                                        <span class="bg-green-100 text-green-700 px-2 py-1 rounded-full text-xs">
                                            <i class="fas fa-check-circle"></i> Vérifié
                                        </span>
                                    <?php else: ?>
                                        <span class="bg-gray-100 text-gray-500 px-2 py-1 rounded-full text-xs">
                                            <i class="fas fa-clock"></i> En attente
                                        </span>
                                    <?php endif; ?>
                                 </td>
                                <td class="px-6 py-4 text-center">
                                    <div class="flex flex-col items-center">
                                        <span class="font-bold text-yellow-600"><?= $user['note_moyenne'] ?: 'N/A' ?></span>
                                        <span class="text-xs text-gray-400">/5</span>
                                        <span class="text-xs text-gray-400">(<?= $user['nombre_evaluations'] ?> avis)</span>
                                    </div>
                                 </td>
                                <td class="px-6 py-4 text-sm text-gray-500">
                                    <?= date('d/m/Y', strtotime($user['date_inscription'])) ?>
                                    <p class="text-xs"><?= date('H:i', strtotime($user['date_inscription'])) ?></p>
                                 </td>
                                <td class="px-6 py-4">
                                    <div class="flex flex-wrap gap-2">
                                        <a href="/auth/profil.php?id=<?= $user['id'] ?>" 
                                           class="text-blue-600 hover:underline text-sm">
                                            Voir
                                        </a>
                                        
                                        <?php if(!$user['est_verifie'] && $user['role'] == 'vendeur'): ?>
                                            <a href="?action=verifier&id=<?= $user['id'] ?>" 
                                               class="text-green-600 hover:underline text-sm"
                                               onclick="return confirm('Vérifier ce vendeur ?')">
                                                ✅ Vérifier
                                            </a>
                                        <?php endif; ?>
                                        
                                        <?php if($user['statut_compte'] == 'actif' && $user['role'] != 'admin'): ?>
                                            <a href="?action=suspendre&id=<?= $user['id'] ?>" 
                                               class="text-yellow-600 hover:underline text-sm"
                                               onclick="return confirm('Suspendre ce compte ?')">
                                                ⏸️ Suspendre
                                            </a>
                                        <?php endif; ?>
                                        
                                        <?php if($user['statut_compte'] == 'suspendu'): ?>
                                            <a href="?action=activer&id=<?= $user['id'] ?>" 
                                               class="text-green-600 hover:underline text-sm"
                                               onclick="return confirm('Réactiver ce compte ?')">
                                                🔄 Activer
                                            </a>
                                        <?php endif; ?>
                                        
                                        <?php if($user['statut_compte'] == 'actif' && $user['role'] != 'admin'): ?>
                                            <a href="?action=bloquer&id=<?= $user['id'] ?>" 
                                               class="text-red-600 hover:underline text-sm"
                                               onclick="return confirm('Bloquer définitivement ce compte ?')">
                                                🚫 Bloquer
                                            </a>
                                        <?php endif; ?>
                                        
                                        <?php if($user['role'] != 'admin'): ?>
                                            <a href="?action=supprimer&id=<?= $user['id'] ?>" 
                                               class="text-red-600 hover:underline text-sm"
                                               onclick="return confirm('Supprimer définitivement ce compte ? Toutes ses annonces seront également supprimées.')">
                                                🗑️ Supprimer
                                            </a>
                                        <?php endif; ?>
                                    </div>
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
        
        <!-- Export CSV -->
        <div class="mt-6 flex justify-end">
            <a href="export_utilisateurs.php" class="bg-green-600 text-white px-4 py-2 rounded-lg hover:bg-green-700">
                <i class="fas fa-download"></i> Exporter en CSV
            </a>
        </div>
    </div>
</div>

</body>
</html>
