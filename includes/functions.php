<?php
// includes/functions.php

/**
 * Retourne l'URL correcte pour une photo de véhicule
 * Gère les différents formats de stockage (avec ou sans le préfixe pages/)
 */
function photoUrl($path) {
    if (empty($path)) return '/assets/images/no-image.png';
    
    // Si le chemin commence déjà par 'pages/', on ne rajoute que la racine du projet
    if (strpos($path, 'pages/') === 0) {
        return '/' . $path;
    }
    
    // Sinon, on assume que le chemin est relatif au dossier pages/
    return '/pages/' . ltrim($path, '/');
}

/**
 * Calcule la mensualité estimée (base 5% sur 60 mois)
 */
function mensualite($prix) {
    if (!$prix || $prix <= 0) return 0;
    $taux = 0.05;
    $mois = 60;
    return round(($prix * ($taux / 12) * pow(1 + $taux / 12, $mois)) / (pow(1 + $taux / 12, $mois) - 1));
}

/**
 * Calculer les prix futurs estimés
 */
function estimerPrixFutur($prixActuel, $annees = 3) {
    $tauxDepreciation = 0.85; // 15% par an
    $resultats = [];
    
    for ($i = 1; $i <= $annees; $i++) {
        $resultats[$i] = round($prixActuel * pow($tauxDepreciation, $i));
    }
    
    return $resultats;
}

/**
 * Obtenir la classe CSS du Car Score
 */
function getCarScoreClass($score) {
    if ($score >= 80) return 'car-score-excellent';
    if ($score >= 60) return 'car-score-bon';
    if ($score >= 40) return 'car-score-moyen';
    return 'car-score-faible';
}

/**
 * Obtenir le libellé du Car Score
 */
function getCarScoreLabel($score) {
    if ($score >= 80) return 'Excellent';
    if ($score >= 60) return 'Bon';
    if ($score >= 40) return 'Moyen';
    return 'Faible';
}

/**
 * Formater le prix
 */
function formatPrix($prix) {
    if(!$prix) return '0 DH';
    return number_format($prix, 0, ',', ' ') . ' DH';
}

/**
 * Formater le kilométrage
 */
function formatKm($km) {
    if(!$km) return '0 km';
    return number_format($km, 0, ',', ' ') . ' km';
}

/**
 * Vérifier si une annonce est suspecte
 */
function estAnnonceSuspecte($annonce, $pdo) {
    // Fonction simplifiée
    $suspicions = 0;
    
    // Prix trop bas (moins de 60% du prix recommandé)
    if($annonce['prix_recommande'] && $annonce['prix'] < $annonce['prix_recommande'] * 0.6) {
        $suspicions++;
    }
    
    // Kilométrage anormal (moins de 3000 km par an)
    $age = date('Y') - $annonce['annee'];
    $kmParAn = $annonce['kilometrage'] / max(1, $age);
    if($kmParAn < 3000) $suspicions++;
    
    // Trop de propriétaires
    if($annonce['nb_proprietaires'] > 3) $suspicions++;
    
    return $suspicions >= 2;
}
/**
 * Calcule le Car Score (0-100) d'une voiture
 * @param int $annee Année de la voiture
 * @param int $km Kilométrage
 * @param string $entretien 'oui', 'partiel' ou 'non'
 * @param int $nbProprietaires Nombre de propriétaires
 * @param bool $accident true si accident déclaré
 * @return int Score sur 100
 */
function calculerCarScore($annee, $km, $entretien, $nbProprietaires, $accident) {
    $score = 0;
    $dateActuelle = date('Y');
    $age = $dateActuelle - $annee;
    
    // Âge (40 points max)
    if ($age <= 2) {
        $score += 40;
    } elseif ($age <= 5) {
        $score += 30;
    } elseif ($age <= 8) {
        $score += 15;
    } else {
        $score += 5;
    }
    
    // Kilométrage (35 points)
    if ($km <= 50000) {
        $score += 35;
    } elseif ($km <= 100000) {
        $score += 25;
    } elseif ($km <= 150000) {
        $score += 12;
    } else {
        $score += 5;
    }
    
    // Entretien (15 points)
    if ($entretien == 'oui') {
        $score += 15;
    } elseif ($entretien == 'partiel') {
        $score += 7;
    }
    
    // Nombre de propriétaires (5 points)
    if ($nbProprietaires == 1) {
        $score += 5;
    } elseif ($nbProprietaires == 2) {
        $score += 3;
    } elseif ($nbProprietaires == 3) {
        $score += 1;
    }
    
    // Accident (5 points)
    if (!$accident) {
        $score += 5;
    }
    
    return $score;
}
?>
