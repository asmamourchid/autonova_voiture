<?php
require_once '../includes/header.php';

// Rediriger si déjà connecté
if(isset($_SESSION['user_id'])) {
    header('Location: /index.php');
    exit();
}

$error = '';
$success = '';

if($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nom = trim($_POST['nom']);
    $email = trim($_POST['email']);
    $telephone = trim($_POST['telephone']);
    $ville = trim($_POST['ville']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    
    // Validation
    if(empty($nom) || empty($email) || empty($password)) {
        $error = "Veuillez remplir tous les champs obligatoires.";
    } elseif(!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Email invalide.";
    } elseif(strlen($password) < 6) {
        $error = "Le mot de passe doit contenir au moins 6 caractères.";
    } elseif($password != $confirm_password) {
        $error = "Les mots de passe ne correspondent pas.";
    } else {
        // Vérifier si l'email existe déjà
        $stmt = $pdo->prepare("SELECT id FROM utilisateurs WHERE email = ?");
        $stmt->execute([$email]);
        
        if($stmt->fetch()) {
            $error = "Cet email est déjà utilisé.";
        } else {
            // Hacher le mot de passe
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            
            // Insérer l'utilisateur
            $stmt = $pdo->prepare("
                INSERT INTO utilisateurs (nom, email, telephone, ville, password, role) 
                VALUES (?, ?, ?, ?, ?, 'acheteur')
            ");
            
            if($stmt->execute([$nom, $email, $telephone, $ville, $hashed_password])) {
                $success = "Inscription réussie ! Vous pouvez maintenant vous connecter.";
                
                // Journaliser l'inscription
                $user_id = $pdo->lastInsertId();
                $stmt = $pdo->prepare("INSERT INTO logs (utilisateur_id, action, ip_address) VALUES (?, 'inscription', ?)");
                $stmt->execute([$user_id, $_SERVER['REMOTE_ADDR']]);
                
                // Redirection automatique après 2 secondes
                header("refresh:2;url=login.php");
            } else {
                $error = "Erreur lors de l'inscription. Réessayez.";
            }
        }
    }
}
?>

<div class="max-w-md mx-auto bg-white rounded-xl shadow-lg p-8 fade-in">
    <h2 class="text-2xl font-bold text-center mb-6">📝 Créer un compte</h2>
    
    <?php if($error): ?>
        <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4">
            <?= $error ?>
        </div>
    <?php endif; ?>
    
    <?php if($success): ?>
        <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-4">
            <?= $success ?>
        </div>
    <?php endif; ?>
    
    <form method="POST" action="">
        <div class="mb-4">
            <label class="block text-gray-700 mb-2">Nom complet *</label>
            <input type="text" name="nom" required 
                   class="w-full border rounded-lg px-4 py-2 focus:outline-none focus:border-blue-500">
        </div>
        
        <div class="mb-4">
            <label class="block text-gray-700 mb-2">Email *</label>
            <input type="email" name="email" required 
                   class="w-full border rounded-lg px-4 py-2 focus:outline-none focus:border-blue-500">
        </div>
        
        <div class="mb-4">
            <label class="block text-gray-700 mb-2">Téléphone</label>
            <input type="tel" name="telephone" 
                   class="w-full border rounded-lg px-4 py-2 focus:outline-none focus:border-blue-500">
        </div>
        
        <div class="mb-4">
            <label class="block text-gray-700 mb-2">Ville</label>
            <select name="ville" class="w-full border rounded-lg px-4 py-2">
                <option value="">Sélectionnez</option>
                <option>Casablanca</option>
                <option>Rabat</option>
                <option>Marrakech</option>
                <option>Tanger</option>
                <option>Fès</option>
                <option>Agadir</option>
                <option>Autre</option>
            </select>
        </div>
        
        <div class="mb-4">
            <label class="block text-gray-700 mb-2">Mot de passe *</label>
            <input type="password" name="password" required 
                   class="w-full border rounded-lg px-4 py-2 focus:outline-none focus:border-blue-500">
            <p class="text-xs text-gray-500 mt-1">Minimum 6 caractères</p>
        </div>
        
        <div class="mb-6">
            <label class="block text-gray-700 mb-2">Confirmer mot de passe *</label>
            <input type="password" name="confirm_password" required 
                   class="w-full border rounded-lg px-4 py-2 focus:outline-none focus:border-blue-500">
        </div>
        
        <button type="submit" class="w-full bg-blue-600 text-white py-2 rounded-lg hover:bg-blue-700 transition">
            S'inscrire
        </button>
    </form>
    
    <p class="text-center text-gray-600 mt-4">
        Déjà un compte ? 
        <a href="login.php" class="text-blue-600 hover:underline">Se connecter</a>
    </p>
</div>

<?php require_once '../includes/footer.php'; ?>
