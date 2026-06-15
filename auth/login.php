<?php
require_once '../includes/header.php';

// Rediriger si déjà connecté
if(isset($_SESSION['user_id'])) {
    header('Location: /index.php');
    exit();
}

$error = '';

if($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    
    if(empty($email) || empty($password)) {
        $error = "Veuillez remplir tous les champs.";
    } else {
        // Chercher l'utilisateur
        $stmt = $pdo->prepare("SELECT * FROM utilisateurs WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        
        if($user && password_verify($password, $user['password'])) {
            // Vérifier si le compte est actif
            if($user['statut_compte'] != 'actif') {
                $error = "Votre compte est suspendu. Contactez l'administrateur.";
            } else {
                // Créer la session
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_nom'] = $user['nom'];
                $_SESSION['user_email'] = $user['email'];
                $_SESSION['user_role'] = $user['role'];
                $_SESSION['user_verifie'] = $user['est_verifie'] ?? 0;
                
                // Mettre à jour dernier_connexion (si la colonne existe)
                try {
                    $stmt = $pdo->query("SHOW COLUMNS FROM utilisateurs LIKE 'dernier_connexion'");
                    if($stmt->rowCount() > 0) {
                        $stmt = $pdo->prepare("UPDATE utilisateurs SET dernier_connexion = NOW() WHERE id = ?");
                        $stmt->execute([$user['id']]);
                    }
                } catch(PDOException $e) {
                    // Ignorer
                }
                
                // Journaliser la connexion
                try {
                    $stmt = $pdo->prepare("INSERT INTO logs (utilisateur_id, action, ip_address) VALUES (?, 'connexion', ?)");
                    $stmt->execute([$user['id'], $_SERVER['REMOTE_ADDR']]);
                } catch(PDOException $e) {
                    // Ignorer si la table logs n'existe pas
                }
                
                // Redirection selon le rôle
                if($user['role'] == 'admin') {
                    header('Location: /admin/dashboard.php');
                } else {
                    header('Location: /index.php');
                }
                exit();
            }
        } else {
            $error = "Email ou mot de passe incorrect.";
        }
    }
}
?>

<div class="max-w-md mx-auto bg-white rounded-xl shadow-lg p-8 fade-in">
    <h2 class="text-2xl font-bold text-center mb-6">🔐 Connexion</h2>
    
    <?php if($error): ?>
        <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4">
            <?= $error ?>
        </div>
    <?php endif; ?>
    
    <form method="POST" action="">
        <div class="mb-4">
            <label class="block text-gray-700 mb-2">Email</label>
            <input type="email" name="email" required 
                   class="w-full border rounded-lg px-4 py-2 focus:outline-none focus:border-blue-500">
        </div>
        
        <div class="mb-6">
            <label class="block text-gray-700 mb-2">Mot de passe</label>
            <input type="password" name="password" required 
                   class="w-full border rounded-lg px-4 py-2 focus:outline-none focus:border-blue-500">
        </div>
        
        <button type="submit" class="w-full bg-blue-600 text-white py-2 rounded-lg hover:bg-blue-700 transition">
            Se connecter
        </button>
    </form>
    
    <p class="text-center text-gray-600 mt-4">
        Pas de compte ? 
        <a href="register.php" class="text-blue-600 hover:underline">Créer un compte</a>
    </p>
    
    <div class="mt-6 p-4 bg-gray-50 rounded-lg">
        <p class="text-sm text-gray-500 text-center">
            <strong>Comptes de test:</strong><br>
            admin@autonova.ma / password123<br>
            mohammed@email.com / password123
        </p>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
