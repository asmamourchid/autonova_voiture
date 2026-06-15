<?php
require_once '../includes/header.php';
require_once '../includes/functions.php';

// Vérifier si l'utilisateur est connecté
if(!isset($_SESSION['user_id'])) {
    header('Location: /auth/login.php');
    exit();
}

// Vérifier que l'utilisateur existe
$stmt = $pdo->prepare("SELECT id, nom, role FROM utilisateurs WHERE id = ? AND statut_compte = 'actif'");
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch();

if(!$user) {
    session_destroy();
    header('Location: /auth/login.php?error=compte_introuvable');
    exit();
}

// Si acheteur, on le transforme en vendeur
if($user['role'] == 'acheteur') {
    $stmt = $pdo->prepare("UPDATE utilisateurs SET role = 'vendeur' WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $user['role'] = 'vendeur';
}

$error = '';
$success = '';
$step = isset($_GET['step']) ? (int)$_GET['step'] : 1;
$annonce_id = isset($_SESSION['temp_annonce_id']) ? $_SESSION['temp_annonce_id'] : null;

// Configuration des photos
$max_photos = 8;
$upload_dir = __DIR__ . '/uploads/voitures/';

// Créer le dossier s'il n'existe pas
if(!file_exists($upload_dir)) {
    mkdir($upload_dir, 0755, true);
}

// Liste des marques
$marques = [
    'Renault', 'Dacia', 'Peugeot', 'Citroën', 'Volkswagen', 
    'Toyota', 'Hyundai', 'Kia', 'Ford', 'Fiat', 'BMW', 
    'Mercedes', 'Audi', 'Opel', 'Nissan', 'Honda'
];

// ========== ÉTAPE 1: Informations de base ==========
if($step == 1 && $_SERVER['REQUEST_METHOD'] == 'POST') {
    $marque = $_POST['marque'];
    $modele = $_POST['modele'];
    $annee = (int)$_POST['annee'];
    $kilometrage = (int)$_POST['kilometrage'];
    $boite = $_POST['boite'];
    $carburant = $_POST['carburant'];
    $prix = (int)$_POST['prix'];
    $couleur = $_POST['couleur'];
    $puissance = (int)$_POST['puissance'];
    $description = $_POST['description'];
    $garantie_mois = (int)$_POST['garantie_mois'];
    $premiere_main = isset($_POST['premiere_main']) ? 1 : 0;
    $equipements = $_POST['equipements'] ?? '';
    
    if(empty($marque) || empty($modele) || empty($annee) || empty($kilometrage) || empty($prix)) {
        $error = "Veuillez remplir tous les champs obligatoires.";
    } else {
        $stmt = $pdo->prepare("
            INSERT INTO annonces (utilisateur_id, marque, modele, annee, kilometrage, boite, carburant,
                                 prix, couleur, puissance, description, garantie_mois, premiere_main, equipements, statut)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'brouillon')
        ");
        $stmt->execute([
            $_SESSION['user_id'], $marque, $modele, $annee, $kilometrage, $boite, $carburant,
            $prix, $couleur, $puissance, $description, $garantie_mois, $premiere_main, $equipements
        ]);
        
        $_SESSION['temp_annonce_id'] = $pdo->lastInsertId();
        header('Location: ajouter_annonce.php?step=2');
        exit();
    }
}

// ========== ÉTAPE 2: Historique d'entretien ==========
if($step == 2 && $_SERVER['REQUEST_METHOD'] == 'POST' && $annonce_id) {
    if(isset($_POST['add_entretien'])) {
        $date_entretien = $_POST['date_entretien'];
        $km_entretien = (int)$_POST['km_entretien'];
        $type_entretien = $_POST['type_entretien'];
        $cout_entretien = (int)$_POST['cout_entretien'];
        $garage = $_POST['garage'];
        
        $stmt = $pdo->prepare("
            INSERT INTO entretien_voiture (annonce_id, date_entretien, kilometrage, type_entretien, cout, garage)
            VALUES (?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([$annonce_id, $date_entretien, $km_entretien, $type_entretien, $cout_entretien, $garage]);
        
        header('Location: ajouter_annonce.php?step=2');
        exit();
    }
    
    if(isset($_POST['next'])) {
        header('Location: ajouter_annonce.php?step=3');
        exit();
    }
    
    if(isset($_GET['delete_entretien'])) {
        $stmt = $pdo->prepare("DELETE FROM entretien_voiture WHERE id = ? AND annonce_id = ?");
        $stmt->execute([$_GET['delete_entretien'], $annonce_id]);
        header('Location: ajouter_annonce.php?step=2');
        exit();
    }
}

// ========== ÉTAPE 3: Historique des accidents ==========
if($step == 3 && $_SERVER['REQUEST_METHOD'] == 'POST' && $annonce_id) {
    if(isset($_POST['add_accident'])) {
        $date_accident = $_POST['date_accident'];
        $km_accident = (int)$_POST['km_accident'];
        $gravite = $_POST['gravite'];
        $description_accident = $_POST['description_accident'];
        $cout_reparation = (int)$_POST['cout_reparation'];
        $piece_remplacee = $_POST['piece_remplacee'];
        
        $stmt = $pdo->prepare("
            INSERT INTO accidents_voiture (annonce_id, date_accident, kilometrage, gravite, description, cout_reparation, piece_remplacee)
            VALUES (?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([$annonce_id, $date_accident, $km_accident, $gravite, $description_accident, $cout_reparation, $piece_remplacee]);
        
        $stmt = $pdo->prepare("UPDATE annonces SET accident = 1 WHERE id = ?");
        $stmt->execute([$annonce_id]);
        
        header('Location: ajouter_annonce.php?step=3');
        exit();
    }
    
    if(isset($_POST['next'])) {
        header('Location: ajouter_annonce.php?step=4');
        exit();
    }
    
    if(isset($_GET['delete_accident'])) {
        $stmt = $pdo->prepare("DELETE FROM accidents_voiture WHERE id = ? AND annonce_id = ?");
        $stmt->execute([$_GET['delete_accident'], $annonce_id]);
        header('Location: ajouter_annonce.php?step=3');
        exit();
    }
}

// ========== ÉTAPE 4: Photos + Publication finale ==========
if($step == 4 && $_SERVER['REQUEST_METHOD'] == 'POST' && $annonce_id) {
    
    // Traitement des photos
    if(isset($_FILES['photos']) && !empty($_FILES['photos']['name'][0])) {
        $allowed_types = ['image/jpeg', 'image/png', 'image/webp', 'image/jpg'];
        $ordre = 0;
        
        // Supprimer les anciennes photos
        $stmt = $pdo->prepare("SELECT photo_path FROM photos_voiture WHERE annonce_id = ?");
        $stmt->execute([$annonce_id]);
        $old_photos = $stmt->fetchAll();
        foreach($old_photos as $old) {
            $old_path = __DIR__ . '/../' . $old['photo_path'];
            if(file_exists($old_path)) unlink($old_path);
        }
        $stmt = $pdo->prepare("DELETE FROM photos_voiture WHERE annonce_id = ?");
        $stmt->execute([$annonce_id]);
        
        // Ajouter les nouvelles photos
        foreach($_FILES['photos']['tmp_name'] as $key => $tmp_name) {
            if($ordre >= $max_photos) break;
            
            $file_name = $_FILES['photos']['name'][$key];
            $file_type = mime_content_type($tmp_name);
            
            if(in_array($file_type, $allowed_types)) {
                $extension = pathinfo($file_name, PATHINFO_EXTENSION);
                $new_name = 'voiture_' . $annonce_id . '_' . time() . '_' . uniqid() . '.' . $extension;
                $destination = $upload_dir . $new_name;
                
                if(move_uploaded_file($tmp_name, $destination)) {
                    // Chemin en DB cohérent avec l'emplacement réel du fichier et photoUrl()
                    $db_path = 'pages/uploads/voitures/' . $new_name; 
                    $stmt = $pdo->prepare("
                        INSERT INTO photos_voiture (annonce_id, photo_path, ordre) 
                        VALUES (?, ?, ?)
                    ");
                    $stmt->execute([$annonce_id, $db_path, $ordre]);
                    $ordre++;
                }
            }
        }
    }
    
    // Mettre à jour l'annonce et la publier
    $stmt = $pdo->prepare("SELECT * FROM annonces WHERE id = ?");
    $stmt->execute([$annonce_id]);
    $annonce_data = $stmt->fetch();
    
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM accidents_voiture WHERE annonce_id = ?");
    $stmt->execute([$annonce_id]);
    $nb_accidents = $stmt->fetchColumn();
    
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM entretien_voiture WHERE annonce_id = ?");
    $stmt->execute([$annonce_id]);
    $nb_entretiens = $stmt->fetchColumn();
    
    $historique_entretien = $nb_entretiens >= 3 ? 'oui' : ($nb_entretiens > 0 ? 'partiel' : 'non');
    
    $car_score = calculerCarScore(
        $annonce_data['annee'],
        $annonce_data['kilometrage'],
        $historique_entretien,
        $annonce_data['nb_proprietaires'] ?? 1,
        $nb_accidents > 0
    );
    
    $stmt = $pdo->prepare("
        UPDATE annonces SET 
            statut = 'active',
            car_score = ?,
            historique_entretien = ?,
            accident = ?
        WHERE id = ?
    ");
    $stmt->execute([$car_score, $historique_entretien, $nb_accidents > 0 ? 1 : 0, $annonce_id]);
    
    unset($_SESSION['temp_annonce_id']);
    header('Location: annonce.php?id=' . $annonce_id . '&success=1');
    exit();
}

// Récupérer les données pour chaque étape
$entretiens = [];
$accidents = [];
$proprietaires = [];
$annonce_data = null;
$photos_existantes = [];

if($annonce_id) {
    $stmt = $pdo->prepare("SELECT * FROM annonces WHERE id = ?");
    $stmt->execute([$annonce_id]);
    $annonce_data = $stmt->fetch();
    
    $stmt = $pdo->prepare("SELECT * FROM entretien_voiture WHERE annonce_id = ? ORDER BY date_entretien DESC");
    $stmt->execute([$annonce_id]);
    $entretiens = $stmt->fetchAll();
    
    $stmt = $pdo->prepare("SELECT * FROM accidents_voiture WHERE annonce_id = ? ORDER BY date_accident DESC");
    $stmt->execute([$annonce_id]);
    $accidents = $stmt->fetchAll();
    
    $stmt = $pdo->prepare("SELECT * FROM proprietaires_voiture WHERE annonce_id = ?");
    $stmt->execute([$annonce_id]);
    $proprietaires = $stmt->fetchAll();
    
    $stmt = $pdo->prepare("SELECT * FROM photos_voiture WHERE annonce_id = ? ORDER BY ordre ASC");
    $stmt->execute([$annonce_id]);
    $photos_existantes = $stmt->fetchAll();
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Vendre une voiture - AutoNova.ma</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        * { font-family: 'Inter', sans-serif; }
        .step-active { background: linear-gradient(135deg, #2563eb 0%, #4f46e5 100%); color: white; }
        .step-completed { background: #22c55e; color: white; }
        .step-pending { background: #e5e7eb; color: #6b7280; }
        .preview-img { transition: all 0.3s ease; }
        .preview-img:hover { transform: scale(1.05); }
    </style>
</head>
<body class="bg-gradient-to-br from-gray-50 to-gray-100">

<div class="max-w-5xl mx-auto px-4 py-8">
    
    <!-- En-tête -->
    <div class="text-center mb-8">
        <div class="inline-flex items-center justify-center w-16 h-16 bg-gradient-to-r from-blue-600 to-purple-600 rounded-2xl shadow-lg mb-4">
            <i class="fas fa-plus-circle text-white text-3xl"></i>
        </div>
        <h1 class="text-3xl font-bold text-gray-800">Vendre une voiture</h1>
        <p class="text-gray-500 mt-1">Publiez votre annonce en 4 étapes</p>
    </div>

    <!-- Indicateur d'étapes -->
    <div class="max-w-2xl mx-auto mb-10">
        <div class="flex items-center justify-between">
            <div class="flex-1 text-center">
                <div class="step-indicator w-10 h-10 mx-auto rounded-full flex items-center justify-center font-bold text-sm mb-2
                    <?= $step >= 1 ? ($step > 1 ? 'step-completed' : 'step-active') : 'step-pending' ?>">
                    <?= $step > 1 ? '<i class="fas fa-check"></i>' : '1' ?>
                </div>
                <p class="text-xs font-medium <?= $step >= 1 ? 'text-blue-600' : 'text-gray-400' ?>">Informations</p>
            </div>
            <div class="flex-1 h-0.5 <?= $step > 1 ? 'bg-green-500' : 'bg-gray-300' ?>"></div>
            <div class="flex-1 text-center">
                <div class="step-indicator w-10 h-10 mx-auto rounded-full flex items-center justify-center font-bold text-sm mb-2
                    <?= $step >= 2 ? ($step > 2 ? 'step-completed' : 'step-active') : 'step-pending' ?>">
                    <?= $step > 2 ? '<i class="fas fa-check"></i>' : '2' ?>
                </div>
                <p class="text-xs font-medium <?= $step >= 2 ? 'text-blue-600' : 'text-gray-400' ?>">Entretien</p>
            </div>
            <div class="flex-1 h-0.5 <?= $step > 2 ? 'bg-green-500' : 'bg-gray-300' ?>"></div>
            <div class="flex-1 text-center">
                <div class="step-indicator w-10 h-10 mx-auto rounded-full flex items-center justify-center font-bold text-sm mb-2
                    <?= $step >= 3 ? ($step > 3 ? 'step-completed' : 'step-active') : 'step-pending' ?>">
                    <?= $step > 3 ? '<i class="fas fa-check"></i>' : '3' ?>
                </div>
                <p class="text-xs font-medium <?= $step >= 3 ? 'text-blue-600' : 'text-gray-400' ?>">Accidents</p>
            </div>
            <div class="flex-1 h-0.5 <?= $step > 3 ? 'bg-green-500' : 'bg-gray-300' ?>"></div>
            <div class="flex-1 text-center">
                <div class="step-indicator w-10 h-10 mx-auto rounded-full flex items-center justify-center font-bold text-sm mb-2
                    <?= $step >= 4 ? 'step-active' : 'step-pending' ?>">
                    4
                </div>
                <p class="text-xs font-medium <?= $step >= 4 ? 'text-blue-600' : 'text-gray-400' ?>">Photos</p>
            </div>
        </div>
    </div>

    <?php if($error): ?>
        <div class="bg-red-50 border-l-4 border-red-500 text-red-700 px-4 py-3 rounded-lg mb-6"><?= $error ?></div>
    <?php endif; ?>

    <!-- ========== ÉTAPE 1: Informations ========== -->
    <?php if($step == 1): ?>
    <div class="bg-white rounded-2xl shadow-xl overflow-hidden">
        <div class="bg-gradient-to-r from-blue-600 to-indigo-600 px-6 py-4">
            <h2 class="text-white text-xl font-semibold"><i class="fas fa-car mr-2"></i> Informations générales</h2>
        </div>
        <form method="POST" class="p-6">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                <div><label class="block font-medium mb-1">Marque *</label><select name="marque" required class="w-full border rounded-xl px-4 py-2.5"><option value="">Sélectionnez</option><?php foreach($marques as $m): ?><option value="<?= $m ?>"><?= $m ?></option><?php endforeach; ?></select></div>
                <div><label class="block font-medium mb-1">Modèle *</label><input type="text" name="modele" required class="w-full border rounded-xl px-4 py-2.5"></div>
                <div><label class="block font-medium mb-1">Année *</label><select name="annee" required class="w-full border rounded-xl px-4 py-2.5"><option value="">Sélectionnez</option><?php for($y = date('Y'); $y >= 1990; $y--): ?><option value="<?= $y ?>"><?= $y ?></option><?php endfor; ?></select></div>
                <div><label class="block font-medium mb-1">Kilométrage (km) *</label><input type="number" name="kilometrage" required class="w-full border rounded-xl px-4 py-2.5"></div>
                <div><label class="block font-medium mb-1">Boîte</label><select name="boite" class="w-full border rounded-xl px-4 py-2.5"><option>Manuelle</option><option>Automatique</option><option>Semi-automatique</option></select></div>
                <div><label class="block font-medium mb-1">Carburant</label><select name="carburant" class="w-full border rounded-xl px-4 py-2.5"><option>Essence</option><option>Diesel</option><option>Hybride</option><option>Electrique</option></select></div>
                <div><label class="block font-medium mb-1">Prix (DH) *</label><input type="number" name="prix" required class="w-full border rounded-xl px-4 py-2.5"></div>
                <div><label class="block font-medium mb-1">Couleur</label><input type="text" name="couleur" class="w-full border rounded-xl px-4 py-2.5"></div>
                <div><label class="block font-medium mb-1">Puissance (CV)</label><input type="number" name="puissance" class="w-full border rounded-xl px-4 py-2.5"></div>
                <div><label class="block font-medium mb-1">Garantie (mois)</label><input type="number" name="garantie_mois" value="0" class="w-full border rounded-xl px-4 py-2.5"></div>
                <div class="md:col-span-2"><label><input type="checkbox" name="premiere_main" value="1" checked> ✅ Première main</label></div>
                <div class="md:col-span-2"><label class="block font-medium mb-1">Équipements</label><textarea name="equipements" rows="2" class="w-full border rounded-xl px-4 py-2.5" placeholder="Climatisation, GPS, Caméra de recul..."></textarea></div>
                <div class="md:col-span-2"><label class="block font-medium mb-1">Description</label><textarea name="description" rows="4" class="w-full border rounded-xl px-4 py-2.5"></textarea></div>
            </div>
            <div class="mt-6 flex justify-end"><button type="submit" class="bg-blue-600 text-white px-8 py-3 rounded-xl font-semibold">Étape suivante →</button></div>
        </form>
    </div>
    <?php endif; ?>

    <!-- ========== ÉTAPE 2: Entretien ========== -->
    <?php if($step == 2 && $annonce_id): ?>
    <div class="bg-white rounded-2xl shadow-xl p-6">
        <h2 class="text-xl font-bold mb-4">🔧 Historique d'entretien</h2>
        <form method="POST" class="grid grid-cols-1 md:grid-cols-5 gap-3 mb-6">
            <input type="date" name="date_entretien" class="border rounded-xl px-3 py-2">
            <input type="number" name="km_entretien" placeholder="Km" class="border rounded-xl px-3 py-2">
            <select name="type_entretien" class="border rounded-xl px-3 py-2"><option value="">Type</option><option>Révision</option><option>Vidange</option><option>Courroie</option><option>Freins</option></select>
            <input type="number" name="cout_entretien" placeholder="Coût" class="border rounded-xl px-3 py-2">
            <button type="submit" name="add_entretien" class="bg-green-500 text-white rounded-xl px-4 py-2">+ Ajouter</button>
        </form>
        <?php if($entretiens): foreach($entretiens as $e): ?>
        <div class="flex justify-between p-3 bg-gray-50 rounded-lg mb-2"><div><?= date('d/m/Y', strtotime($e['date_entretien'])) ?> - <?= number_format($e['kilometrage']) ?> km<br><small><?= $e['type_entretien'] ?> - <?= number_format($e['cout']) ?> DH</small></div><a href="?step=2&delete_entretien=<?= $e['id'] ?>" class="text-red-500" onclick="return confirm('Supprimer ?')"><i class="fas fa-trash"></i></a></div>
        <?php endforeach; endif; ?>
        <form method="POST" class="mt-4 flex justify-end"><button type="submit" name="next" class="bg-blue-600 text-white px-8 py-3 rounded-xl font-semibold">Suivant →</button></form>
    </div>
    <?php endif; ?>

    <!-- ========== ÉTAPE 3: Accidents ========== -->
    <?php if($step == 3 && $annonce_id): ?>
    <div class="bg-white rounded-2xl shadow-xl p-6">
        <h2 class="text-xl font-bold mb-4">⚠️ Historique des accidents</h2>
        <form method="POST" class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-6">
            <input type="date" name="date_accident" class="border rounded-xl px-3 py-2">
            <input type="number" name="km_accident" placeholder="Km" class="border rounded-xl px-3 py-2">
            <select name="gravite" class="border rounded-xl px-3 py-2"><option value="">Gravité</option><option>mineure</option><option>moyenne</option><option>grave</option></select>
            <input type="number" name="cout_reparation" placeholder="Coût réparation" class="border rounded-xl px-3 py-2">
            <textarea name="description_accident" rows="2" placeholder="Description" class="md:col-span-2 border rounded-xl px-3 py-2"></textarea>
            <button type="submit" name="add_accident" class="bg-orange-500 text-white rounded-xl px-4 py-2">+ Ajouter accident</button>
        </form>
        <?php if($accidents): foreach($accidents as $a): ?>
        <div class="flex justify-between p-3 bg-red-50 rounded-lg mb-2"><div><?= date('d/m/Y', strtotime($a['date_accident'])) ?> - <?= number_format($a['kilometrage']) ?> km<br><small><?= $a['gravite'] ?> - <?= number_format($a['cout_reparation']) ?> DH</small></div><a href="?step=3&delete_accident=<?= $a['id'] ?>" class="text-red-500" onclick="return confirm('Supprimer ?')"><i class="fas fa-trash"></i></a></div>
        <?php endforeach; else: ?>
        <div class="bg-green-50 p-4 text-center rounded-xl mb-4"><i class="fas fa-check-circle text-green-600"></i> Aucun accident déclaré</div>
        <?php endif; ?>
        <form method="POST" class="flex justify-end"><button type="submit" name="next" class="bg-blue-600 text-white px-8 py-3 rounded-xl font-semibold">Suivant →</button></form>
    </div>
    <?php endif; ?>

    <!-- ========== ÉTAPE 4: Photos + Publication ========== -->
    <?php if($step == 4 && $annonce_id): ?>
    <div class="bg-white rounded-2xl shadow-xl overflow-hidden">
        <div class="bg-gradient-to-r from-purple-600 to-pink-600 px-6 py-4">
            <h2 class="text-white text-xl font-semibold"><i class="fas fa-camera mr-2"></i> Photos (max <?= $max_photos ?>)</h2>
        </div>
        <div class="p-6">
            <form method="POST" enctype="multipart/form-data" id="finalForm">
                <!-- Zone d'upload -->
                <div class="border-2 border-dashed border-gray-300 rounded-xl p-6 text-center cursor-pointer hover:border-blue-500 transition" id="dropzone">
                    <i class="fas fa-cloud-upload-alt text-5xl text-gray-400 mb-3"></i>
                    <p class="text-gray-500">Glissez vos photos ici ou cliquez pour sélectionner</p>
                    <p class="text-xs text-gray-400">Formats: JPG, PNG, WebP</p>
                    <input type="file" name="photos[]" id="fileInput" accept="image/jpeg,image/png,image/webp" multiple class="hidden">
                </div>
                
                <!-- Prévisualisation -->
                <div id="previewContainer" class="grid grid-cols-2 md:grid-cols-4 gap-3 mt-4">
                    <?php foreach($photos_existantes as $p): ?>
                    <div class="relative group" data-path="<?= $p['photo_path'] ?>">
                        <img src="<?= photoUrl($p['photo_path']) ?>" class="w-full h-24 object-cover rounded-lg shadow">
                        <button type="button" onclick="removeExistingPhoto(this, <?= $p['id'] ?>)" class="absolute -top-2 -right-2 bg-red-500 text-white rounded-full w-6 h-6 flex items-center justify-center text-xs hover:bg-red-600"><i class="fas fa-times"></i></button>
                    </div>
                    <?php endforeach; ?>
                </div>
                <p id="photoCount" class="text-sm text-gray-500 mt-2 text-center"><?= count($photos_existantes) ?> / <?= $max_photos ?> photos</p>
                
                <div class="flex justify-between gap-4 mt-8">
                    <button type="submit" class="flex-1 bg-green-600 hover:bg-green-700 text-white py-3 rounded-xl font-semibold transition">
                        ✅ Publier l'annonce
                    </button>
                    <a href="annonces.php" class="bg-gray-200 text-gray-700 px-6 py-3 rounded-xl font-semibold hover:bg-gray-300 text-center">Annuler</a>
                </div>
            </form>
        </div>
    </div>
    <?php endif; ?>
</div>

<script>
// Upload et preview des photos
let selectedFiles = [];
const maxPhotos = <?= $max_photos ?>;
const dropzone = document.getElementById('dropzone');
const fileInput = document.getElementById('fileInput');
const previewContainer = document.getElementById('previewContainer');
const photoCountSpan = document.getElementById('photoCount');
let currentPhotoCount = <?= count($photos_existantes ?? []) ?>;

function updatePhotoCount() {
    const total = currentPhotoCount + selectedFiles.length;
    photoCountSpan.innerHTML = `${total} / ${maxPhotos} photos`;
}

function addToPreview(file) {
    const reader = new FileReader();
    reader.onload = (e) => {
        const div = document.createElement('div');
        div.className = 'relative group';
        div.innerHTML = `
            <img src="${e.target.result}" class="preview-img w-full h-24 object-cover rounded-lg shadow">
            <button type="button" onclick="removePreviewPhoto(this)" class="absolute -top-2 -right-2 bg-red-500 text-white rounded-full w-6 h-6 flex items-center justify-center text-xs hover:bg-red-600">
                <i class="fas fa-times"></i>
            </button>
        `;
        previewContainer.appendChild(div);
    };
    reader.readAsDataURL(file);
}

function removePreviewPhoto(btn) {
    const div = btn.closest('.relative');
    const index = Array.from(previewContainer.children).indexOf(div);
    if (index !== -1 && index >= currentPhotoCount) {
        selectedFiles.splice(index - currentPhotoCount, 1);
        div.remove();
        updatePhotoCount();
        updateFileInput();
    }
}

function removeExistingPhoto(btn, photoId) {
    if(confirm('Supprimer cette photo ?')) {
        fetch(`delete_photo.php?id=${photoId}&annonce_id=<?= $annonce_id ?>`)
            .then(() => {
                btn.closest('.relative').remove();
                currentPhotoCount--;
                updatePhotoCount();
            });
    }
}

function updateFileInput() {
    const dataTransfer = new DataTransfer();
    selectedFiles.forEach(file => dataTransfer.items.add(file));
    fileInput.files = dataTransfer.files;
}

function addFiles(newFiles) {
    const remaining = maxPhotos - (currentPhotoCount + selectedFiles.length);
    const filesToAdd = newFiles.slice(0, remaining);
    
    filesToAdd.forEach(file => {
        if (file.type.startsWith('image/')) {
            selectedFiles.push(file);
            addToPreview(file);
        }
    });
    
    updatePhotoCount();
    updateFileInput();
}

dropzone.addEventListener('click', () => fileInput.click());
dropzone.addEventListener('dragover', (e) => { e.preventDefault(); dropzone.classList.add('border-blue-500', 'bg-blue-50'); });
dropzone.addEventListener('dragleave', () => { dropzone.classList.remove('border-blue-500', 'bg-blue-50'); });
dropzone.addEventListener('drop', (e) => { e.preventDefault(); dropzone.classList.remove('border-blue-500', 'bg-blue-50'); addFiles(Array.from(e.dataTransfer.files)); });
fileInput.addEventListener('change', (e) => { addFiles(Array.from(e.target.files)); fileInput.value = ''; });
</script>

<?php require_once '../includes/footer.php'; ?>
