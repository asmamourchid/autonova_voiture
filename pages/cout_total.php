<?php
require_once '../includes/header.php';
require_once '../api/cout_total_calculator.php';

$resultat = null;
$marque = '';
$prix = '';
$carburant = '';
$consommation = '';
$km_annuel = '';
$annee = '';

if($_SERVER['REQUEST_METHOD'] == 'POST') {
    $marque = $_POST['marque'];
    $prix = $_POST['prix'];
    $carburant = $_POST['carburant'];
    $consommation = $_POST['consommation'];
    $km_annuel = $_POST['km_annuel'];
    $annee = $_POST['annee'];
    
    $resultat = calculerCoutTotal($prix, $carburant, $consommation, $km_annuel, $annee, $marque);
}

$marques = ['Renault', 'Dacia', 'Peugeot', 'Volkswagen', 'Toyota', 'Hyundai', 'BMW', 'Mercedes'];
?>

<div class="max-w-5xl mx-auto fade-in">
    <div class="text-center mb-8">
        <h1 class="text-4xl font-bold text-gray-800 mb-3">
            💰 Calculateur de coût total
        </h1>
        <p class="text-gray-600 text-lg">
            Découvrez le vrai coût d'une voiture (assurance, carburant, entretien...)
        </p>
    </div>
    
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
        <!-- Formulaire -->
        <div class="bg-white rounded-xl shadow-lg p-6">
            <h2 class="text-xl font-bold mb-4">📝 Informations du véhicule</h2>
            
            <form method="POST" action="" class="space-y-4">
                <div>
                    <label class="block text-gray-700 mb-1">Marque</label>
                    <select name="marque" required class="w-full border rounded-lg px-4 py-2">
                        <option value="">Sélectionnez</option>
                        <?php foreach($marques as $m): ?>
                            <option value="<?= $m ?>" <?= $marque == $m ? 'selected' : '' ?>><?= $m ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div>
                    <label class="block text-gray-700 mb-1">Prix d'achat (DH)</label>
                    <input type="number" name="prix" required value="<?= $prix ?>" 
                           class="w-full border rounded-lg px-4 py-2">
                </div>
                
                <div>
                    <label class="block text-gray-700 mb-1">Année</label>
                    <select name="annee" required class="w-full border rounded-lg px-4 py-2">
                        <option value="">Sélectionnez</option>
                        <?php for($y = date('Y'); $y >= 2000; $y--): ?>
                            <option value="<?= $y ?>" <?= $annee == $y ? 'selected' : '' ?>><?= $y ?></option>
                        <?php endfor; ?>
                    </select>
                </div>
                
                <div>
                    <label class="block text-gray-700 mb-1">Carburant</label>
                    <select name="carburant" required class="w-full border rounded-lg px-4 py-2">
                        <option value="">Sélectionnez</option>
                        <option value="Essence" <?= $carburant == 'Essence' ? 'selected' : '' ?>>Essence</option>
                        <option value="Diesel" <?= $carburant == 'Diesel' ? 'selected' : '' ?>>Diesel</option>
                        <option value="Hybride" <?= $carburant == 'Hybride' ? 'selected' : '' ?>>Hybride</option>
                        <option value="Electrique" <?= $carburant == 'Electrique' ? 'selected' : '' ?>>Électrique</option>
                    </select>
                </div>
                
                <div>
                    <label class="block text-gray-700 mb-1">Consommation (L/100km)</label>
                    <input type="number" step="0.1" name="consommation" required value="<?= $consommation ?>" 
                           placeholder="Ex: 6.5"
                           class="w-full border rounded-lg px-4 py-2">
                </div>
                
                <div>
                    <label class="block text-gray-700 mb-1">Kilométrage annuel (km)</label>
                    <input type="number" name="km_annuel" required value="<?= $km_annuel ?: 15000 ?>" 
                           class="w-full border rounded-lg px-4 py-2">
                </div>
                
                <button type="submit" class="w-full bg-blue-600 text-white py-2 rounded-lg hover:bg-blue-700">
                    Calculer
                </button>
            </form>
        </div>
        
        <!-- Résultats -->
        <?php if($resultat): ?>
            <div class="space-y-6">
                <!-- Coût annuel -->
                <div class="bg-white rounded-xl shadow-lg p-6">
                    <h2 class="text-xl font-bold mb-4">📊 Coût annuel total</h2>
                    <div class="text-center mb-4">
                        <p class="text-4xl font-bold text-blue-600"><?= number_format($resultat['cout_annuel']) ?> DH</p>
                        <p class="text-gray-500">soit <?= number_format($resultat['cout_mensuel']) ?> DH/mois</p>
                    </div>
                    
                    <div class="space-y-3">
                        <div>
                            <div class="flex justify-between text-sm mb-1">
                                <span>⛽ Carburant</span>
                                <span><?= number_format($resultat['carburant']) ?> DH (<?= $resultat['repartition']['carburant'] ?>%)</span>
                            </div>
                            <div class="bg-gray-200 rounded-full h-2">
                                <div class="bg-yellow-500 rounded-full h-2" style="width: <?= $resultat['repartition']['carburant'] ?>%"></div>
                            </div>
                        </div>
                        <div>
                            <div class="flex justify-between text-sm mb-1">
                                <span>🛡️ Assurance</span>
                                <span><?= number_format($resultat['assurance']) ?> DH (<?= $resultat['repartition']['assurance'] ?>%)</span>
                            </div>
                            <div class="bg-gray-200 rounded-full h-2">
                                <div class="bg-blue-500 rounded-full h-2" style="width: <?= $resultat['repartition']['assurance'] ?>%"></div>
                            </div>
                        </div>
                        <div>
                            <div class="flex justify-between text-sm mb-1">
                                <span>🔧 Entretien</span>
                                <span><?= number_format($resultat['entretien']) ?> DH (<?= $resultat['repartition']['entretien'] ?>%)</span>
                            </div>
                            <div class="bg-gray-200 rounded-full h-2">
                                <div class="bg-green-500 rounded-full h-2" style="width: <?= $resultat['repartition']['entretien'] ?>%"></div>
                            </div>
                        </div>
                        <div>
                            <div class="flex justify-between text-sm mb-1">
                                <span>📝 Taxes</span>
                                <span><?= number_format($resultat['taxes']) ?> DH (<?= $resultat['repartition']['taxes'] ?>%)</span>
                            </div>
                            <div class="bg-gray-200 rounded-full h-2">
                                <div class="bg-purple-500 rounded-full h-2" style="width: <?= $resultat['repartition']['taxes'] ?>%"></div>
                            </div>
                        </div>
                        <div>
                            <div class="flex justify-between text-sm mb-1">
                                <span>🛞 Pneus</span>
                                <span><?= number_format($resultat['pneus']) ?> DH (<?= $resultat['repartition']['pneus'] ?>%)</span>
                            </div>
                            <div class="bg-gray-200 rounded-full h-2">
                                <div class="bg-red-500 rounded-full h-2" style="width: <?= $resultat['repartition']['pneus'] ?>%"></div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Coût sur 3 ans -->
                <div class="bg-gradient-to-r from-blue-500 to-blue-600 text-white rounded-xl shadow-lg p-6 text-center">
                    <p class="text-sm opacity-90">Coût total sur 3 ans (achat + entretien - revente)</p>
                    <p class="text-3xl font-bold mt-2"><?= number_format($resultat['cout_total_3_ans']) ?> DH</p>
                    <p class="text-xs mt-2">soit <?= number_format($resultat['cout_total_3_ans'] / 36) ?> DH/mois</p>
                </div>
                
                <!-- Indicateurs -->
                <div class="bg-white rounded-xl shadow-lg p-6">
                    <div class="grid grid-cols-2 gap-4 text-center">
                        <div>
                            <p class="text-sm text-gray-500">Coût au kilomètre</p>
                            <p class="text-2xl font-bold"><?= $resultat['cout_km'] ?> DH/km</p>
                        </div>
                        <div>
                            <p class="text-sm text-gray-500">Dépréciation annuelle</p>
                            <p class="text-2xl font-bold text-red-600"><?= number_format($resultat['depreciation_annuelle']) ?> DH</p>
                        </div>
                    </div>
                </div>
            </div>
        <?php else: ?>
            <div class="bg-gray-50 rounded-xl p-6 text-center">
                <i class="fas fa-calculator text-4xl text-gray-400 mb-3"></i>
                <p class="text-gray-500">Remplissez le formulaire pour voir le calcul</p>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
