<?php
require_once '../includes/header.php';

if(!isset($_SESSION['user_id'])) {
    header('Location: /auth/login.php');
    exit();
}

$error = '';
$success = '';
$annonce_id = null;

// Liste des marques
$marques = [
    'Renault', 'Dacia', 'Peugeot', 'Citroën', 'Volkswagen', 
    'Toyota', 'Hyundai', 'Kia', 'Ford', 'Fiat', 'BMW', 
    'Mercedes', 'Audi', 'Opel', 'Nissan', 'Honda'
];

// Configuration des images
$max_photos = 8;
$allowed_types = ['image/jpeg', 'image/png', 'image/webp', 'image/jpg'];
$upload_dir = __DIR__ . '/uploads/voitures/'; // Standardiser le dossier d'upload

// Créer le dossier s'il n'existe pas
if(!file_exists($upload_dir)) {
    mkdir($upload_dir, 0755, true);
}

// Traitement du formulaire principal
if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['save_annonce'])) {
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
    $historique_entretien = $_POST['historique_entretien'];
    $nb_proprietaires = (int)$_POST['nb_proprietaires'];
    $accident = isset($_POST['accident']) ? 1 : 0;
    
    // Validation
    if(empty($marque) || empty($modele) || empty($annee) || empty($kilometrage) || empty($prix)) {
        $error = "Veuillez remplir tous les champs obligatoires.";
    } else {
        // Insérer l'annonce
        $stmt = $pdo->prepare("
            INSERT INTO annonces (
                utilisateur_id, marque, modele, annee, kilometrage, boite, carburant,
                prix, couleur, puissance, description, historique_entretien, nb_proprietaires, accident, statut
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'active')
        ");
        $stmt->execute([
            $_SESSION['user_id'], $marque, $modele, $annee, $kilometrage, $boite, $carburant,
            $prix, $couleur, $puissance, $description, $historique_entretien, $nb_proprietaires, $accident
        ]);
        
        $annonce_id = $pdo->lastInsertId();
        
        // Calculer le Car Score
        require_once '../includes/functions.php';
        $car_score = calculerCarScore($annee, $kilometrage, $historique_entretien, $nb_proprietaires, $accident);
        
        $stmt = $pdo->prepare("UPDATE annonces SET car_score = ? WHERE id = ?");
        $stmt->execute([$car_score, $annonce_id]);
        
        $_SESSION['temp_annonce_id'] = $annonce_id;
        header('Location: ajouter_photo.php?step=photos&id=' . $annonce_id);
        exit();
    }
}

// Traitement des photos (upload via AJAX)
if(isset($_GET['action']) && $_GET['action'] == 'upload_photo' && isset($_FILES['photo'])) {
    $annonce_id = (int)$_GET['id'];
    
    // Vérifier le nombre de photos existantes
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM photos_voiture WHERE annonce_id = ?");
    $stmt->execute([$annonce_id]);
    $count = $stmt->fetchColumn();
    
    if($count >= $max_photos) {
        echo json_encode(['error' => 'Maximum ' . $max_photos . ' photos atteint']);
        exit();
    }
    
    $file = $_FILES['photo'];
    
    if($file['error'] === UPLOAD_ERR_OK) {
        $file_type = mime_content_type($file['tmp_name']);
        
        if(!in_array($file_type, $allowed_types)) {
            echo json_encode(['error' => 'Type de fichier non autorisé']);
            exit();
        }
        
        $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
        $new_name = 'voiture_' . $annonce_id . '_' . time() . '_' . uniqid() . '.' . $extension;
        $destination = $upload_dir . $new_name;
        
        if(move_uploaded_file($file['tmp_name'], $destination)) {
            $ordre = $count;
            $stmt = $pdo->prepare("INSERT INTO photos_voiture (annonce_id, photo_path, ordre) VALUES (?, ?, ?)");
            $stmt->execute([$annonce_id, 'pages/uploads/voitures/' . $new_name, $ordre]);
            
            echo json_encode([
                'success' => true,
                'photo_id' => $pdo->lastInsertId(),
                'path' => 'pages/uploads/voitures/' . $new_name
            ]);
            exit();
        }
    }
    
    echo json_encode(['error' => 'Erreur lors de l\'upload']);
    exit();
}

// Supprimer une photo
if(isset($_GET['action']) && $_GET['action'] == 'delete_photo' && isset($_GET['photo_id'])) {
    $photo_id = (int)$_GET['photo_id'];
    
    $stmt = $pdo->prepare("SELECT photo_path FROM photos_voiture WHERE id = ?");
    $stmt->execute([$photo_id]);
    $photo = $stmt->fetch();
    
    if($photo) {
        $file_path = __DIR__ . '/../' . $photo['photo_path'];
        if(file_exists($file_path)) {
            unlink($file_path);
        }
        
        $stmt = $pdo->prepare("DELETE FROM photos_voiture WHERE id = ?");
        $stmt->execute([$photo_id]);
    }
    
    header('Location: ajouter_photo.php?step=photos&id=' . $_GET['annonce_id']);
    exit();
}

// Terminer et publier
if(isset($_GET['action']) && $_GET['action'] == 'finish') {
    $annonce_id = (int)$_GET['id'];
    unset($_SESSION['temp_annonce_id']);
    header('Location: annonce.php?id=' . $annonce_id . '&success=1');
    exit();
}

// Récupérer les photos existantes
$photos = [];
if(isset($_GET['id']) && $_GET['step'] == 'photos') {
    $annonce_id = (int)$_GET['id'];
    $stmt = $pdo->prepare("SELECT * FROM photos_voiture WHERE annonce_id = ? ORDER BY ordre ASC");
    $stmt->execute([$annonce_id]);
    $photos = $stmt->fetchAll();
}
?>

<div class="max-w-4xl mx-auto fade-in">
    
    <?php if(!isset($_GET['step']) || $_GET['step'] != 'photos'): ?>
    <!-- FORMULAIRE PRINCIPAL -->
    <div class="bg-white rounded-xl shadow-lg p-6">
        <h1 class="text-3xl font-bold mb-6">📝 Vendre ma voiture</h1>
        
        <?php if($error): ?>
            <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4">
                <?= $error ?>
            </div>
        <?php endif; ?>
        
        <form method="POST" action="" enctype="multipart/form-data">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <!-- Section: Informations générales -->
                <div class="md:col-span-2">
                    <h2 class="text-xl font-bold text-gray-700 border-b pb-2 mb-4">🚗 Informations générales</h2>
                </div>
                
                <div>
                    <label class="block text-gray-700 mb-2">Marque *</label>
                    <select name="marque" required class="w-full border rounded-lg px-4 py-2">
                        <option value="">Sélectionnez</option>
                        <?php foreach($marques as $m): ?>
                            <option value="<?= $m ?>"><?= $m ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div>
                    <label class="block text-gray-700 mb-2">Modèle *</label>
                    <input type="text" name="modele" required placeholder="Ex: Clio, Sandero..."
                           class="w-full border rounded-lg px-4 py-2">
                </div>
                
                <div>
                    <label class="block text-gray-700 mb-2">Année *</label>
                    <select name="annee" required class="w-full border rounded-lg px-4 py-2">
                        <option value="">Sélectionnez</option>
                        <?php for($y = date('Y'); $y >= 1990; $y--): ?>
                            <option value="<?= $y ?>"><?= $y ?></option>
                        <?php endfor; ?>
                    </select>
                </div>
                
                <div>
                    <label class="block text-gray-700 mb-2">Kilométrage (km) *</label>
                    <input type="number" name="kilometrage" required placeholder="Ex: 85000"
                           class="w-full border rounded-lg px-4 py-2">
                </div>
                
                <div>
                    <label class="block text-gray-700 mb-2">Boîte de vitesses</label>
                    <select name="boite" class="w-full border rounded-lg px-4 py-2">
                        <option value="Manuelle">Manuelle</option>
                        <option value="Automatique">Automatique</option>
                        <option value="Semi-automatique">Semi-automatique</option>
                    </select>
                </div>
                
                <div>
                    <label class="block text-gray-700 mb-2">Carburant</label>
                    <select name="carburant" class="w-full border rounded-lg px-4 py-2">
                        <option value="Essence">Essence</option>
                        <option value="Diesel">Diesel</option>
                        <option value="Hybride">Hybride</option>
                        <option value="Electrique">Électrique</option>
                    </select>
                </div>
                
                <div>
                    <label class="block text-gray-700 mb-2">Prix (DH) *</label>
                    <input type="number" name="prix" required placeholder="Ex: 75000"
                           class="w-full border rounded-lg px-4 py-2">
                </div>
                
                <div>
                    <label class="block text-gray-700 mb-2">Couleur</label>
                    <input type="text" name="couleur" placeholder="Ex: Rouge, Bleu..."
                           class="w-full border rounded-lg px-4 py-2">
                </div>
                
                <div>
                    <label class="block text-gray-700 mb-2">Puissance (CV)</label>
                    <input type="number" name="puissance" placeholder="Ex: 90"
                           class="w-full border rounded-lg px-4 py-2">
                </div>
                
                <!-- Section: Historique -->
                <div class="md:col-span-2 mt-4">
                    <h2 class="text-xl font-bold text-gray-700 border-b pb-2 mb-4">📋 Historique & état</h2>
                </div>
                
                <div>
                    <label class="block text-gray-700 mb-2">Historique d'entretien</label>
                    <select name="historique_entretien" class="w-full border rounded-lg px-4 py-2">
                        <option value="oui">✅ Oui, suivi chez concessionnaire</option>
                        <option value="partiel">⚠️ Partiel (quelques factures)</option>
                        <option value="non">❌ Non disponible</option>
                    </select>
                </div>
                
                <div>
                    <label class="block text-gray-700 mb-2">Nombre de propriétaires</label>
                    <select name="nb_proprietaires" class="w-full border rounded-lg px-4 py-2">
                        <option value="1">1 (première main)</option>
                        <option value="2">2</option>
                        <option value="3">3</option>
                        <option value="4">4 ou plus</option>
                    </select>
                </div>
                
                <div>
                    <label class="flex items-center gap-2">
                        <input type="checkbox" name="accident" value="1">
                        <span class="text-gray-700">⚠️ La voiture a eu un accident</span>
                    </label>
                </div>
                
                <div class="md:col-span-2">
                    <label class="block text-gray-700 mb-2">Description détaillée</label>
                    <textarea name="description" rows="5" 
                              placeholder="Décrivez l'état de la voiture, les options, les points forts..."
                              class="w-full border rounded-lg px-4 py-2"></textarea>
                </div>
            </div>
            
            <div class="mt-6">
                <button type="submit" name="save_annonce" class="bg-blue-600 text-white px-8 py-3 rounded-lg hover:bg-blue-700">
                    Continuer → Ajouter des photos
                </button>
            </div>
        </form>
    </div>
    
    <?php else: ?>
    <!-- PAGE D'AJOUT DE PHOTOS -->
    <div class="bg-white rounded-xl shadow-lg p-6">
        <h1 class="text-3xl font-bold mb-2">📸 Ajouter des photos</h1>
        <p class="text-gray-500 mb-6">Maximum <?= $max_photos ?> photos (JPG, PNG, WebP)</p>
        
        <!-- Zone d'upload -->
        <div id="dropzone" class="border-2 border-dashed border-gray-300 rounded-lg p-8 text-center cursor-pointer hover:border-blue-500 transition">
            <i class="fas fa-cloud-upload-alt text-5xl text-gray-400 mb-3"></i>
            <p class="text-gray-500">Glissez vos photos ici ou cliquez pour sélectionner</p>
            <p class="text-xs text-gray-400 mt-2">Formats acceptés: JPG, PNG, WebP</p>
            <input type="file" id="fileInput" accept="image/jpeg,image/png,image/webp" multiple style="display:none">
        </div>
        
        <div id="uploadProgress" class="mt-4 hidden">
            <div class="bg-gray-200 rounded-full h-2">
                <div id="progressBar" class="bg-blue-600 rounded-full h-2" style="width: 0%"></div>
            </div>
            <p id="progressText" class="text-sm text-gray-500 mt-1">Upload en cours...</p>
        </div>
        
        <!-- Galerie des photos -->
        <div id="photoGallery" class="grid grid-cols-2 md:grid-cols-4 gap-4 mt-6">
            <?php foreach($photos as $photo): ?>
            <div class="relative group" data-photo-id="<?= $photo['id'] ?>">
                <img src="/<?= $photo['photo_path'] ?>" 
                     class="w-full h-32 object-cover rounded-lg">
                <button onclick="deletePhoto(<?= $photo['id'] ?>, <?= $annonce_id ?>)" 
                        class="absolute top-2 right-2 bg-red-500 text-white rounded-full w-6 h-6 flex items-center justify-center opacity-0 group-hover:opacity-100 transition">
                    <i class="fas fa-times text-xs"></i>
                </button>
            </div>
            <?php endforeach; ?>
        </div>
        
        <div class="flex justify-between mt-6">
            <a href="ajouter_avance.php" class="bg-gray-300 text-gray-700 px-6 py-2 rounded-lg hover:bg-gray-400">
                ← Retour
            </a>
            <a href="?action=finish&id=<?= $annonce_id ?>" 
               class="bg-green-600 text-white px-8 py-2 rounded-lg hover:bg-green-700"
               onclick="return confirm('Terminer et publier l\'annonce ?')">
                ✅ Publier l'annonce
            </a>
        </div>
    </div>
    <?php endif; ?>
</div>

<script>
// Upload de photos via AJAX
const dropzone = document.getElementById('dropzone');
const fileInput = document.getElementById('fileInput');
const photoGallery = document.getElementById('photoGallery');
const uploadProgress = document.getElementById('uploadProgress');
const progressBar = document.getElementById('progressBar');
const progressText = document.getElementById('progressText');

let currentPhotoCount = <?= count($photos) ?>;
const maxPhotos = <?= $max_photos ?>;
const annonceId = <?= $annonce_id ?? 0 ?>;

dropzone.addEventListener('click', () => fileInput.click());
dropzone.addEventListener('dragover', (e) => {
    e.preventDefault();
    dropzone.classList.add('border-blue-500', 'bg-blue-50');
});
dropzone.addEventListener('dragleave', () => {
    dropzone.classList.remove('border-blue-500', 'bg-blue-50');
});
dropzone.addEventListener('drop', (e) => {
    e.preventDefault();
    dropzone.classList.remove('border-blue-500', 'bg-blue-50');
    const files = e.dataTransfer.files;
    uploadFiles(files);
});

fileInput.addEventListener('change', (e) => {
    uploadFiles(e.target.files);
});

function uploadFiles(files) {
    if(currentPhotoCount >= maxPhotos) {
        alert('Maximum ' + maxPhotos + ' photos atteint');
        return;
    }
    
    const filesToUpload = Array.from(files).slice(0, maxPhotos - currentPhotoCount);
    
    uploadProgress.classList.remove('hidden');
    let uploaded = 0;
    
    filesToUpload.forEach(file => {
        const formData = new FormData();
        formData.append('photo', file);
        
        fetch('?action=upload_photo&id=' + annonceId, {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if(data.success) {
                addPhotoToGallery(data.path, data.photo_id);
                uploaded++;
                progressBar.style.width = (uploaded / filesToUpload.length * 100) + '%';
                progressText.innerText = `Upload ${uploaded}/${filesToUpload.length}...`;
                
                if(uploaded === filesToUpload.length) {
                    setTimeout(() => {
                        uploadProgress.classList.add('hidden');
                        progressBar.style.width = '0%';
                    }, 1000);
                }
            } else {
                alert('Erreur: ' + data.error);
            }
        })
        .catch(error => {
            console.error('Error:', error);
        });
    });
}

function addPhotoToGallery(path, photoId) {
    const div = document.createElement('div');
    div.className = 'relative group';
    div.setAttribute('data-photo-id', photoId);
    div.innerHTML = `
        <img src="/${path}" class="w-full h-32 object-cover rounded-lg">
        <button onclick="deletePhoto(${photoId}, ${annonceId})" 
                class="absolute top-2 right-2 bg-red-500 text-white rounded-full w-6 h-6 flex items-center justify-center opacity-0 group-hover:opacity-100 transition">
            <i class="fas fa-times text-xs"></i>
        </button>
    `;
    photoGallery.appendChild(div);
    currentPhotoCount++;
}

function deletePhoto(photoId, annonceId) {
    if(confirm('Supprimer cette photo ?')) {
        fetch('?action=delete_photo&photo_id=' + photoId + '&annonce_id=' + annonceId)
        .then(() => {
            const element = document.querySelector(`[data-photo-id="${photoId}"]`);
            if(element) element.remove();
            currentPhotoCount--;
        });
    }
}
</script>

<style>
#dropzone {
    transition: all 0.3s ease;
}
</style>

<?php require_once '../includes/footer.php'; ?>
