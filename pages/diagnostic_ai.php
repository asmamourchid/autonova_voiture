<?php
require_once '../includes/header.php';
require_once '../includes/functions.php';

$resultat = null;
$marque = '';
$modele = '';
$annee = '';
$km = '';

if($_SERVER['REQUEST_METHOD'] == 'POST') {
    $marque = $_POST['marque'];
    $modele = $_POST['modele'];
    $annee = $_POST['annee'];
    $km = $_POST['kilometrage'];
    
    // Appeler la fonction de diagnostic AI
    $resultat = diagnosticAIAuto($marque, $modele, $annee, $km, $pdo);
}

// Liste des marques populaires
$marques_populaires = ['Renault', 'Dacia', 'Peugeot', 'Citroën', 'Volkswagen', 'Toyota', 'Hyundai', 'Kia', 'BMW', 'Mercedes', 'Audi'];
?>

<div class="max-w-5xl mx-auto fade-in">
    <div class="text-center mb-8">
        <h1 class="text-4xl font-bold text-gray-800 mb-3">
            🤖 Diagnostic AI Auto
        </h1>
        <p class="text-gray-600 text-lg">
            Analysez la fiabilité et les coûts cachés avant d'acheter
        </p>
    </div>
    
    <!-- Formulaire -->
    <div class="bg-white rounded-xl shadow-lg p-6 mb-8">
        <form method="POST" action="" class="grid grid-cols-1 md:grid-cols-5 gap-4">
            <div>
                <label class="block text-gray-700 text-sm mb-1">Marque</label>
                <select name="marque" required class="w-full border rounded-lg px-3 py-2">
                    <option value="">Sélectionnez</option>
                    <?php foreach($marques_populaires as $m): ?>
                        <option value="<?= $m ?>" <?= $marque == $m ? 'selected' : '' ?>><?= $m ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div>
                <label class="block text-gray-700 text-sm mb-1">Modèle</label>
                <input type="text" name="modele" required value="<?= htmlspecialchars($modele) ?>"
                       placeholder="Ex: Clio, Sandero, 208"
                       class="w-full border rounded-lg px-3 py-2">
            </div>
            
            <div>
                <label class="block text-gray-700 text-sm mb-1">Année</label>
                <select name="annee" required class="w-full border rounded-lg px-3 py-2">
                    <option value="">Sélectionnez</option>
                    <?php for($y = date('Y'); $y >= 2000; $y--): ?>
                        <option value="<?= $y ?>" <?= $annee == $y ? 'selected' : '' ?>><?= $y ?></option>
                    <?php endfor; ?>
                </select>
            </div>
            
            <div>
                <label class="block text-gray-700 text-sm mb-1">Kilométrage</label>
                <input type="number" name="kilometrage" required value="<?= htmlspecialchars($km) ?>"
                       placeholder="km"
                       class="w-full border rounded-lg px-3 py-2">
            </div>
            
            <div class="flex items-end">
                <button type="submit" class="w-full bg-blue-600 text-white py-2 rounded-lg hover:bg-blue-700">
                    <i class="fas fa-microphone"></i> Diagnostiquer
                </button>
            </div>
        </form>
    </div>
    
    <?php if($resultat): ?>
        <!-- Résultats -->
        <div class="space-y-6">
            <!-- Note d'achat -->
            <div class="bg-white rounded-xl shadow-lg p-6 text-center">
                <h2 class="text-xl font-bold mb-4">📊 Note d'achat</h2>
                <div class="inline-block">
                    <div class="relative w-40 h-40 mx-auto">
                        <svg class="w-40 h-40 transform -rotate-90">
                            <circle cx="80" cy="80" r="70" stroke="#e5e7eb" stroke-width="12" fill="none"/>
                            <circle cx="80" cy="80" r="70" stroke="<?= 
                                ($resultat['note_achat'] ?? 7) >= 8 ? '#22c55e' : 
                                (($resultat['note_achat'] ?? 7) >= 6 ? '#3b82f6' : 
                                (($resultat['note_achat'] ?? 7) >= 4 ? '#eab308' : '#ef4444')) 
                            ?>" stroke-width="12" fill="none"
                            stroke-dasharray="<?= (($resultat['note_achat'] ?? 7) * 440 / 10) ?> 440"/>
                        </svg>
                        <div class="absolute inset-0 flex items-center justify-center">
                            <span class="text-5xl font-bold"><?= $resultat['note_achat'] ?? 7 ?></span>
                            <span class="text-xl text-gray-400">/10</span>
                        </div>
                    </div>
                </div>
                <p class="text-2xl font-bold mt-4 text-<?= 
                    ($resultat['note_achat_classe'] ?? 'moyen') == 'excellent' ? 'green' :
                    (($resultat['note_achat_classe'] ?? 'moyen') == 'bon' ? 'blue' :
                    (($resultat['note_achat_classe'] ?? 'moyen') == 'moyen' ? 'yellow' : 'red')) ?>-600">
                    <?= $resultat['recommandation_finale'] ?? 'À vérifier par un expert' ?>
                </p>
            </div>
            
            <!-- Fiabilité -->
            <div class="bg-white rounded-xl shadow-lg p-6">
                <h2 class="text-xl font-bold mb-4">🔧 Fiabilité du modèle</h2>
                <div class="flex items-center gap-4">
                    <div class="flex-1">
                        <div class="bg-gray-200 rounded-full h-4">
                            <div class="bg-<?= 
                                ($resultat['fiabilite'] ?? 7) >= 8 ? 'green' : 
                                (($resultat['fiabilite'] ?? 7) >= 6 ? 'blue' : 
                                (($resultat['fiabilite'] ?? 7) >= 4 ? 'yellow' : 'red')) 
                            ?>-500 rounded-full h-4" style="width: <?= ($resultat['fiabilite'] ?? 7) * 10 ?>%"></div>
                        </div>
                    </div>
                    <div class="text-right">
                        <span class="text-2xl font-bold"><?= $resultat['fiabilite'] ?? 7 ?>/10</span>
                        <p class="text-sm text-gray-500">Fiabilité <?= $resultat['fiabilite_classe'] ?? 'bonne' ?></p>
                    </div>
                </div>
            </div>
            
            <!-- Problèmes fréquents -->
            <?php if(!empty($resultat['problemes_probables'])): ?>
                <div class="bg-white rounded-xl shadow-lg p-6">
                    <h2 class="text-xl font-bold mb-4 flex items-center gap-2">
                        <i class="fas fa-exclamation-triangle text-yellow-500"></i>
                        Problèmes fréquents sur ce modèle
                    </h2>
                    <div class="space-y-3">
                        <?php foreach($resultat['problemes_probables'] as $probleme): ?>
                            <div class="border-l-4 border-yellow-500 pl-4 py-2">
                                <div class="flex justify-between items-start">
                                    <div>
                                        <p class="font-semibold"><?= htmlspecialchars($probleme['probleme'] ?? 'Problème inconnu') ?></p>
                                        <p class="text-sm text-gray-500">
                                            Apparaît vers <?= number_format($probleme['km'] ?? 0) ?> km
                                        </p>
                                    </div>
                                    <div class="text-right">
                                        <p class="font-bold text-red-600"><?= number_format($probleme['cout'] ?? 0) ?> DH</p>
                                        <p class="text-xs text-gray-500">Probabilité: <?= $probleme['probabilite'] ?? 50 ?>%</p>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    
                    <?php if(($resultat['cout_reparation_total'] ?? 0) > 0): ?>
                        <div class="mt-4 p-3 bg-gray-50 rounded-lg">
                            <p class="text-sm">💰 Coût total estimé des réparations: 
                                <strong class="text-red-600"><?= number_format($resultat['cout_reparation_total'] ?? 0) ?> DH</strong>
                            </p>
                        </div>
                    <?php endif; ?>
                </div>
            <?php else: ?>
                <div class="bg-white rounded-xl shadow-lg p-6">
                    <div class="text-center text-green-600">
                        <i class="fas fa-check-circle text-4xl mb-2"></i>
                        <p>Aucun problème fréquent connu pour ce modèle !</p>
                    </div>
                </div>
            <?php endif; ?>
            
            <!-- Coûts d'entretien -->
            <div class="bg-white rounded-xl shadow-lg p-6">
                <h2 class="text-xl font-bold mb-4">💰 Coûts d'entretien estimés</h2>
                <div class="grid grid-cols-3 gap-4 text-center">
                    <div class="p-4 bg-gray-50 rounded-lg">
                        <p class="text-2xl font-bold text-blue-600"><?= number_format($resultat['cout_entretien_annuel'] ?? 3500) ?> DH</p>
                        <p class="text-sm text-gray-500">Par an</p>
                    </div>
                    <div class="p-4 bg-gray-50 rounded-lg">
                        <p class="text-2xl font-bold text-blue-600"><?= number_format(($resultat['cout_entretien_annuel'] ?? 3500) * 3) ?> DH</p>
                        <p class="text-sm text-gray-500">Sur 3 ans</p>
                    </div>
                    <div class="p-4 bg-gray-50 rounded-lg">
                        <p class="text-2xl font-bold text-blue-600"><?= number_format(($resultat['cout_entretien_annuel'] ?? 3500) / 12) ?> DH</p>
                        <p class="text-sm text-gray-500">Par mois</p>
                    </div>
                </div>
            </div>
            
            <!-- Conseils -->
            <div class="bg-white rounded-xl shadow-lg p-6">
                <h2 class="text-xl font-bold mb-4">💡 Conseils personnalisés</h2>
                <ul class="space-y-2">
                    <?php foreach($resultat['conseils'] ?? ['✅ Modèle recommandé - Bonne fiabilité générale'] as $conseil): ?>
                        <li class="flex items-center gap-2">
                            <i class="fas fa-check-circle text-blue-500"></i>
                            <span><?= $conseil ?></span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </div>
    <?php else: ?>
        <!-- Message initial -->
        <div class="bg-gradient-to-r from-blue-50 to-indigo-50 rounded-xl p-8 text-center">
            <i class="fas fa-robot text-6xl text-blue-400 mb-4"></i>
            <h3 class="text-xl font-semibold mb-2">Comment ça marche ?</h3>
            <p class="text-gray-600 max-w-lg mx-auto">
                Notre intelligence artificielle analyse les données de fiabilité, 
                les problèmes connus et les coûts d'entretien pour vous donner 
                une recommandation d'achat objective.
            </p>
        </div>
    <?php endif; ?>
