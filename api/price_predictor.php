<?php
// api/price_predictor.php

function predicteurPrixAvance($marque, $modele, $annee, $kilometrage, $boite, $carburant, $pdo) {
    $age = date('Y') - $annee;
    
    // 1. Prix de base selon le modèle
    $prix_base = getPrixReferenceModel($marque, $modele, $annee, $pdo);
    
    // 2. Coefficient de dépréciation par âge
    $coefficient_age = exp(-0.12 * $age); // -12% par an
    
    // 3. Coefficient de dépréciation par kilométrage
    $km_max_vie = 300000;
    $coefficient_km = max(0.4, 1 - ($kilometrage / $km_max_vie));
    
    // 4. Coefficient par boîte (automatique plus chère)
    $coefficient_boite = ($boite == 'Automatique') ? 1.08 : 1.0;
    
    // 5. Coefficient par carburant
    $coefficient_carburant = ($carburant == 'Diesel') ? 1.05 : (($carburant == 'Hybride') ? 1.1 : 1.0);
    
    // 6. Coefficient de rareté (popularité)
    $popularite = getPopulariteModele($marque, $modele, $pdo);
    $coefficient_popularite = 0.9 + ($popularite / 100);
    
    // Calcul du prix actuel estimé
    $prix_estime = $prix_base * $coefficient_age * $coefficient_km * 
                   $coefficient_boite * $coefficient_carburant * $coefficient_popularite;
    
    $prix_estime = round($prix_estime);
    
    // Fourchette de prix
    $prix_min = round($prix_estime * 0.85);
    $prix_max = round($prix_estime * 1.15);
    
    // Projection dans le futur (3, 5, 7 ans)
    $projections = [];
    $taux_depreciation = 0.15; // 15% par an
    
    for($i = 1; $i <= 7; $i++) {
        $projections[$i] = round($prix_estime * pow(1 - $taux_depreciation, $i));
    }
    
    // Déterminer si le prix est attractif
    if($prix_estime <= $prix_min) {
        $attractivite = "💰 Prix très attractif !";
        $attractivite_classe = "excellent";
    } elseif($prix_estime <= $prix_min * 1.05) {
        $attractivite = "👍 Bon prix";
        $attractivite_classe = "bon";
    } elseif($prix_estime <= $prix_max) {
        $attractivite = "📊 Prix du marché";
        $attractivite_classe = "moyen";
    } else {
        $attractivite = "⚠️ Prix élevé - Négociation recommandée";
        $attractivite_classe = "faible";
    }
    
    return [
        'prix_estime' => $prix_estime,
        'prix_min' => $prix_min,
        'prix_max' => $prix_max,
        'prix_base' => $prix_base,
        'coefficients' => [
            'age' => round($coefficient_age, 2),
            'km' => round($coefficient_km, 2),
            'boite' => $coefficient_boite,
            'carburant' => $coefficient_carburant,
            'popularite' => round($coefficient_popularite, 2)
        ],
        'projections' => $projections,
        'attractivite' => $attractivite,
        'attractivite_classe' => $attractivite_classe
    ];
}

function getPrixReferenceModel($marque, $modele, $annee, $pdo) {
    // Chercher dans les références
    $stmt = $pdo->prepare("
        SELECT prix_moyen_reference FROM vehicules_references 
        WHERE marque = ? AND modele = ? AND annee_debut <= ? AND annee_fin >= ?
    ");
    $stmt->execute([$marque, $modele, $annee, $annee]);
    $ref = $stmt->fetch();
    
    if($ref) {
        return $ref['prix_moyen_reference'];
    }
    
    // Valeur par défaut selon la marque
    $prix_defaut = [
        'BMW' => 250000, 'Mercedes' => 280000, 'Audi' => 240000,
        'Volkswagen' => 140000, 'Renault' => 90000, 'Peugeot' => 95000,
        'Dacia' => 70000, 'Toyota' => 130000, 'Hyundai' => 110000,
        'Kia' => 105000, 'Ford' => 100000
    ];
    
    return $prix_defaut[$marque] ?? 100000;
}

function getPopulariteModele($marque, $modele, $pdo) {
    $stmt = $pdo->prepare("
        SELECT popularite FROM vehicules_references 
        WHERE marque = ? AND modele = ? LIMIT 1
    ");
    $stmt->execute([$marque, $modele]);
    $ref = $stmt->fetch();
    
    if($ref) {
        return $ref['popularite'];
    }
    
    // Popularité par défaut
    return 50;
}
?>
