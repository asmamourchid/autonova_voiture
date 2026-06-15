<?php
require_once '../includes/header.php';
require_once '../includes/functions.php';

if(!isset($_SESSION['user_id'])) {
    header('Location: /auth/login.php');
    exit();
}

$user_id = $_SESSION['user_id'];

// Supprimer des favoris
if(isset($_GET['supprimer'])) {
    $id = (int)$_GET['supprimer'];
    $stmt = $pdo->prepare("DELETE FROM favoris WHERE id = ? AND utilisateur_id = ?");
    $stmt->execute([$id, $user_id]);
    header('Location: favoris.php');
    exit();
}

// Récupérer les favoris
$stmt = $pdo->prepare("
    SELECT f.*, a.marque, a.modele, a.annee, a.kilometrage, a.prix, 
           a.car_score, a.id as annonce_id,
           (SELECT photo_path FROM photos_voiture WHERE annonce_id = a.id ORDER BY ordre ASC LIMIT 1) as photo
    FROM favoris f
    JOIN annonces a ON f.annonce_id = a.id
    WHERE f.utilisateur_id = ? AND a.statut = 'active'
    ORDER BY f.created_at DESC
");
$stmt->execute([$user_id]);
$favoris = $stmt->fetchAll();
?>

<div class="max-w-6xl mx-auto fade-in">
    <div class="flex justify-between items-center mb-6">
        <h1 class="text-3xl font-bold">
            <i class="fas fa-heart text-red-500"></i> Mes favoris
        </h1>
        <span class="text-gray-500"><?= count($favoris) ?> véhicules</span>
    </div>
    
    <?php if(count($favoris) > 0): ?>
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            <?php foreach($favoris as $fav): ?>
                <div class="bg-white rounded-xl shadow-lg overflow-hidden hover:shadow-xl transition">
                    <div class="h-48 bg-gray-300 flex items-center justify-center">
                        <i class="fas fa-car text-6xl text-gray-500"></i>
                    </div>
                    <div class="p-4">
                        <div class="flex justify-between items-start mb-2">
                            <h3 class="text-xl font-bold"><?= $fav['marque'] ?> <?= $fav['modele'] ?></h3>
                            <span class="<?= getCarScoreClass($fav['car_score']) ?> text-sm px-2 py-1 rounded-full">
                                ⭐ <?= $fav['car_score'] ?>/100
                            </span>
                        </div>
                        <p class="text-gray-500 text-sm"><?= $fav['annee'] ?> • <?= number_format($fav['kilometrage']) ?> km</p>
                        <p class="text-2xl font-bold text-blue-600 mt-2"><?= number_format($fav['prix']) ?> DH</p>
                        
                        <div class="flex gap-2 mt-4">
                            <a href="annonce.php?id=<?= $fav['annonce_id'] ?>" 
                               class="flex-1 bg-blue-600 text-white text-center py-2 rounded-lg hover:bg-blue-700">
                                Voir détails
                            </a>
                            <a href="?supprimer=<?= $fav['id'] ?>" 
                               onclick="return confirm('Retirer des favoris ?')"
                               class="bg-red-100 text-red-600 px-4 py-2 rounded-lg hover:bg-red-200">
                                <i class="fas fa-trash"></i>
                            </a>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <div class="bg-white rounded-xl shadow-lg p-12 text-center">
            <i class="fas fa-heart text-6xl text-gray-300 mb-4"></i>
            <p class="text-gray-500">Vous n'avez pas encore de favoris.</p>
            <a href="annonces.php" class="inline-block mt-4 bg-blue-600 text-white px-6 py-2 rounded-lg hover:bg-blue-700">
                Découvrir des annonces
            </a>
        </div>
    <?php endif; ?>
</div>

<?php require_once '../includes/footer.php'; ?>
