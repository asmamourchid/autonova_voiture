<?php
// api/cout_total_calculator.php

function calculerCoutTotal($prix_achat, $carburant, $consommation, $km_annuel, $annee, $marque) {
    $age = date('Y') - $annee;
    
    // 1. Assurance (8% du prix pour voiture récente, dégressif avec âge)
    $taux_assurance = 0.08 - ($age * 0.005);
    $taux_assurance = max(0.04, min(0.08, $taux_assurance));
    $assurance = $prix_achat * $taux_assurance;
    
    // 2. Carburant
    $prix_carburant = ($carburant == 'Essence') ? 14 : 13; // DH/L
    if($carburant == 'Electrique') {
        $cout_carburant = $km_annuel * 0.2; // 0.2 DH/km pour électrique
    } elseif($carburant == 'Hybride') {
        $cout_carburant = ($km_annuel / 100) * $consommation * 0.7 * $prix_carburant;
    } else {
        $cout_carburant = ($km_annuel / 100) * $consommation * $prix_carburant;
    }
    
    // 3. Entretien (varie selon marque et âge)
    $cout_entretien_base = getCoutEntretienParMarque($marque);
    $facteur_age = 1 + ($age * 0.1);
    $entretien = $cout_entretien_base * $facteur_age;
    
    // 4. Taxes (vignette + visite technique)
    $vignette = ($carburant == 'Diesel') ? 600 : 400;
    $visite_technique = 300; // tous les 2 ans
    $taxes = $vignette + $visite_technique;
    
    // 5. Pneus (changement tous les 40 000 km)
    $pneus = ($km_annuel / 40000) * 3000;
    
    // 6. Dépréciation annuelle
    $depreciation = $prix_achat * 0.15;
    
    // Totaux
    $cout_annuel = $assurance + $cout_carburant + $entretien + $taxes + $pneus;
    $cout_mensuel = $cout_annuel / 12;
    $cout_km = $cout_annuel / $km_annuel;
    
    // Coût total sur 3 ans (incluant dépréciation)
    $cout_total_3_ans = $prix_achat + ($cout_annuel * 3) - ($prix_achat * pow(0.85, 3));
    
    // Répartition en pourcentage
    $repartition = [
        'carburant' => round(($cout_carburant / $cout_annuel) * 100),
        'assurance' => round(($assurance / $cout_annuel) * 100),
        'entretien' => round(($entretien / $cout_annuel) * 100),
        'taxes' => round(($taxes / $cout_annuel) * 100),
        'pneus' => round(($pneus / $cout_annuel) * 100)
    ];
    
    return [
        'assurance' => round($assurance),
        'carburant' => round($cout_carburant),
        'entretien' => round($entretien),
        'taxes' => round($taxes),
        'pneus' => round($pneus),
        'cout_annuel' => round($cout_annuel),
        'cout_mensuel' => round($cout_mensuel),
        'cout_km' => round($cout_km, 2),
        'cout_total_3_ans' => round($cout_total_3_ans),
        'depreciation_annuelle' => round($depreciation),
        'repartition' => $repartition
    ];
}

function getCoutEntretienParMarque($marque) {
    $cout_entretien = [
        'BMW' => 8000, 'Mercedes' => 7500, 'Audi' => 7000,
        'Volkswagen' => 4500, 'Renault' => 3500, 'Peugeot' => 3800,
        'Citroën' => 3500, 'Dacia' => 3000, 'Toyota' => 4000,
        'Honda' => 4200, 'Hyundai' => 3500, 'Kia' => 3400,
        'Ford' => 4000, 'Nissan' => 3800, 'Fiat' => 3200
    ];
    return $cout_entretien[$marque] ?? 4000;
}
?>
