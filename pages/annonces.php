<?php
require_once '../includes/header.php';
require_once '../includes/functions.php';

// Pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 9;
$offset = ($page - 1) * $limit;

// Filtres
$where = "WHERE a.statut = 'active'";
$params = [];

if (isset($_GET['marque']) && !empty($_GET['marque'])) {
    $where .= " AND a.marque = ?";
    $params[] = $_GET['marque'];
}
if (isset($_GET['prix_max']) && !empty($_GET['prix_max'])) {
    $where .= " AND a.prix <= ?";
    $params[] = $_GET['prix_max'];
}
if (isset($_GET['annee_min']) && !empty($_GET['annee_min'])) {
    $where .= " AND a.annee >= ?";
    $params[] = $_GET['annee_min'];
}

// Compter le total
$stmt = $pdo->prepare("SELECT COUNT(*) FROM annonces a $where");
$stmt->execute($params);
$total_annonces = $stmt->fetchColumn();
$total_pages = ceil($total_annonces / $limit);

// Récupérer les annonces + photo + note vendeur
$stmt = $pdo->prepare("
    SELECT a.*, 
           u.nom as vendeur_nom, 
           u.note_moyenne as vendeur_note,
           u.est_verifie,
           (SELECT photo_path FROM photos_voiture WHERE annonce_id = a.id ORDER BY ordre ASC LIMIT 1) as photo
    FROM annonces a
    JOIN utilisateurs u ON a.utilisateur_id = u.id
    $where
    ORDER BY a.created_at DESC
    LIMIT $limit OFFSET $offset
");
$stmt->execute($params);
$annonces = $stmt->fetchAll();

// Marques pour le filtre
$stmt = $pdo->query("SELECT DISTINCT marque FROM annonces WHERE statut = 'active' ORDER BY marque");
$marques = $stmt->fetchAll();
?>

<div class="max-w-7xl mx-auto px-4 py-8">
    <div class="flex justify-between items-center mb-6">
        <h1 class="text-3xl font-bold">🚗 Toutes les annonces</h1>
        <span><?= $total_annonces ?> véhicules</span>
    </div>

    <!-- Filtres -->
    <div class="bg-white rounded-xl shadow p-4 mb-8">
        <form method="GET" class="grid grid-cols-1 md:grid-cols-4 gap-4">
            <select name="marque" class="border rounded p-2">
                <option value="">Toutes marques</option>
                <?php foreach ($marques as $m): ?>
                    <option value="<?= $m['marque'] ?>" <?= (isset($_GET['marque']) && $_GET['marque'] == $m['marque']) ? 'selected' : '' ?>><?= $m['marque'] ?></option>
                <?php endforeach; ?>
            </select>
            <input type="number" name="prix_max" placeholder="Prix max" value="<?= $_GET['prix_max'] ?? '' ?>" class="border rounded p-2">
            <select name="annee_min" class="border rounded p-2">
                <option value="">Année min</option>
                <?php for ($y = date('Y'); $y >= 2000; $y--): ?>
                    <option value="<?= $y ?>" <?= (isset($_GET['annee_min']) && $_GET['annee_min'] == $y) ? 'selected' : '' ?>><?= $y ?></option>
                <?php endfor; ?>
            </select>
            <div class="flex gap-2">
                <button type="submit" class="bg-blue-600 text-white px-4 py-2 rounded w-full">Filtrer</button>
                <a href="annonces.php" class="bg-gray-200 text-center px-4 py-2 rounded w-full">Reset</a>
            </div>
        </form>
    </div>

    <!-- Grille -->
    <?php if (count($annonces) > 0): ?>
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            <?php foreach ($annonces as $a): 
                $mens = mensualite($a['prix']);
                $img = photoUrl($a['photo']);
            ?>
                <div class="bg-white rounded-2xl shadow overflow-hidden hover:shadow-lg transition">
                    <div class="h-56 bg-gray-200 relative">
                        <img src="<?= $img ?>" class="w-full h-full object-cover" onerror="this.src='/assets/images/no-image.png';">
                        <div class="absolute bottom-3 left-3 bg-black/70 text-white px-3 py-1 rounded-lg text-sm font-bold">
                            À partir de <?= number_format($mens) ?> Dhs/mois
                        </div>
                    </div>
                    <div class="p-4">
                        <h3 class="text-xl font-bold"><?= htmlspecialchars($a['marque']) ?> <?= htmlspecialchars($a['modele']) ?></h3>
                        <div class="text-gray-500 text-sm mt-1"><?= $a['annee'] ?> • <?= number_format($a['kilometrage']) ?> km</div>
                        <div class="mt-2 flex gap-2 text-sm">
                            <span class="bg-gray-100 px-2 py-1 rounded"><?= $a['carburant'] ?? 'Essence' ?></span>
                            <span class="bg-gray-100 px-2 py-1 rounded"><?= $a['boite'] ?? 'Manuelle' ?></span>
                        </div>
                        <p class="text-2xl font-bold text-blue-600 mt-3"><?= number_format($a['prix']) ?> DH</p>
                        <p class="text-xs text-gray-400">(Prix réf. <?= number_format($a['prix_recommande'] ?? $a['prix']) ?> DH)</p>
                        <!-- LOCALISATION : FORCÉE À MARRAKECH -->
                        <div class="flex items-center gap-1 text-gray-500 text-sm mt-3">
                            <i class="fas fa-map-marker-alt text-red-400"></i>
                            <span>Marrakech</span>
                        </div>
                        <div class="flex justify-between items-center mt-3">
                            <div class="flex items-center gap-1">
                                <i class="fas fa-star text-yellow-500 text-sm"></i>
                                <span class="text-sm"><?= $a['vendeur_note'] ?: 'Nouveau' ?></span>
                            </div>
                            <?php if ($a['est_verifie']): ?>
                                <span class="text-xs text-green-600 bg-green-100 px-2 py-0.5 rounded">✓ Vérifié</span>
                            <?php endif; ?>
                        </div>
                        <a href="annonce.php?id=<?= $a['id'] ?>" class="block mt-4 bg-gray-100 text-center py-2 rounded-xl hover:bg-blue-600 hover:text-white transition">Voir détails</a>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <?php if ($total_pages > 1): ?>
            <div class="flex justify-center gap-2 mt-10">
                <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                    <a href="?page=<?= $i ?><?= isset($_GET['marque']) ? '&marque=' . $_GET['marque'] : '' ?><?= isset($_GET['prix_max']) ? '&prix_max=' . $_GET['prix_max'] : '' ?><?= isset($_GET['annee_min']) ? '&annee_min=' . $_GET['annee_min'] : '' ?>"
                       class="px-4 py-2 <?= $i == $page ? 'bg-blue-600 text-white' : 'bg-gray-200' ?> rounded"><?= $i ?></a>
                <?php endfor; ?>
            </div>
        <?php endif; ?>

    <?php else: ?>
        <div class="bg-white rounded-xl shadow p-12 text-center">
            <i class="fas fa-car text-6xl text-gray-300"></i>
            <p class="mt-4">Aucune annonce</p>
        </div>
    <?php endif; ?>
</div>

<?php require_once '../includes/footer.php'; ?>
