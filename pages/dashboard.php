<?php
require_once '../includes/header.php';
require_once '../includes/functions.php';

if(!isset($_SESSION['user_id'])) {
    header('Location: /auth/login.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$user_role = $_SESSION['user_role'];

// Statistiques utilisateur
$stmt = $pdo->prepare("SELECT COUNT(*) FROM annonces WHERE utilisateur_id = ?");
$stmt->execute([$user_id]);
$nb_annonces = $stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT SUM(nb_vues) FROM annonces WHERE utilisateur_id = ?");
$stmt->execute([$user_id]);
$total_vues = $stmt->fetchColumn() ?: 0;

$stmt = $pdo->prepare("SELECT AVG(car_score) FROM annonces WHERE utilisateur_id = ? AND car_score > 0");
$stmt->execute([$user_id]);
$car_score_moyen = round($stmt->fetchColumn() ?: 0);

$stmt = $pdo->prepare("SELECT COUNT(*) FROM messages WHERE destinataire_id = ? AND lu = 0");
$stmt->execute([$user_id]);
$messages_non_lus = $stmt->fetchColumn();

// Derniers messages
$stmt = $pdo->prepare("
    SELECT m.*, u.nom as expediteur_nom, a.marque, a.modele
    FROM messages m
    JOIN utilisateurs u ON m.expediteur_id = u.id
    LEFT JOIN annonces a ON m.annonce_id = a.id
    WHERE m.destinataire_id = ?
    ORDER BY m.created_at DESC
    LIMIT 5
");
$stmt->execute([$user_id]);
$derniers_messages = $stmt->fetchAll();
?>

<div class="max-w-7xl mx-auto fade-in">
    <div class="flex justify-between items-center mb-6">
        <h1 class="text-3xl font-bold text-gray-800">
            <i class="fas fa-tachometer-alt text-blue-600"></i> Dashboard
        </h1>
        <div class="text-gray-500"><?= date('d/m/Y') ?></div>
    </div>

    <!-- Actions rapides (avec Comparer) -->
    <div class="bg-white rounded-xl shadow-lg p-6 mb-8">
        <h2 class="text-xl font-bold mb-4">⚡ Actions rapides</h2>
        <div class="flex flex-wrap gap-3">
            <?php if($user_role == 'vendeur' || $user_role == 'admin'): ?>
                <a href="ajouter_avance.php" class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700"><i class="fas fa-plus"></i> Publier une annonce</a>
                <a href="mes_annonces.php" class="bg-gray-200 text-gray-700 px-4 py-2 rounded-lg hover:bg-gray-300"><i class="fas fa-list"></i> Gérer mes annonces</a>
            <?php endif; ?>
            <a href="favoris.php" class="bg-gray-200 text-gray-700 px-4 py-2 rounded-lg hover:bg-gray-300"><i class="fas fa-heart"></i> Mes favoris</a>
            <a href="messagerie.php" class="bg-gray-200 text-gray-700 px-4 py-2 rounded-lg hover:bg-gray-300"><i class="fas fa-envelope"></i> Messagerie</a>
            <a href="comparer.php" class="bg-gray-200 text-gray-700 px-4 py-2 rounded-lg hover:bg-gray-300"><i class="fas fa-chart-line"></i> Comparer des véhicules</a>
        </div>
    </div>

    <!-- Derniers messages -->
    <div class="grid grid-cols-1 gap-6 mb-8">
        <div class="bg-white rounded-xl shadow-lg p-6">
            <div class="flex justify-between items-center mb-4"><h2 class="text-lg font-bold">💬 Derniers messages</h2><a href="messagerie.php" class="text-blue-600 text-sm">Voir tout</a></div>
            <?php if(count($derniers_messages) > 0): ?>
                <div class="space-y-3">
                    <?php foreach($derniers_messages as $msg): ?>
                        <div class="flex items-center gap-3 p-3 <?= $msg['lu'] ? 'bg-gray-50' : 'bg-blue-50' ?> rounded-lg">
                            <div class="w-10 h-10 bg-blue-100 rounded-full flex items-center justify-center"><i class="fas fa-user text-blue-600"></i></div>
                            <div class="flex-1"><p class="font-semibold"><?= htmlspecialchars($msg['expediteur_nom']) ?></p><p class="text-sm text-gray-600 truncate"><?= substr(htmlspecialchars($msg['contenu']), 0, 50) ?>...</p><p class="text-xs text-gray-400"><?= date('d/m H:i', strtotime($msg['created_at'])) ?></p></div>
                            <?php if(!$msg['lu']): ?><span class="text-xs bg-red-500 text-white px-2 py-1 rounded-full">Nouveau</span><?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <p class="text-gray-500 text-center py-4">Aucun message.</p>
            <?php endif; ?>
        </div>
    </div>

    <!-- Cartes statistiques (déplacées en bas) -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
        <div class="bg-white rounded-xl shadow-lg p-6 border-l-4 border-blue-500">
            <div class="flex items-center justify-between">
                <div><p class="text-gray-500 text-sm">Mes annonces</p><p class="text-3xl font-bold"><?= $nb_annonces ?></p></div>
                <i class="fas fa-car text-4xl text-blue-500 opacity-50"></i>
            </div>
            <a href="mes_annonces.php" class="text-sm text-blue-600 mt-2 inline-block">Voir toutes →</a>
        </div>
        <div class="bg-white rounded-xl shadow-lg p-6 border-l-4 border-green-500">
            <div class="flex items-center justify-between">
                <div><p class="text-gray-500 text-sm">Vues totales</p><p class="text-3xl font-bold"><?= number_format($total_vues) ?></p></div>
                <i class="fas fa-eye text-4xl text-green-500 opacity-50"></i>
            </div>
            <p class="text-xs text-gray-400 mt-2">Sur toutes vos annonces</p>
        </div>
        <div class="bg-white rounded-xl shadow-lg p-6 border-l-4 border-yellow-500">
            <div class="flex items-center justify-between">
                <div><p class="text-gray-500 text-sm">Car Score moyen</p><p class="text-3xl font-bold"><?= $car_score_moyen ?>/100</p></div>
                <i class="fas fa-star text-4xl text-yellow-500 opacity-50"></i>
            </div>
            <div class="mt-2 bg-gray-200 rounded-full h-2"><div class="bg-yellow-500 rounded-full h-2" style="width: <?= $car_score_moyen ?>%"></div></div>
        </div>
        <div class="bg-white rounded-xl shadow-lg p-6 border-l-4 border-purple-500">
            <div class="flex items-center justify-between">
                <div><p class="text-gray-500 text-sm">Messages non lus</p><p class="text-3xl font-bold"><?= $messages_non_lus ?></p></div>
                <i class="fas fa-envelope text-4xl text-purple-500 opacity-50"></i>
            </div>
            <a href="messagerie.php" class="text-sm text-purple-600 mt-2 inline-block">Voir mes messages →</a>
        </div>
    </div>

    <!-- Section Admin -->
    <?php if($user_role == 'admin'): ?>
    <div class="mt-8 bg-gradient-to-r from-red-500 to-red-600 rounded-xl shadow-lg p-6 text-white">
        <div class="flex justify-between items-center"><div><h2 class="text-xl font-bold">👑 Accès administrateur</h2><p class="text-red-100">Gérez tous les utilisateurs, annonces et signalements</p></div><a href="/admin/dashboard.php" class="bg-white text-red-600 px-6 py-2 rounded-lg hover:bg-gray-100">Admin Panel</a></div>
    </div>
    <?php endif; ?>
</div>

<?php require_once '../includes/footer.php'; ?>
