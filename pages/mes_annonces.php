<?php
require_once '../includes/header.php';
require_once '../includes/functions.php';

if(!isset($_SESSION['user_id'])) {
    header('Location: /auth/login.php');
    exit();
}

$user_id = $_SESSION['user_id'];

// Supprimer une annonce
if(isset($_GET['supprimer'])) {
    $id = (int)$_GET['supprimer'];
    $stmt = $pdo->prepare("DELETE FROM annonces WHERE id = ? AND utilisateur_id = ?");
    $stmt->execute([$id, $user_id]);
    header('Location: mes_annonces.php');
    exit();
}

// Récupérer les annonces du vendeur
$stmt = $pdo->prepare("
    SELECT a.*, (SELECT photo_path FROM photos_voiture WHERE annonce_id = a.id ORDER BY ordre ASC LIMIT 1) as photo
    FROM annonces a
    WHERE a.utilisateur_id = ? 
    ORDER BY created_at DESC
");
$stmt->execute([$user_id]);
$annonces = $stmt->fetchAll();
?>

<div class="max-w-6xl mx-auto fade-in">
    <div class="flex justify-between items-center mb-6">
        <h1 class="text-3xl font-bold">📋 Mes annonces</h1>
        <a href="ajouter.php" class="bg-blue-600 text-white px-6 py-2 rounded-lg hover:bg-blue-700">
            <i class="fas fa-plus"></i> Nouvelle annonce
        </a>
    </div>
    
    <?php if(count($annonces) > 0): ?>
        <div class="bg-white rounded-xl shadow-lg overflow-hidden">
            <table class="w-full">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left">Véhicule</th>
                        <th class="px-6 py-3 text-left">Année</th>
                        <th class="px-6 py-3 text-left">Kilométrage</th>
                        <th class="px-6 py-3 text-left">Prix</th>
                        <th class="px-6 py-3 text-left">Car Score</th>
                        <th class="px-6 py-3 text-left">Statut</th>
                        <th class="px-6 py-3 text-left">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y">
                    <?php foreach($annonces as $annonce): ?>
                        <tr class="hover:bg-gray-50">
                            <td class="px-6 py-4 flex items-center gap-3">
                                <?php $img = photoUrl($annonce['photo']); ?>
                                <img src="<?= $img ?>" class="w-16 h-10 object-cover rounded shadow-sm" onerror="this.src='/assets/images/no-image.png';">
                            </td>
                            <td class="px-6 py-4 font-semibold">
                                <?= htmlspecialchars($annonce['marque'] . ' ' . $annonce['modele']) ?>
                            </td>
                            <td class="px-6 py-4"><?= $annonce['annee'] ?></td>
                            <td class="px-6 py-4"><?= formatKm($annonce['kilometrage']) ?></td>
                            <td class="px-6 py-4 font-bold text-blue-600"><?= formatPrix($annonce['prix']) ?></td>
                            <td class="px-6 py-4">
                                <span class="<?= getCarScoreClass($annonce['car_score']) ?> px-2 py-1 rounded-full text-sm">
                                    <?= $annonce['car_score'] ?>/100
                                </span>
                            </td>
                            <td class="px-6 py-4">
                                <?php if($annonce['statut'] == 'active'): ?>
                                    <span class="text-green-600">✅ Active</span>
                                <?php elseif($annonce['statut'] == 'signalee'): ?>
                                    <span class="text-yellow-600">⚠️ Signalée</span>
                                <?php else: ?>
                                    <span class="text-gray-600">📦 Vendue</span>
                                <?php endif; ?>
                            </td>
                            <td class="px-6 py-4">
                                <div class="flex gap-2">
                                    <a href="annonce.php?id=<?= $annonce['id'] ?>" class="text-blue-600 hover:underline">
                                        Voir
                                    </a>
                                    <a href="modifier.php?id=<?= $annonce['id'] ?>" class="text-green-600 hover:underline">
                                        Modifier
                                    </a>
                                    <a href="?supprimer=<?= $annonce['id'] ?>" 
                                       onclick="return confirm('Supprimer cette annonce ?')"
                                       class="text-red-600 hover:underline">
                                        Supprimer
                                    </a>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <div class="bg-white rounded-xl shadow-lg p-12 text-center">
            <i class="fas fa-car text-6xl text-gray-300 mb-4"></i>
            <p class="text-gray-500">Vous n'avez pas encore d'annonces.</p>
            <a href="ajouter.php" class="inline-block mt-4 bg-blue-600 text-white px-6 py-2 rounded-lg hover:bg-blue-700">
                Publier ma première annonce
            </a>
        </div>
    <?php endif; ?>
</div>

<?php require_once '../includes/footer.php'; ?>
