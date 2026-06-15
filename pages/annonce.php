<?php
require_once '../includes/header.php';
require_once '../includes/functions.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

$stmt = $pdo->prepare("
    SELECT a.*, u.nom as vendeur_nom, u.email, u.telephone, u.ville,
           u.est_verifie, u.note_moyenne as vendeur_note, u.date_inscription
    FROM annonces a
    JOIN utilisateurs u ON a.utilisateur_id = u.id
    WHERE a.id = ?
");
$stmt->execute([$id]);
$annonce = $stmt->fetch();

if (!$annonce) {
    header('Location: annonces.php');
    exit();
}

// Sécurité : Si l'annonce n'est pas active, seul le propriétaire ou l'admin peut la voir
if ($annonce['statut'] !== 'active' && (!isset($_SESSION['user_id']) || $_SESSION['user_id'] != $annonce['utilisateur_id'])) {
    header('Location: annonces.php');
    exit();
}

$stmt = $pdo->prepare("UPDATE annonces SET nb_vues = nb_vues + 1 WHERE id = ?");
$stmt->execute([$id]);

$stmt = $pdo->prepare("SELECT * FROM photos_voiture WHERE annonce_id = ? ORDER BY ordre ASC");
$stmt->execute([$id]);
$photos = $stmt->fetchAll();

$prix_base = $annonce['prix_recommande'] ?: $annonce['prix'];
$annonce['prix_un_an'] = round($prix_base * 0.85);
$annonce['prix_trois_ans'] = round($prix_base * 0.85 * 0.85);

// ✅ On UTILISE la fonction mensualite() déjà déclarée dans functions.php
//    (ne pas la redéclarer ici)
?>

<div class="max-w-6xl mx-auto px-4 py-8">
    <?php if (isset($_GET['success'])): ?>
        <div class="bg-green-100 border-l-4 border-green-500 text-green-700 p-4 mb-6 rounded shadow-sm flex items-center gap-3 animate-bounce">
            <i class="fas fa-check-circle text-2xl"></i>
            <div>
                <p class="font-bold">Félicitations !</p>
                <p class="text-sm">Votre annonce a été publiée avec succès et est maintenant visible par tous.</p>
            </div>
        </div>
    <?php endif; ?>

    <a href="annonces.php" class="text-blue-600 hover:underline inline-flex items-center gap-1 mb-6">
        <i class="fas fa-arrow-left"></i> Retour aux annonces
    </a>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
        <!-- PHOTOS -->
        <div class="lg:col-span-2">
            <div class="bg-white rounded-2xl shadow-lg p-4">
                <?php if (count($photos) > 0): ?>
                    <div class="h-96 bg-gray-100 rounded-xl flex items-center justify-center overflow-hidden">
                        <img id="mainImage" src="<?= photoUrl($photos[0]['photo_path']) ?>" 
                             class="max-w-full max-h-full object-contain"
                             onerror="this.onerror=null; this.src='/assets/images/no-image.png';">
                    </div>
                    <?php if (count($photos) > 1): ?>
                        <div class="flex gap-2 mt-4 overflow-x-auto pb-2">
                            <?php foreach ($photos as $index => $photo): ?>
                                <img src="<?= photoUrl($photo['photo_path']) ?>" 
                                     onclick="document.getElementById('mainImage').src = this.src"
                                     class="w-20 h-20 object-cover rounded-lg cursor-pointer border-2 hover:border-blue-500 <?= $index == 0 ? 'border-blue-500' : 'border-transparent' ?>"
                                     onerror="this.onerror=null; this.src='/assets/images/no-image.png';">
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                    <p class="text-sm text-gray-500 mt-3 text-center"><?= count($photos) ?> photo(s)</p>
                <?php else: ?>
                    <div class="h-96 bg-gray-100 rounded-xl flex items-center justify-center">
                        <i class="fas fa-car text-8xl text-gray-400"></i>
                    </div>
                    <p class="text-center text-gray-400 mt-3">Aucune photo disponible</p>
                <?php endif; ?>
            </div>

            <!-- Titre et prix -->
            <div class="bg-white rounded-2xl shadow-lg p-6 mt-6">
                <div class="flex flex-col md:flex-row justify-between items-start gap-4">
                    <div>
                        <h1 class="text-3xl font-bold"><?= htmlspecialchars($annonce['marque']) ?> <?= htmlspecialchars($annonce['modele']) ?></h1>
                        <div class="flex flex-wrap gap-3 text-gray-500 mt-2">
                            <span><i class="fas fa-calendar"></i> <?= $annonce['annee'] ?></span>
                            <span><i class="fas fa-road"></i> <?= number_format($annonce['kilometrage']) ?> km</span>
                            <span><i class="fas fa-gas-pump"></i> <?= $annonce['carburant'] ?? 'Essence' ?></span>
                            <span><i class="fas fa-cog"></i> <?= $annonce['boite'] ?? 'Manuelle' ?></span>
                        </div>
                    </div>
                    <div class="text-right">
                        <p class="text-3xl font-bold text-blue-600"><?= number_format($annonce['prix']) ?> DH</p>
                        <?php if ($annonce['prix_recommande'] > 0): ?>
                            <p class="text-sm text-gray-500">Prix conseillé : <?= number_format($annonce['prix_recommande']) ?> DH</p>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Mensualité (appel à la fonction de functions.php) -->
                <?php if (function_exists('mensualite')): ?>
                    <div class="mt-4 p-3 bg-blue-50 rounded-xl">
                        <p class="text-sm text-blue-600">À partir de <span class="font-bold text-xl"><?= number_format(mensualite($annonce['prix'])) ?> DH</span>/mois</p>
                        <p class="text-xs text-gray-500">(Taux estimé 5% sur 60 mois)</p>
                    </div>
                <?php endif; ?>

                <!-- Car Score -->
                <div class="border-t pt-4 mt-4">
                    <div class="flex justify-between items-center mb-2">
                        <span class="font-semibold">⭐ Car Score</span>
                        <span class="px-3 py-1 rounded-full text-sm font-semibold
                            <?= $annonce['car_score'] >= 80 ? 'bg-green-100 text-green-700' :
                               ($annonce['car_score'] >= 60 ? 'bg-blue-100 text-blue-700' :
                               ($annonce['car_score'] >= 40 ? 'bg-yellow-100 text-yellow-700' : 'bg-red-100 text-red-700')) ?>">
                            <?= $annonce['car_score'] ?>/100
                        </span>
                    </div>
                    <div class="bg-gray-200 rounded-full h-2">
                        <div class="bg-blue-600 rounded-full h-2" style="width: <?= $annonce['car_score'] ?>%"></div>
                    </div>
                </div>
            </div>

            <!-- Description -->
            <div class="bg-white rounded-2xl shadow-lg p-6 mt-6">
                <h2 class="text-xl font-bold mb-3">📝 Description</h2>
                <p class="text-gray-700"><?= nl2br(htmlspecialchars($annonce['description'] ?: 'Aucune description fournie.')) ?></p>
            </div>

            <!-- Caractéristiques techniques -->
            <div class="bg-white rounded-2xl shadow-lg p-6 mt-6">
                <h2 class="text-xl font-bold mb-4">🔧 Caractéristiques techniques</h2>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div><i class="fas fa-cog w-5"></i> Boîte : <?= $annonce['boite'] ?: 'Non spécifiée' ?></div>
                    <div><i class="fas fa-gas-pump w-5"></i> Carburant : <?= $annonce['carburant'] ?: 'Non spécifié' ?></div>
                    <div><i class="fas fa-palette w-5"></i> Couleur : <?= $annonce['couleur'] ?: 'Non spécifiée' ?></div>
                    <div><i class="fas fa-horse w-5"></i> Puissance : <?= $annonce['puissance'] ?: 'Non spécifiée' ?> CV</div>
                    <div><i class="fas fa-clipboard-list w-5"></i> Entretien : <?= $annonce['historique_entretien'] == 'oui' ? 'Suivi' : ($annonce['historique_entretien'] == 'partiel' ? 'Partiel' : 'Non disponible') ?></div>
                    <div><i class="fas fa-users w-5"></i> Propriétaires : <?= $annonce['nb_proprietaires'] ?></div>
                </div>
                <?php if ($annonce['accident']): ?>
                    <div class="mt-4 p-3 bg-red-50 rounded-xl">
                        <i class="fas fa-exclamation-triangle text-red-500"></i> Attention : cette voiture a eu un accident déclaré.
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- VENDEUR + ESTIMATION -->
        <div>
            <div class="bg-white rounded-2xl shadow-lg p-6">
                <h3 class="text-lg font-bold mb-4">👤 Vendeur</h3>
                <div class="flex items-center gap-3">
                    <div class="w-12 h-12 bg-blue-100 rounded-full flex items-center justify-center text-xl font-bold text-blue-600">
                        <?= strtoupper(substr($annonce['vendeur_nom'], 0, 1)) ?>
                    </div>
                    <div>
                        <p class="font-semibold"><?= htmlspecialchars($annonce['vendeur_nom']) ?></p>
                        <?php if ($annonce['est_verifie']): ?>
                            <span class="text-xs text-green-600 bg-green-100 px-2 py-0.5 rounded-full">✓ Vérifié</span>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="mt-4 space-y-2 text-sm">
                    <div><i class="fas fa-star text-yellow-500 w-5"></i> Note : <?= $annonce['vendeur_note'] ?: 'Nouveau' ?> / 5</div>
                    <div><i class="fas fa-map-marker-alt text-red-400 w-5"></i> <?= $annonce['ville'] ?: 'Marrakech' ?></div>
                    <div><i class="fas fa-calendar-alt w-5"></i> Membre depuis <?= date('m/Y', strtotime($annonce['date_inscription'])) ?></div>
                </div>
                <?php if ($annonce['telephone']): ?>
                    <div class="mt-4 p-3 bg-gray-50 rounded-xl">
                        <p class="text-xs text-gray-500 mb-1">📞 Téléphone</p>
                        <p class="font-semibold"><?= $annonce['telephone'] ?></p>
                    </div>
                <?php endif; ?>
                <?php if (isset($_SESSION['user_id']) && $_SESSION['user_id'] != $annonce['utilisateur_id']): ?>
                    <a href="messagerie.php?to=<?= $annonce['utilisateur_id'] ?>&annonce=<?= $annonce['id'] ?>"
                       class="block mt-4 bg-blue-600 text-white text-center py-2 rounded-xl hover:bg-blue-700 transition">
                        <i class="fas fa-envelope"></i> Contacter le vendeur
                    </a>
                <?php endif; ?>
            </div>

            <div class="bg-gradient-to-r from-blue-600 to-indigo-600 text-white rounded-2xl shadow-lg p-6 mt-6">
                <h3 class="text-lg font-bold mb-3">📈 Estimation future</h3>
                <div class="space-y-1">
                    <div class="flex justify-between"><span>Aujourd'hui :</span><span class="font-bold"><?= number_format($annonce['prix']) ?> DH</span></div>
                    <div class="flex justify-between"><span>Dans 1 an :</span><span><?= number_format($annonce['prix_un_an']) ?> DH</span></div>
                    <div class="flex justify-between"><span>Dans 3 ans :</span><span><?= number_format($annonce['prix_trois_ans']) ?> DH</span></div>
                </div>
                <p class="text-xs mt-3 opacity-80">*Estimation basée sur une dépréciation de 15%/an</p>
            </div>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
