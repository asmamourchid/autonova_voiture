<?php
require_once '../includes/header.php';

// Vérifier si connecté
if(!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$message = '';
$error = '';

// Récupérer les infos utilisateur
$stmt = $pdo->prepare("SELECT * FROM utilisateurs WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

// Compter les annonces
$stmt = $pdo->prepare("SELECT COUNT(*) FROM annonces WHERE utilisateur_id = ?");
$stmt->execute([$user_id]);
$nb_annonces = $stmt->fetchColumn();

// Compter les messages
$stmt = $pdo->prepare("SELECT COUNT(*) FROM messages WHERE destinataire_id = ? AND lu = 0");
$stmt->execute([$user_id]);
$nb_messages_non_lus = $stmt->fetchColumn();

// Mise à jour du profil
if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_profil'])) {
    $nom = trim($_POST['nom']);
    $telephone = trim($_POST['telephone']);
    $ville = trim($_POST['ville']);
    
    $stmt = $pdo->prepare("UPDATE utilisateurs SET nom = ?, telephone = ?, ville = ? WHERE id = ?");
    if($stmt->execute([$nom, $telephone, $ville, $user_id])) {
        $_SESSION['user_nom'] = $nom;
        $message = "Profil mis à jour !";
        // Recharger les données
        $stmt = $pdo->prepare("SELECT * FROM utilisateurs WHERE id = ?");
        $stmt->execute([$user_id]);
        $user = $stmt->fetch();
    } else {
        $error = "Erreur lors de la mise à jour.";
    }
}

// Changement de mot de passe
if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_password'])) {
    $old_password = $_POST['old_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];
    
    if(!password_verify($old_password, $user['password'])) {
        $error = "Ancien mot de passe incorrect.";
    } elseif(strlen($new_password) < 6) {
        $error = "Le nouveau mot de passe doit contenir au moins 6 caractères.";
    } elseif($new_password != $confirm_password) {
        $error = "Les mots de passe ne correspondent pas.";
    } else {
        $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("UPDATE utilisateurs SET password = ? WHERE id = ?");
        if($stmt->execute([$hashed_password, $user_id])) {
            $message = "Mot de passe changé avec succès !";
        } else {
            $error = "Erreur lors du changement.";
        }
    }
}
?>

<div class="max-w-4xl mx-auto">
    <div class="flex justify-between items-center mb-6">
        <h1 class="text-3xl font-bold">👤 Mon profil</h1>
        <?php if($user['est_verifie']): ?>
            <span class="bg-green-100 text-green-700 px-3 py-1 rounded-full text-sm">
                ✅ Vendeur vérifié
            </span>
        <?php endif; ?>
    </div>
    
    <?php if($message): ?>
        <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-4">
            <?= $message ?>
        </div>
    <?php endif; ?>
    
    <?php if($error): ?>
        <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4">
            <?= $error ?>
        </div>
    <?php endif; ?>
    
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
        <!-- Sidebar -->
        <div class="bg-white rounded-xl shadow-lg p-6">
            <div class="text-center mb-6">
                <div class="w-24 h-24 bg-blue-100 rounded-full flex items-center justify-center mx-auto text-4xl">
                    <?= strtoupper(substr($user['nom'], 0, 1)) ?>
                </div>
                <h3 class="font-bold mt-3"><?= htmlspecialchars($user['nom']) ?></h3>
                <p class="text-gray-500 text-sm"><?= $user['email'] ?></p>
            </div>
            
            <div class="border-t pt-4">
                <div class="flex justify-between py-2">
                    <span class="text-gray-600">📊 Rôle:</span>
                    <span class="font-semibold">
                        <?= $user['role'] == 'admin' ? 'Administrateur' : ($user['role'] == 'vendeur' ? 'Vendeur' : 'Acheteur') ?>
                    </span>
                </div>
                <div class="flex justify-between py-2">
                    <span class="text-gray-600">🚗 Annonces:</span>
                    <span class="font-semibold"><?= $nb_annonces ?></span>
                </div>
                <div class="flex justify-between py-2">
                    <span class="text-gray-600">⭐ Note:</span>
                    <span class="font-semibold"><?= $user['note_moyenne'] ?>/5</span>
                </div>
                <div class="flex justify-between py-2">
                    <span class="text-gray-600">📧 Messages:</span>
                    <span class="font-semibold text-blue-600"><?= $nb_messages_non_lus ?> non lus</span>
                </div>
            </div>
        </div>
        
        <!-- Main content -->
        <div class="md:col-span-2 space-y-6">
            <!-- Formulaire modification profil -->
            <div class="bg-white rounded-xl shadow-lg p-6">
                <h2 class="text-xl font-bold mb-4">✏️ Modifier mes informations</h2>
                <form method="POST" action="">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-gray-700 mb-1">Nom complet</label>
                            <input type="text" name="nom" value="<?= htmlspecialchars($user['nom']) ?>" 
                                   class="w-full border rounded-lg px-3 py-2">
                        </div>
                        <div>
                            <label class="block text-gray-700 mb-1">Email</label>
                            <input type="email" value="<?= htmlspecialchars($user['email']) ?>" disabled
                                   class="w-full bg-gray-100 border rounded-lg px-3 py-2">
                        </div>
                        <div>
                            <label class="block text-gray-700 mb-1">Téléphone</label>
                            <input type="tel" name="telephone" value="<?= htmlspecialchars($user['telephone']) ?>" 
                                   class="w-full border rounded-lg px-3 py-2">
                        </div>
                        <div>
                            <label class="block text-gray-700 mb-1">Ville</label>
                            <select name="ville" class="w-full border rounded-lg px-3 py-2">
                                <option value="">Sélectionnez</option>
                                <option <?= $user['ville'] == 'Casablanca' ? 'selected' : '' ?>>Casablanca</option>
                                <option <?= $user['ville'] == 'Rabat' ? 'selected' : '' ?>>Rabat</option>
                                <option <?= $user['ville'] == 'Marrakech' ? 'selected' : '' ?>>Marrakech</option>
                                <option <?= $user['ville'] == 'Tanger' ? 'selected' : '' ?>>Tanger</option>
                                <option <?= $user['ville'] == 'Fès' ? 'selected' : '' ?>>Fès</option>
                            </select>
                        </div>
                    </div>
                    <button type="submit" name="update_profil" class="mt-4 bg-blue-600 text-white px-6 py-2 rounded-lg hover:bg-blue-700">
                        Mettre à jour
                    </button>
                </form>
            </div>
            
            <!-- Formulaire changement mot de passe -->
            <div class="bg-white rounded-xl shadow-lg p-6">
                <h2 class="text-xl font-bold mb-4">🔑 Changer mon mot de passe</h2>
                <form method="POST" action="">
                    <div class="space-y-4">
                        <div>
                            <label class="block text-gray-700 mb-1">Ancien mot de passe</label>
                            <input type="password" name="old_password" required 
                                   class="w-full border rounded-lg px-3 py-2">
                        </div>
                        <div>
                            <label class="block text-gray-700 mb-1">Nouveau mot de passe</label>
                            <input type="password" name="new_password" required 
                                   class="w-full border rounded-lg px-3 py-2">
                        </div>
                        <div>
                            <label class="block text-gray-700 mb-1">Confirmer nouveau mot de passe</label>
                            <input type="password" name="confirm_password" required 
                                   class="w-full border rounded-lg px-3 py-2">
                        </div>
                    </div>
                    <button type="submit" name="update_password" class="mt-4 bg-gray-600 text-white px-6 py-2 rounded-lg hover:bg-gray-700">
                        Changer le mot de passe
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