</div>

<?php
// Fonction de diagnostic AI
function diagnosticAIAuto($marque, $modele, $annee, $kilometrage, $pdo) {
    $resultat = [
        'note_achat' => 7,
        'note_achat_classe' => 'bon',
        'fiabilite' => 7,
        'fiabilite_classe' => 'bonne',
        'problemes_probables' => [],
        'cout_reparation_total' => 0,
        'cout_entretien_annuel' => 3500,
        'recommandation_finale' => '⚠️ À vérifier par un expert',
        'conseils' => ['✅ Modèle recommandé - Bonne fiabilité générale']
    ];
    
    // Calcul de la fiabilité selon la marque
    $fiabilite_marques = [
        'Toyota' => 9, 'Honda' => 9, 'Hyundai' => 8, 'Kia' => 8,
        'BMW' => 7, 'Mercedes' => 7, 'Audi' => 7, 'Volkswagen' => 7,
        'Renault' => 6, 'Peugeot' => 6, 'Citroën' => 6, 'Dacia' => 7
    ];
    
    $fiabilite = $fiabilite_marques[$marque] ?? 6;
    $resultat['fiabilite'] = $fiabilite;
    
    if($fiabilite >= 8) {
        $resultat['fiabilite_classe'] = 'excellente';
        $resultat['note_achat'] = 8.5;
        $resultat['recommandation_finale'] = '✅ Achat recommandé - Très bonne fiabilité';
    } elseif($fiabilite >= 6) {
        $resultat['fiabilite_classe'] = 'bonne';
        $resultat['note_achat'] = 7;
        $resultat['recommandation_finale'] = '⚠️ À vérifier par un expert - Fiabilité correcte';
    } else {
        $resultat['fiabilite_classe'] = 'moyenne';
        $resultat['note_achat'] = 5;
        $resultat['recommandation_finale'] = '❌ Déconseillé - Mauvaise fiabilité';
        $resultat['conseils'][] = '🔴 Modèle réputé peu fiable - Prudence recommandée';
    }
    
    // Ajustement selon l'âge
    $age = date('Y') - $annee;
    if($age > 10) {
        $resultat['conseils'][] = '📊 Voiture ancienne - Prévoyez un budget entretien important';
        $resultat['note_achat'] -= 1;
    } elseif($age > 5) {
        $resultat['conseils'][] = '🔧 Voiture d\'âge moyen - Vérifier l\'historique d\'entretien';
    }
    
    // Ajustement selon kilométrage
    if($kilometrage > 200000) {
        $resultat['conseils'][] = ' Kilométrage très élevé - Attention aux grosses réparations';
        $resultat['note_achat'] -= 1.5;
    } elseif($kilometrage > 150000) {
        $resultat['conseils'][] = '🔧 Kilométrage élevé - Prévoyez une inspection approfondie';
        $resultat['note_achat'] -= 0.5;
    }
    
    // Problèmes fréquents selon marque/modèle
    if($marque == 'Renault' && $modele == 'Clio') {
        $resultat['problemes_probables'][] = ['probleme' => 'Problème de cardan', 'cout' => 2500, 'km' => 120000, 'probabilite' => 70];
        $resultat['cout_reparation_total'] += 2500;
    }
    if($marque == 'Dacia' && $modele == 'Sandero') {
        $resultat['problemes_probables'][] = ['probleme' => 'Embrayage fragile', 'cout' => 2200, 'km' => 90000, 'probabilite' => 65];
        $resultat['cout_reparation_total'] += 2200;
    }
    if($marque == 'Peugeot' && $modele == '208') {
        $resultat['problemes_probables'][] = ['probleme' => 'Problème AdBlue', 'cout' => 3500, 'km' => 80000, 'probabilite' => 75];
        $resultat['cout_reparation_total'] += 3500;
    }
    
    // Coût entretien annuel
    $resultat['cout_entretien_annuel'] = ($fiabilite >= 8) ? 3000 : (($fiabilite >= 6) ? 4000 : 5500);
    
    return $resultat;
}
?>

<?php require_once '../includes/footer.php'; ?>
