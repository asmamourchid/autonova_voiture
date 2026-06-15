<?php
// api/car_score_calculator.php
function calculerCarScoreAvance($data) {
    $score = 0;
    $details = [];
    
    // ========== 1. ÂGE (25 points) ==========
    $age = date('Y') - $data['annee'];
    if ($age <= 2) {
        $points_age = 25;
        $detail_age = "Neuf ou récent (-2 ans)";
    } elseif ($age <= 5) {
        $points_age = 20;
        $detail_age = "Âge raisonnable (3-5 ans)";
    } elseif ($age <= 8) {
        $points_age = 12;
        $detail_age = "Âge moyen (6-8 ans)";
    } elseif ($age <= 12) {
        $points_age = 6;
        $detail_age = "Âge avancé (9-12 ans)";
    } else {
        $points_age = 2;
        $detail_age = "Très ancien (+12 ans)";
    }
    $score += $points_age;
    $details['age'] = ['points' => $points_age, 'detail' => $detail_age];
    
    // ========== 2. KILOMÉTRAGE (30 points) ==========
    $km_par_an = $data['kilometrage'] / max(1, $age);
    if ($km_par_an <= 10000) {
        $points_km = 30;
        $detail_km = "Très peu roulé (-10k km/an)";
    } elseif ($km_par_an <= 15000) {
        $points_km = 25;
        $detail_km = "Peu roulé (10-15k km/an)";
    } elseif ($km_par_an <= 20000) {
        $points_km = 18;
        $detail_km = "Kilométrage normal (15-20k km/an)";
    } elseif ($km_par_an <= 30000) {
        $points_km = 10;
        $detail_km = "Kilométrage élevé (20-30k km/an)";
    } else {
        $points_km = 5;
        $detail_km = "Très roulé (+30k km/an)";
    }
    $score += $points_km;
    $details['kilometrage'] = ['points' => $points_km, 'detail' => $detail_km];
    
    // ========== 3. HISTORIQUE D'ENTRETIEN (15 points) ==========
    switch($data['historique_entretien']) {
        case 'oui':
            $points_entretien = 15;
            $detail_entretien = "Entretien suivi en concession";
            break;
        case 'partiel':
            $points_entretien = 8;
            $detail_entretien = "Entretien partiel documenté";
            break;
        default:
            $points_entretien = 0;
            $detail_entretien = "Aucun historique disponible";
    }
    $score += $points_entretien;
    $details['entretien'] = ['points' => $points_entretien, 'detail' => $detail_entretien];
    
    // ========== 4. NOMBRE DE PROPRIÉTAIRES (10 points) ==========
    if ($data['nb_proprietaires'] == 1) {
        $points_proprios = 10;
        $detail_proprios = "Première main";
    } elseif ($data['nb_proprietaires'] == 2) {
        $points_proprios = 7;
        $detail_proprios = "Deux propriétaires";
    } elseif ($data['nb_proprietaires'] == 3) {
        $points_proprios = 4;
        $detail_proprios = "Trois propriétaires";
    } else {
        $points_proprios = 1;
        $detail_proprios = "Plusieurs propriétaires";
    }
    $score += $points_proprios;
    $details['proprietaires'] = ['points' => $points_proprios, 'detail' => $detail_proprios];
    
    // ========== 5. ACCIDENT (10 points) ==========
    if (!$data['accident']) {
        $points_accident = 10;
        $detail_accident = "Aucun accident déclaré";
    } else {
        $points_accident = 0;
        $detail_accident = "Accident déclaré";
    }
    $score += $points_accident;
    $details['accident'] = ['points' => $points_accident, 'detail' => $detail_accident];
    
    // ========== 6. GARANTIE (5 points) ==========
    if ($data['garantie'] ?? false) {
        $points_garantie = 5;
        $detail_garantie = "Garantie incluse";
    } else {
        $points_garantie = 0;
        $detail_garantie = "Sans garantie";
    }
    $score += $points_garantie;
    $details['garantie'] = ['points' => $points_garantie, 'detail' => $detail_garantie];
    
    // ========== 7. BONUS : Équipements (5 points supplémentaires) ==========
    $equipement_bonus = 0;
    $equipements_list = [];
    
    if (!empty($data['equipements'])) {
        $equipements = explode(',', $data['equipements']);
        $bonus_map = [
            'climatisation' => 1,
            'GPS' => 1,
            'caméra recul' => 1,
            'toit ouvrant' => 1,
            'jantes alu' => 0.5,
            'cuir' => 0.5
        ];
        
        foreach($equipements as $equip) {
            $equip = trim(strtolower($equip));
            if(isset($bonus_map[$equip])) {
                $equipement_bonus += $bonus_map[$equip];
                $equipements_list[] = $equip;
            }
        }
        $equipement_bonus = min(5, $equipement_bonus);
    }
    $score += $equipement_bonus;
    $details['equipements'] = ['points' => $equipement_bonus, 'detail' => implode(', ', $equipements_list) ?: 'Aucun équipement bonus'];
    
    // ========== DÉTERMINER LA CLASSE ET LA RECOMMANDATION ==========
    if ($score >= 85) {
        $classe = "excellent";
        $recommandation = "✅ Achat fortement recommandé - Excellente opportunité";
        $couleur = "#22c55e";
    } elseif ($score >= 70) {
        $classe = "tres_bon";
        $recommandation = "👍 Bonne affaire - Peut être envisagé sereinement";
        $couleur = "#3b82f6";
    } elseif ($score >= 55) {
        $classe = "bon";
        $recommandation = "⚠️ Correct - À vérifier avant achat";
        $couleur = "#eab308";
    } elseif ($score >= 40) {
        $classe = "moyen";
        $recommandation = "🔍 À examiner - Faire expertiser avant décision";
        $couleur = "#f97316";
    } else {
        $classe = "faible";
        $recommandation = "❌ Déconseillé - Risque élevé, passez votre chemin";
        $couleur = "#ef4444";
    }
    
    return [
        'score' => round($score),
        'classe' => $classe,
        'couleur' => $couleur,
        'recommandation' => $recommandation,
        'details' => $details,
        'max_score' => 100
    ];
}
?>
