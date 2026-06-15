<?php
require_once 'verifier_admin.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Récupérer les infos de l'utilisateur
$stmt = $pdo->prepare("SELECT * FROM utilisateurs WHERE id = ?");
$stmt->execute([$id]);
$user = $stmt->fetch();

if(!$user) {
    header('Location: gestion_utilisateurs.php');
    exit();
}

// Récupérer ses annonces
$stmt = $pdo->prepare("
    SELECT * FROM annonces 
    WHERE utilisateur_id = ? 
    ORDER BY created_at DESC
");
$stmt->execute([$id]);
$annonces = $stmt->fetchAll();

// Récupérer ses évaluations
$stmt = $pdo->prepare("
    SELECT e.*, a.marque, a.modele, u.nom as evaluateur_nom
    FROM evaluations e
    JOIN annonces a ON e.annonce_id = a.id
    JOIN utilisateurs u ON e.evaluateur_id = u.id
    WHERE e.vendeur_id = ?
    ORDER BY e.created_at DESC
");
$stmt->execute([$id]);
$evaluations = $stmt->fetchAll();

// Récupérer ses signalements
$stmt = $pdo->prepare("
    SELECT s.*, a.marque, a.modele
    FROM signalements s
    JOIN annonces a ON s.annonce_id = a.id
    WHERE s.utilisateur_id = ?
    ORDER BY s.created_at DESC
");
$stmt->execute([$id]);
$signalements = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Détail utilisateur - Admin AutoNova</title>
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
            </a>
            <a href="gestion_signalements.php" class="flex items-center gap-3 p-3 hover:bg-gray-700 rounded-lg mb-2">
                <i class="fas fa-flag w-5"></i> Signalements
            </a>
            <hr class="my-4 border-gray-700">
            <a href="/auth/logout.php" class="flex items-center gap-3 p-3 hover:bg-red-600 rounded-lg">
                <i class="fas fa-sign-out-alt w-5"></i> Déconnexion
            </a>
        </nav>
    </div>

    <!-- Main content -->
    <div class="ml-64 flex-1 p-6">
        <div class="mb-6">
            <a href="gestion_utilisateurs.php" class="text-blue-600 hover:underline">
                <i class="fas fa-arrow-left"></i> Retour
            </a>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <!-- Infos utilisateur -->
            <div class="bg-white rounded-xl shadow-lg p-6">
                <div class="text-center mb-6">
                    <div class="w-24 h-24 bg-blue-100 rounded-full flex items-center justify-center mx-auto text-4xl">
                        <?= strtoupper(substr($user['nom'], 0, 1)) ?>
                    </div>
                    <h2 class="text-xl font-bold mt-3"><?= htmlspecialchars($user['nom']) ?></h2>
                    <p class="text-gray-500"><?= $user['email'] ?></p>
                    
                    <?php if($user['est_verifie']): ?>
                        <span class="inline-block mt-2 bg-green-100 text-green-700 px-3 py-1 rounded-full text-sm">
                            ✅ Vendeur vérifié
                        </span>
                    <?php endif; ?>
                </div>

                <div class="border-t pt-4 space-y-3">
                    <div class="flex justify-between">
                        <span class="text-gray-600">📞 Téléphone:</span>
                        <span class="font-semibold"><?= $user['telephone'] ?: 'Non renseigné' ?></span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-600">📍 Ville:</span>
                        <span class="font-semibold"><?= $user['ville'] ?: 'Non renseignée' ?></span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-600">👑 Rôle:</span>
                        <span class="font-semibold">
                            <?= $user['role'] == 'admin' ? 'Administrateur' : ($user['role'] == 'vendeur' ? 'Vendeur' : 'Acheteur') ?>
                        </span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-600">⭐ Note moyenne:</span>
                        <span class="font-semibold"><?= $user['note_moyenne'] ?: 'N/A' ?>/5</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-600">📊 Évaluations:</span>
                        <span class="font-semibold"><?= $user['nombre_evaluations'] ?> avis</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-600">📅 Inscrit le:</span>
                        <span class="font-semibold"><?= date('d/m/Y', strtotime($user['date_inscription'])) ?></span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-600">🕐 Dernière connexion:</span>
                        <span class="font-semibold"><?= $user['dernier_connexion'] ? date('d/m/Y H:i', strtotime($user['dernier_connexion'])) : 'Jamais' ?></span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-600">🔒 Statut:</span>
                        <span class="font-semibold">
                            <?php if($user['statut_compte'] == 'actif'): ?>
                                <span class="text-green-600">Actif</span>
                            <?php elseif($user['statut_compte'] == 'suspendu'): ?>
                                <span class="text-yellow-600">Suspendu</span>
                            <?php else: ?>
                                <span class="text-red-600">Bloqué</span>
                            <?php endif; ?>
                        </span>
                    </div>
                </div>
            </div>

            <!-- Annonces et activités -->
            <div class="lg:col-span-2 space-y-6">
                <!-- Annonces -->
                <div class="bg-white rounded-xl shadow-lg p-6">
                    <h3 class="text-lg font-bold mb-4">🚗 Annonces de l'utilisateur (<?= count($annonces) ?>)</h3>
                    
                    <?php if(count($annonces) > 0): ?>
                        <div class="space-y-3">
                            <?php foreach($annonces as $annonce): ?>
                                <div class="flex items-center justify-between p-3 bg-gray-50 rounded-lg">
                                    <div>
                                        <p class="font-semibold"><?= $annonce['marque'] ?> <?= $annonce['modele'] ?></p>
                                        <p class="text-sm text-gray-500"><?= number_format($annonce['prix']) ?> DH • <?= number_format($annonce['kilometrage']) ?> km</p>
                                    </div>
                                    <div class="flex gap-2">
                                        <span class="px-2 py-1 rounded-full text-xs
                                            <?= $annonce['statut'] == 'active' ? 'bg-green-100 text-green-700' : 'bg-gray-100 text-gray-500' ?>">
                                            <?= $annonce['statut'] ?>
                                        </span>
                                        <a href="/pages/annonce.php?id=<?= $annonce['id'] ?>" 
                                           class="text-blue-600 hover:underline text-sm">
                                            Voir
                                        </a>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <p class="text-gray-500 text-center py-4">Aucune annonce publiée</p>
                    <?php endif; ?>
                </div>

                <!-- Évaluations -->
                <div class="bg-white rounded-xl shadow-lg p-6">
                    <h3 class="text-lg font-bold mb-4">⭐ Évaluations reçues</h3>
                    
                    <?php if(count($evaluations) > 0): ?>
                        <div class="space-y-3">
                            <?php foreach($evaluations as $eval): ?>
                                <div class="p-3 bg-gray-50 rounded-lg">
                                    <div class="flex items-center justify-between">
                                        <div>
                                            <p class="font-semibold"><?= $eval['marque'] ?> <?= $eval['modele'] ?></p>
                                            <p class="text-sm text-gray-500">Par <?= $eval['evaluateur_nom'] ?></p>
                                        </div>
                                        <div class="flex items-center gap-1">
                                            <?php for($i = 1; $i <= 5; $i++): ?>
                                                <i class="fas fa-star <?= $i <= $eval['note'] ? 'text-yellow-500' : 'text-gray-300' ?> text-sm"></i>
                                            <?php endfor; ?>
                                        </div>
                                    </div>
                                    <p class="text-sm text-gray-600 mt-2"><?= htmlspecialchars($eval['commentaire']) ?></p>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <p class="text-gray-500 text-center py-4">Aucune évaluation</p>
                    <?php endif; ?>
                </div>

                <!-- Signalements -->
                <?php if(count($signalements) > 0): ?>
                    <div class="bg-white rounded-xl shadow-lg p-6">
                        <h3 class="text-lg font-bold mb-4 text-yellow-600">🚨 Signalements émis</h3>
                        <div class="space-y-3">
                            <?php foreach($signalements as $sig): ?>
                                <div class="p-3 bg-yellow-50 rounded-lg">
                                    <p class="font-semibold"><?= $sig['marque'] ?> <?= $sig['modele'] ?></p>
                                    <p class="text-sm text-gray-600">Motif: <?= $sig['motif'] ?></p>
                                    <p class="text-xs text-gray-400"><?= date('d/m/Y', strtotime($sig['created_at'])) ?></p>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

</body>
</html>
