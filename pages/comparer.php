<?php
require_once '../includes/header.php';
require_once '../api/quick_sell_index.php';
require_once '../includes/functions.php';

$ids = isset($_GET['ids']) ? $_GET['ids'] : [];
if(!is_array($ids)) $ids = [$ids];

$annonces = [];
foreach($ids as $id) {
    $stmt = $pdo->prepare("
        SELECT a.*, u.nom as vendeur_nom, u.est_verifie as vendeur_verifie
        FROM annonces a
        JOIN utilisateurs u ON a.utilisateur_id = u.id
        WHERE a.id = ? AND a.statut = 'active'
    ");
    $stmt->execute([$id]);
    $annonce = $stmt->fetch();
    if($annonce) {
        $annonce['quick_sell'] = calculerQuickSellIndex($annonce, $pdo);
        $annonces[] = $annonce;
    }
}

// Rechercher des annonces pour comparaison
$search_results = [];
if(isset($_GET['search'])) {
    $search = '%' . $_GET['search'] . '%';
    $stmt = $pdo->prepare("
        SELECT id, marque, modele, annee, prix, car_score, kilometrage
        FROM annonces 
        WHERE (marque LIKE ? OR modele LIKE ?) AND statut = 'active'
        LIMIT 10
    ");
    $stmt->execute([$search, $search]);
    $search_results = $stmt->fetchAll();
}
?>

<div class="max-w-7xl mx-auto fade-in">
    <h1 class="text-3xl font-bold mb-6">⚡ Comparateur de véhicules</h1>
    
    <!-- Ajouter des véhicules -->
    <div class="bg-white rounded-xl shadow-lg p-6 mb-8">
        <h2 class="text-lg font-bold mb-4">Comparer jusqu'à 3 véhicules</h2>
        
        <div class="flex flex-wrap gap-2 mb-4">
            <?php foreach($annonces as $annonce): ?>
                <div class="bg-blue-100 text-blue-700 px-3 py-1 rounded-full flex items-center gap-2">
                    <?= $annonce['marque'] ?> <?= $annonce['modele'] ?>
                    <a href="?ids=<?= implode(',', array_filter($ids, function($id) use ($annonce) { return $id != $annonce['id']; })) ?>" 
                       class="text-red-500 hover:text-red-700">&times;</a>
                </div>
            <?php endforeach; ?>
            
            <?php if(count($annonces) < 3): ?>
                <form method="GET" action="" class="flex gap-2">
                    <input type="text" name="search" placeholder="Rechercher une voiture..."
                           class="border rounded-lg px-3 py-1 text-sm">
                    <button type="submit" class="bg-gray-200 px-3 py-1 rounded-lg text-sm">+</button>
                </form>
            <?php endif; ?>
        </div>
        
        <?php if(!empty($search_results)): ?>
            <div class="border-t pt-4">
                <p class="text-sm text-gray-600 mb-2">Sélectionnez un véhicule :</p>
                <div class="flex flex-wrap gap-2">
                    <?php foreach($search_results as $result): ?>
                        <a href="?ids=<?= implode(',', array_merge($ids, [$result['id']])) ?>" 
                           class="bg-gray-100 hover:bg-gray-200 px-3 py-1 rounded-lg text-sm">
                            <?= $result['marque'] ?> <?= $result['modele'] ?> 
                            (<?= $result['annee'] ?> - <?= number_format($result['prix']) ?> DH)
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>
    
    <!-- Tableau comparatif -->
    <?php if(count($annonces) > 0): ?>
        <div class="overflow-x-auto">
            <table class="w-full bg-white rounded-xl shadow-lg">
                <thead>
                    <tr class="bg-gray-50 border-b">
                        <th class="px-6 py-4 text-left">Caractéristique</th>
                        <?php foreach($annonces as $annonce): ?>
                            <th class="px-6 py-4 text-center"><?= $annonce['marque'] ?> <?= $annonce['modele'] ?></th>
                        <?php endforeach; ?>
                    </tr>
                </thead>
                <tbody class="divide-y">
                    <!-- Prix -->
                    <tr>
                        <td class="px-6 py-3 font-semibold">💰 Prix</td>
                        <?php foreach($annonces as $annonce): ?>
                            <td class="px-6 py-3 text-center font-bold text-blue-600">
                                <?= number_format($annonce['prix']) ?> DH
                            </td>
                        <?php endforeach; ?>
                    </tr>
                    
                    <!-- Car Score -->
                    <tr>
                        <td class="px-6 py-3 font-semibold">⭐ Car Score</td>
                        <?php foreach($annonces as $annonce): ?>
                            <td class="px-6 py-3 text-center">
                                <span class="<?= getCarScoreClass($annonce['car_score']) ?> px-3 py-1 rounded-full">
                                    <?= $annonce['car_score'] ?>/100
                                </span>
                            </td>
                        <?php endforeach; ?>
                    </tr>
                    
                    <!-- Quick Sell Index -->
                    <tr>
                        <td class="px-6 py-3 font-semibold">⚡ Quick Sell</td>
                        <?php foreach($annonces as $annonce): ?>
                            <td class="px-6 py-3 text-center">
                                <div class="inline-block">
                                    <div class="text-2xl"><?= $annonce['quick_sell']['icone'] ?></div>
                                    <div class="text-sm font-semibold"><?= $annonce['quick_sell']['index'] ?>/100</div>
                                    <div class="text-xs text-gray-500"><?= $annonce['quick_sell']['temps_estime'] ?></div>
                                </div>
                            </td>
                        <?php endforeach; ?>
                    </tr>
                    
                    <!-- Année -->
                    <tr>
                        <td class="px-6 py-3 font-semibold">📅 Année</td>
                        <?php foreach($annonces as $annonce): ?>
                            <td class="px-6 py-3 text-center"><?= $annonce['annee'] ?></td>
                        <?php endforeach; ?>
                    </tr>
                    
                    <!-- Kilométrage -->
                    <tr>
                        <td class="px-6 py-3 font-semibold">📊 Kilométrage</td>
                        <?php foreach($annonces as $annonce): ?>
                            <td class="px-6 py-3 text-center"><?= number_format($annonce['kilometrage']) ?> km</td>
                        <?php endforeach; ?>
                    </tr>
                    
                    <!-- Boîte -->
                    <tr>
                        <td class="px-6 py-3 font-semibold">⚙️ Boîte</td>
                        <?php foreach($annonces as $annonce): ?>
                            <td class="px-6 py-3 text-center"><?= $annonce['boite'] ?></td>
                        <?php endforeach; ?>
                    </tr>
                    
                    <!-- Carburant -->
                    <tr>
                        <td class="px-6 py-3 font-semibold">⛽ Carburant</td>
                        <?php foreach($annonces as $annonce): ?>
                            <td class="px-6 py-3 text-center"><?= $annonce['carburant'] ?></td>
                        <?php endforeach; ?>
                    </tr>
                    
                    <!-- Entretien -->
                    <tr>
                        <td class="px-6 py-3 font-semibold">📋 Entretien</td>
                        <?php foreach($annonces as $annonce): ?>
                            <td class="px-6 py-3 text-center">
                                <?php if($annonce['historique_entretien'] == 'oui'): ?>
                                    ✅ Suivi
                                <?php elseif($annonce['historique_entretien'] == 'partiel'): ?>
                                    ⚠️ Partiel
                                <?php else: ?>
                                    ❌ Non
                                <?php endif; ?>
                            </td>
                        <?php endforeach; ?>
                    </tr>
                    
                    <!-- Propriétaires -->
                    <tr>
                        <td class="px-6 py-3 font-semibold">👥 Propriétaires</td>
                        <?php foreach($annonces as $annonce): ?>
                            <td class="px-6 py-3 text-center"><?= $annonce['nb_proprietaires'] ?></td>
                        <?php endforeach; ?>
                    </tr>
                    
                    <!-- Accident -->
                    <tr>
                        <td class="px-6 py-3 font-semibold">⚠️ Accident</td>
                        <?php foreach($annonces as $annonce): ?>
                            <td class="px-6 py-3 text-center">
                                <?= $annonce['accident'] ? '⚠️ Oui' : '✅ Non' ?>
                            </td>
                        <?php endforeach; ?>
                    </tr>
                    
                    <!-- Vendeur vérifié -->
                    <tr>
                        <td class="px-6 py-3 font-semibold">✅ Vendeur vérifié</td>
                        <?php foreach($annonces as $annonce): ?>
                            <td class="px-6 py-3 text-center">
                                <?= $annonce['vendeur_verifie'] ? '✅ Oui' : '🔍 Non' ?>
                            </td>
                        <?php endforeach; ?>
                    </tr>
                    
                    <!-- Prix futur (1 an) -->
                    <tr>
                        <td class="px-6 py-3 font-semibold">📉 Valeur dans 1 an</td>
                        <?php foreach($annonces as $annonce): ?>
                            <td class="px-6 py-3 text-center"><?= number_format($annonce['prix_un_an'] ?: round($annonce['prix'] * 0.85)) ?> DH</td>
                        <?php endforeach; ?>
                    </tr>
                    
                    <!-- Prix futur (3 ans) -->
                    <tr>
                        <td class="px-6 py-3 font-semibold">📉 Valeur dans 3 ans</td>
                        <?php foreach($annonces as $annonce): ?>
                            <td class="px-6 py-3 text-center"><?= number_format($annonce['prix_trois_ans'] ?: round($annonce['prix'] * 0.85 * 0.85 * 0.85)) ?> DH</td>
                        <?php endforeach; ?>
                    </tr>
                    
                    <!-- Actions -->
                    <tr class="bg-gray-50">
                        <td class="px-6 py-4 font-semibold">🔗 Actions</td>
                        <?php foreach($annonces as $annonce): ?>
                            <td class="px-6 py-4 text-center">
                                <a href="annonce.php?id=<?= $annonce['id'] ?>" class="text-blue-600 hover:underline block mb-1">
                                    Voir détails
                                </a>
                                <a href="messagerie.php?to=<?= $annonce['utilisateur_id'] ?>&annonce=<?= $annonce['id'] ?>" 
                                   class="text-green-600 hover:underline text-sm">
                                    Contacter
                                </a>
                            </td>
                        <?php endforeach; ?>
                    </tr>
                </tbody>
            </table>
        </div>
        
        <!-- Meilleur choix recommandé -->
        <?php
        $best = null;
        foreach($annonces as $annonce) {
            if(!$best || $annonce['quick_sell']['index'] > $best['quick_sell']['index']) {
                $best = $annonce;
            }
        }
        ?>
        
        <?php if($best): ?>
            <div class="mt-8 p-6 bg-green-50 border border-green-200 rounded-xl">
                <div class="flex items-center gap-3">
                    <div class="text-4xl">🏆</div>
                    <div>
                        <h3 class="text-xl font-bold text-green-700">Notre recommandation</h3>
                        <p class="text-green-600">
                            <?= $best['marque'] ?> <?= $best['modele'] ?> est le meilleur choix selon notre algorithme !
                        </p>
                        <p class="text-sm text-gray-600 mt-1">
                            Quick Sell Index: <?= $best['quick_sell']['index'] ?>/100 - <?= $best['quick_sell']['message'] ?>
                        </p>
                    </div>
                </div>
            </div>
        <?php endif; ?>
        
    <?php elseif(empty($ids)): ?>
        <div class="bg-white rounded-xl shadow-lg p-12 text-center">
            <i class="fas fa-chart-line text-6xl text-gray-300 mb-4"></i>
            <p class="text-gray-500">Sélectionnez des véhicules à comparer ci-dessus.</p>
        </div>
    <?php endif; ?>
</div>

<?php require_once '../includes/footer.php'; ?>
