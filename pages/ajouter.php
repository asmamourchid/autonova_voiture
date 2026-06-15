<?php
require_once '../includes/header.php';
require_once '../includes/functions.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Récupérer l'annonce
$stmt = $pdo->prepare("
    SELECT a.*, u.nom as vendeur_nom, u.email as vendeur_email, 
           u.telephone as vendeur_telephone, u.ville as vendeur_ville,
           u.est_verifie as vendeur_verifie, u.note_moyenne as vendeur_note,
           u.date_inscription as vendeur_inscription
    FROM annonces a
    JOIN utilisateurs u ON a.utilisateur_id = u.id
    WHERE a.id = ? AND a.statut = 'active'
");
$stmt->execute([$id]);
$annonce = $stmt->fetch();

if(!$annonce) {
    header('Location: annonces.php');
    exit();
}

// Incrémenter le nombre de vues
$stmt = $pdo->prepare("UPDATE annonces SET nb_vues = nb_vues + 1 WHERE id = ?");
$stmt->execute([$id]);

// Vérifier si dans les favoris
$is_favori = false;
if(isset($_SESSION['user_id'])) {
    $stmt = $pdo->prepare("SELECT id FROM favoris WHERE utilisateur_id = ? AND annonce_id = ?");
    $stmt->execute([$_SESSION['user_id'], $id]);
    $is_favori = $stmt->fetch();
}

// Ajouter/retirer des favoris
if(isset($_GET['favori'])) {
    if($_GET['favori'] == 'add') {
        $stmt = $pdo->prepare("INSERT INTO favoris (utilisateur_id, annonce_id) VALUES (?, ?)");
        $stmt->execute([$_SESSION['user_id'], $id]);
    } elseif($_GET['favori'] == 'remove') {
        $stmt = $pdo->prepare("DELETE FROM favoris WHERE utilisateur_id = ? AND annonce_id = ?");
        $stmt->execute([$_SESSION['user_id'], $id]);
    }
    header("Location: annonce.php?id=$id");
    exit();
}

// Calcul des prix futurs si non définis
if(!$annonce['prix_un_an']) {
    $prix_futurs = estimerPrixFutur($annonce['prix_recommande'] ?: $annonce['prix'], 3);
    $annonce['prix_un_an'] = $prix_futurs[1];
    $annonce['prix_trois_ans'] = $prix_futurs[3];
}

// Vérifier si suspecte
$est_suspecte = false;
if(function_exists('estAnnonceSuspecte')) {
    $est_suspecte = estAnnonceSuspecte($annonce, $pdo);
}
?>

<div class="max-w-6xl mx-auto fade-in">
    <!-- Navigation -->
    <div class="mb-4">
        <a href="annonces.php" class="text-blue-600 hover:underline">
            <i class="fas fa-arrow-left"></i> Retour aux annonces
        </a>
    </div>
    
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Colonne gauche: Images et infos principales -->
        <div class="lg:col-span-2">
            <!-- Image principale -->
            <div class="bg-gray-200 rounded-xl h-96 flex items-center justify-center mb-4">
                <i class="fas fa-car text-8xl text-gray-400"></i>
            </div>
            
            <!-- Titre et prix -->
            <div class="bg-white rounded-xl shadow-lg p-6 mb-6">
                <div class="flex justify-between items-start mb-4">
                    <div>
                        <h1 class="text-3xl font-bold"><?= htmlspecialchars($annonce['marque']) ?> <?= htmlspecialchars($annonce['modele']) ?></h1>
                        <div class="flex items-center gap-2 mt-2">
                            <span class="text-gray-500"><?= $annonce['annee'] ?></span>
                            <span class="text-gray-300">•</span>
                            <span class="text-gray-500"><?= number_format($annonce['kilometrage']) ?> km</span>
                        </div>
                    </div>
                    <div class="text-right">
                        <p class="text-3xl font-bold text-blue-600"><?= number_format($annonce['prix']) ?> DH</p>
                        <p class="text-sm text-gray-500">Prix conseillé: <?= number_format($annonce['prix_recommande']) ?> DH</p>
                    </div>
                </div>
                
                <!-- Car Score -->
                <div class="border-t pt-4">
                    <div class="flex items-center justify-between mb-2">
                        <span class="font-semibold">⭐ Car Score</span>
                        <span class="px-3 py-1 rounded-full font-semibold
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
            <div class="bg-white rounded-xl shadow-lg p-6 mb-6">
                <h2 class="text-xl font-bold mb-4">📝 Description</h2>
                <p class="text-gray-700"><?= nl2br(htmlspecialchars($annonce['description'] ?: 'Aucune description fournie.')) ?></p>
            </div>
            
            <!-- Caractéristiques techniques -->
            <div class="bg-white rounded-xl shadow-lg p-6 mb-6">
                <h2 class="text-xl font-bold mb-4">🔧 Caractéristiques techniques</h2>
                <div class="grid grid-cols-2 gap-4">
                    <div class="flex items-center gap-2">
                        <i class="fas fa-cog text-gray-400 w-6"></i>
                        <span class="text-gray-600">Boîte:</span>
                        <span class="font-semibold"><?= $annonce['boite'] ?: 'Non spécifiée' ?></span>
                    </div>
                    <div class="flex items-center gap-2">
                        <i class="fas fa-gas-pump text-gray-400 w-6"></i>
                        <span class="text-gray-600">Carburant:</span>
                        <span class="font-semibold"><?= $annonce['carburant'] ?: 'Non spécifié' ?></span>
                    </div>
                    <div class="flex items-center gap-2">
                        <i class="fas fa-palette text-gray-400 w-6"></i>
                        <span class="text-gray-600">Couleur:</span>
                        <span class="font-semibold"><?= $annonce['couleur'] ?: 'Non spécifiée' ?></span>
                    </div>
                    <div class="flex items-center gap-2">
                        <i class="fas fa-horse text-gray-400 w-6"></i>
                        <span class="text-gray-600">Puissance:</span>
                        <span class="font-semibold"><?= $annonce['puissance'] ?: 'Non spécifiée' ?> CV</span>
                    </div>
                    <div class="flex items-center gap-2">
                        <i class="fas fa-clipboard-list text-gray-400 w-6"></i>
                        <span class="text-gray-600">Entretien:</span>
                        <span class="font-semibold">
                            <?= $annonce['historique_entretien'] == 'oui' ? '✅ Suivi' : ($annonce['historique_entretien'] == 'partiel' ? '⚠️ Partiel' : '❌ Non disponible') ?>
                        </span>
                    </div>
                    <div class="flex items-center gap-2">
                        <i class="fas fa-users text-gray-400 w-6"></i>
                        <span class="text-gray-600">Propriétaires:</span>
                        <span class="font-semibold"><?= $annonce['nb_proprietaires'] ?></span>
                    </div>
                </div>
                
                <?php if($annonce['accident']): ?>
                    <div class="mt-4 p-3 bg-red-50 border border-red-200 rounded-lg">
                        <i class="fas fa-exclamation-triangle text-red-500"></i>
                        <span class="text-red-700">⚠️ Attention: La voiture a eu un accident.</span>
                    </div>
                <?php endif; ?>
                
                <?php if($est_suspecte): ?>
                    <div class="mt-4 p-3 bg-yellow-50 border border-yellow-200 rounded-lg">
                        <i class="fas fa-shield-alt text-yellow-500"></i>
                        <span class="text-yellow-700">⚠️ Cette annonce présente des signes suspects. Soyez vigilant.</span>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Carte de localisation - Marrakech -->
            <div class="bg-white rounded-xl shadow-lg p-6">
                <h2 class="text-xl font-bold mb-4">
                    <i class="fas fa-map-marker-alt text-red-500"></i> Localisation
                </h2>
                
                <!-- Carte OpenStreetMap (gratuit, pas besoin de clé API) -->
                <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
                <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
                
                <div id="osm-map" style="height: 300px; width: 100%; border-radius: 12px;"></div>
                
                <p class="text-sm text-gray-500 mt-2">
                    📍 <strong>Marrakech, Maroc</strong> - Quartier Gueliz / Hivernage
                </p>
                
                <div class="mt-3 flex gap-3">
                    <a href="https://www.google.com/maps/search/?api=1&query=31.6295,-7.9811" 
                       target="_blank"
                       class="inline-flex items-center gap-2 bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700">
                        <i class="fab fa-google"></i> Voir sur Google Maps
                    </a>
                    <a href="https://www.openstreetmap.org/?mlat=31.6295&mlon=-7.9811&zoom=13" 
                       target="_blank"
                       class="inline-flex items-center gap-2 bg-gray-200 text-gray-700 px-4 py-2 rounded-lg hover:bg-gray-300">
                        <i class="fas fa-map"></i> Ouvrir dans OpenStreetMap
                    </a>
                </div>
            </div>
        </div>
        
        <!-- Colonne droite: Vendeur et actions -->
        <div>
            <!-- Prix Predictor -->
            <div class="bg-gradient-to-r from-blue-500 to-blue-600 text-white rounded-xl shadow-lg p-6 mb-6">
                <h3 class="text-lg font-bold mb-3">📈 Estimation future</h3>
                <div class="space-y-2">
                    <div class="flex justify-between">
                        <span>Aujourd'hui:</span>
                        <span class="font-bold"><?= number_format($annonce['prix']) ?> DH</span>
                    </div>
                    <div class="flex justify-between">
                        <span>Dans 1 an:</span>
                        <span><?= number_format($annonce['prix_un_an']) ?> DH</span>
                    </div>
                    <div class="flex justify-between">
                        <span>Dans 3 ans:</span>
                        <span><?= number_format($annonce['prix_trois_ans']) ?> DH</span>
                    </div>
                </div>
                <p class="text-xs text-blue-100 mt-3">*Estimation basée sur une dépréciation de 15%/an</p>
            </div>
            
            <!-- Infos vendeur -->
            <div class="bg-white rounded-xl shadow-lg p-6 mb-6">
                <h3 class="text-lg font-bold mb-4">👤 Vendeur</h3>
                <div class="flex items-center gap-3 mb-3">
                    <div class="w-12 h-12 bg-blue-100 rounded-full flex items-center justify-center text-xl">
                        <?= strtoupper(substr($annonce['vendeur_nom'], 0, 1)) ?>
                    </div>
                    <div>
                        <p class="font-semibold"><?= htmlspecialchars($annonce['vendeur_nom']) ?></p>
                        <?php if($annonce['vendeur_verifie']): ?>
                            <span class="text-green-600 text-sm">✅ Vendeur vérifié</span>
                        <?php endif; ?>
                    </div>
                </div>
                
                <div class="space-y-2 text-sm">
                    <div class="flex items-center gap-2">
                        <i class="fas fa-star text-yellow-500 w-5"></i>
                        <span>Note: <?= $annonce['vendeur_note'] ?: 'N/A' ?>/5</span>
                    </div>
                    <div class="flex items-center gap-2">
                        <i class="fas fa-map-marker-alt text-gray-400 w-5"></i>
                        <span><?= $annonce['vendeur_ville'] ?: 'Non spécifiée' ?></span>
                    </div>
                    <div class="flex items-center gap-2">
                        <i class="fas fa-calendar-alt text-gray-400 w-5"></i>
                        <span>Membre depuis <?= date('m/Y', strtotime($annonce['vendeur_inscription'])) ?></span>
                    </div>
                </div>
                
                <?php if(isset($_SESSION['user_id']) && $_SESSION['user_id'] != $annonce['utilisateur_id']): ?>
                    <div class="mt-4">
                        <a href="messagerie.php?to=<?= $annonce['utilisateur_id'] ?>&annonce=<?= $annonce['id'] ?>"
                           class="block w-full bg-blue-600 text-white text-center py-2 rounded-lg hover:bg-blue-700">
                            <i class="fas fa-envelope"></i> Contacter le vendeur
                        </a>
                    </div>
                <?php endif; ?>
                
                <?php if($annonce['vendeur_telephone']): ?>
                    <div class="mt-3 p-3 bg-gray-50 rounded-lg">
                        <p class="text-xs text-gray-500 mb-1">📞 Téléphone:</p>
                        <p class="font-semibold"><?= $annonce['vendeur_telephone'] ?></p>
                    </div>
                <?php endif; ?>
            </div>
            
            <!-- Actions -->
            <div class="bg-white rounded-xl shadow-lg p-6">
                <h3 class="text-lg font-bold mb-4">⚡ Actions</h3>
                
                <?php if(isset($_SESSION['user_id'])): ?>
                    <?php if($is_favori): ?>
                        <a href="?id=<?= $id ?>&favori=remove" 
                           class="block w-full text-center bg-yellow-100 text-yellow-700 py-2 rounded-lg mb-3 hover:bg-yellow-200">
                            <i class="fas fa-heart"></i> Retirer des favoris
                        </a>
                    <?php else: ?>
                        <a href="?id=<?= $id ?>&favori=add" 
                           class="block w-full text-center bg-gray-100 text-gray-700 py-2 rounded-lg mb-3 hover:bg-gray-200">
                            <i class="far fa-heart"></i> Ajouter aux favoris
                        </a>
                    <?php endif; ?>
                    
                    <a href="comparer.php?ids[]=<?= $id ?>" 
                       class="block w-full text-center bg-gray-100 text-gray-700 py-2 rounded-lg mb-3 hover:bg-gray-200">
                        <i class="fas fa-chart-line"></i> Comparer ce véhicule
                    </a>
                    
                    <a href="diagnostic_ai.php?marque=<?= urlencode($annonce['marque']) ?>&modele=<?= urlencode($annonce['modele']) ?>&annee=<?= $annonce['annee'] ?>&km=<?= $annonce['kilometrage'] ?>" 
                       class="block w-full text-center bg-purple-100 text-purple-700 py-2 rounded-lg mb-3 hover:bg-purple-200">
                        <i class="fas fa-microphone"></i> Diagnostic AI
                    </a>
                <?php endif; ?>
                
                <!-- Signalement -->
                <button onclick="showSignalementModal()" 
                        class="block w-full text-center bg-red-50 text-red-600 py-2 rounded-lg hover:bg-red-100">
                    <i class="fas fa-flag"></i> Signaler l'annonce
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Modal Signalement -->
<div id="signalementModal" class="fixed inset-0 bg-black bg-opacity-50 hidden items-center justify-center z-50">
    <div class="bg-white rounded-xl p-6 max-w-md w-full mx-4">
        <h3 class="text-xl font-bold mb-4">🚨 Signaler cette annonce</h3>
        <form method="POST" action="signaler.php">
            <input type="hidden" name="annonce_id" value="<?= $id ?>">
            <div class="mb-4">
                <label class="block text-gray-700 mb-2">Motif *</label>
                <select name="motif" required class="w-full border rounded-lg px-4 py-2">
                    <option value="">Sélectionnez</option>
                    <option value="Prix suspect">💰 Prix suspect</option>
                    <option value="Fausse information">📋 Fausse information</option>
                    <option value="Photos non conformes">📷 Photos non conformes</option>
                    <option value="Véhicule déjà vendu">🚗 Véhicule déjà vendu</option>
                    <option value="Arnaque">⚠️ Arnaque</option>
                    <option value="Autre">📌 Autre</option>
                </select>
            </div>
            <div class="mb-4">
                <label class="block text-gray-700 mb-2">Description</label>
                <textarea name="description" rows="3" class="w-full border rounded-lg px-4 py-2"></textarea>
            </div>
            <div class="flex gap-3">
                <button type="submit" class="flex-1 bg-red-600 text-white py-2 rounded-lg hover:bg-red-700">
                    Signaler
                </button>
                <button type="button" onclick="hideSignalementModal()" class="flex-1 bg-gray-300 text-gray-700 py-2 rounded-lg hover:bg-gray-400">
                    Annuler
                </button>
            </div>
        </form>
    </div>
</div>

<script>
// Initialiser la carte OpenStreetMap
const map = L.map('osm-map').setView([31.6295, -7.9811], 13);

L.tileLayer('https://{s}.basemaps.cartocdn.com/light_all/{z}/{x}/{y}{r}.png', {
    attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> &copy; <a href="https://carto.com/">CARTO</a>',
    subdomains: 'abcd',
    maxZoom: 19
}).addTo(map);

// Ajouter un marqueur
const marker = L.marker([31.6295, -7.9811]).addTo(map);
marker.bindPopup(`
    <b>📍 Marrakech</b><br>
    Quartier Gueliz / Hivernage<br>
    <a href="https://www.google.com/maps/dir/?api=1&destination=31.6295,-7.9811" target="_blank">
        🗺️ Obtenir l'itinéraire
    </a>
`).openPopup();

function showSignalementModal() {
    document.getElementById('signalementModal').classList.add('flex');
    document.getElementById('signalementModal').classList.remove('hidden');
}

function hideSignalementModal() {
    document.getElementById('signalementModal').classList.remove('flex');
    document.getElementById('signalementModal').classList.add('hidden');
}
</script>

<?php require_once '../includes/footer.php'; ?>
