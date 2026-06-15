<?php
// api/quick_sell_index.php

function calculerQuickSellIndex($annonce, $pdo) {
    $index = 0;
    $facteurs = [];
    
    // 1. Prix attractivité (40 points)
    $prix_ratio = $annonce['prix'] / max(1, $annonce['prix_recommande']);
    if($prix_ratio <= 0.85) {
        $points_prix = 40;
        $detail_prix = "Prix très attractif (-15%)";
    } elseif($prix_ratio <= 0.95) {
        $points_prix = 35;
        $detail_prix = "Prix attractif (-5%)";
    } elseif($prix_ratio <= 1.05) {
        $points_prix = 25;
        $detail_prix = "Prix du marché";
    } elseif($prix_ratio <= 1.15) {
        $points_prix = 15;
        $detail_prix = "Prix légèrement élevé";
    } else {
        $points_prix = 5;
        $detail_prix = "Prix trop élevé";
    }
    $index += $points_prix;
    $facteurs['prix'] = ['points' => $points_prix, 'detail' => $detail_prix];
    
    // 2. Popularité du modèle (25 points)
    $popularite = getPopulariteModel($annonce['marque'], $annonce['modele'], $pdo);
    $points_popularite = round($popularite * 0.25);
    $index += $points_popularite;
    $facteurs['popularite'] = ['points' => $points_popularite, 'detail' => "Popularité: {$popularite}%"];
    
    // 3. Car Score (20 points)
    $points_car_score = round($annonce['car_score'] * 0.2);
    $index += $points_car_score;
    $facteurs['car_score'] = ['points' => $points_car_score, 'detail' => "Car Score: {$annonce['car_score']}/100"];
    
    // 4. Âge du véhicule (10 points)
    $age = date('Y') - $annonce['annee'];
    if($age <= 3) {
        $points_age = 10;
        $detail_age = "Véhicule récent (-3 ans)";
    } elseif($age <= 6) {
        $points_age = 7;
        $detail_age = "Âge moyen (3-6 ans)";
    } elseif($age <= 10) {
        $points_age = 4;
        $detail_age = "Âge avancé (6-10 ans)";
    } else {
        $points_age = 1;
        $detail_age = "Ancien (+10 ans)";
    }
    $index += $points_age;
    $facteurs['age'] = ['points' => $points_age, 'detail' => $detail_age];
    
    // 5. Qualité de l'annonce (5 points)
    $points_qualite = 0;
    if($annonce['description'] && strlen($annonce['description']) > 50) $points_qualite += 2;
    if($annonce['photos'] && count(explode(',', $annonce['photos'])) > 3) $points_qualite += 2;
    if($annonce['historique_entretien'] == 'oui') $points_qualite += 1;
    $index += $points_qualite;
    $facteurs['qualite'] = ['points' => $points_qualite, 'detail' => "Qualité de l'annonce"];
    
    // Déterminer le temps de vente estimé
    if($index >= 80) {
        $temps_vente = "1-2 semaines";
        $classe = "excellent";
        $icone = "⚡";
        $message = "Prix attractif ! Vente rapide garantie";
    } elseif($index >= 65) {
        $temps_vente = "2-4 semaines";
        $classe = "bon";
        $icone = "📈";
        $message = "Bonnes chances de vente rapide";
    } elseif($index >= 50) {
        $temps_vente = "1-2 mois";
        $classe = "moyen";
        $icone = "📊";
        $message = "Vente dans un délai raisonnable";
    } elseif($index >= 35) {
        $temps_vente = "2-3 mois";
        $classe = "faible";
        $icone = "🐌";
        $message = "Prix à revoir pour accélérer la vente";
    } else {
        $temps_vente = "+3 mois";
        $classe = "tres_faible";
        $icone = "⚠️";
        $message = "Vente difficile - Baissez le prix significativement";
    }
    
    return [
        'index' => round($index),
        'classe' => $classe,
        'icone' => $icone,
        'message' => $message,
        'temps_estime' => $temps_vente,
        'facteurs' => $facteurs,
        'conseil' => getConseilQuickSell($facteurs)
    ];
}

function getPopulariteModel($marque, $modele, $pdo) {
    $stmt = $pdo->prepare("
        SELECT popularite FROM vehicules_references 
        WHERE marque = ? AND modele = ? LIMIT 1
    ");
    $stmt->execute([$marque, $modele]);
    $ref = $stmt->fetch();
    return $ref ? $ref['popularite'] : 50;
}

function getConseilQuickSell($facteurs) {
    $conseils = [];
    if($facteurs['prix']['points'] < 20) {
        $conseils[] = "📉 Baissez le prix de 5-10% pour être plus attractif";
    }
    if($facteurs['qualite']['points'] < 3) {
        $conseils[] = "📷 Ajoutez plus de photos et une description détaillée";
    }
    if($facteurs['car_score']['points'] < 12) {
        $conseils[] = "🔧 Mettez en avant l'historique d'entretien";
    }
    if(empty($conseils)) {
        $conseils[] = "✅ Votre annonce est bien optimisée !";
    }
    return $conseils;
}
?>
