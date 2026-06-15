<?php
// install.php - AutoNova.ma
error_reporting(E_ALL);
ini_set('display_errors', 1);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AutoNova.ma - Installation</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        * { font-family: 'Inter', sans-serif; }
        .gradient-bg { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); }
        .card-hover { transition: all 0.3s ease; }
        .card-hover:hover { transform: translateY(-3px); box-shadow: 0 20px 25px -5px rgba(0,0,0,0.1); }
        .animate-pulse-slow { animation: pulse 2s cubic-bezier(0.4, 0, 0.6, 1) infinite; }
        @keyframes pulse { 0%, 100% { opacity: 1; } 50% { opacity: 0.7; } }
    </style>
</head>
<body class="bg-gray-50">

<div class="min-h-screen flex items-center justify-center p-6">
    <div class="max-w-3xl w-full">

        <!-- Header -->
        <div class="text-center mb-8">
            <div class="flex justify-center mb-4">
                <div class="gradient-bg w-20 h-20 rounded-2xl flex items-center justify-center shadow-lg">
                    <span class="text-white text-3xl font-black">A</span>
                </div>
            </div>
            <h1 class="text-3xl font-bold text-gray-800">AutoNova<span class="text-red-500">.ma</span></h1>
            <p class="text-gray-500 mt-1">Installation de la plateforme</p>
        </div>

        <!-- Carte principale -->
        <div class="bg-white rounded-2xl shadow-xl overflow-hidden card-hover">
            <div class="gradient-bg px-6 py-4">
                <h2 class="text-white text-xl font-semibold flex items-center gap-2">
                    <i class="fas fa-database"></i> Installation
                </h2>
            </div>
            
            <div class="p-6">
                <?php
                try {
                    // 1. Vérifier le fichier SQL
                    $sql_file = __DIR__ . '/database/autonova.sql';
                    
                    if (!file_exists($sql_file)) {
                        throw new Exception("Fichier SQL introuvable : " . $sql_file);
                    }
                    
                    // 2. Connexion à MySQL
                    $pdo = new PDO("mysql:host=localhost;charset=utf8mb4", "root", "");
                    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
                    
                    // 3. Supprimer l'ancienne base
                    $pdo->exec("DROP DATABASE IF EXISTS autonova");
                    echo '<div class="bg-blue-50 border border-blue-200 text-blue-700 px-4 py-3 rounded-lg mb-4 flex items-center gap-3">
                            <i class="fas fa-trash-alt"></i>
                            <span>🗑️ Ancienne base de données supprimée</span>
                          </div>';
                    
                    // 4. Exécuter le script SQL
                    $sql = file_get_contents($sql_file);
                    $pdo->exec($sql);
                    
                    echo '<div class="bg-green-50 border border-green-200 text-green-700 px-4 py-3 rounded-lg mb-4 flex items-center gap-3">
                            <i class="fas fa-check-circle text-green-600 text-xl"></i>
                            <div>
                                <strong class="font-bold">✅ Installation réussie !</strong><br>
                                <span class="text-sm">Base de données "autonova" créée avec toutes les tables.</span>
                            </div>
                          </div>';
                    
                    // 5. Afficher les comptes de test
                    echo '
                    <div class="bg-gray-50 rounded-xl p-5 mb-6 border border-gray-200">
                        <h3 class="font-bold text-gray-800 mb-3 flex items-center gap-2">
                            <i class="fas fa-users text-blue-600"></i> Comptes de test
                        </h3>
                        <div class="space-y-2">
                            <div class="flex items-center justify-between p-3 bg-white rounded-lg shadow-sm">
                                <div class="flex items-center gap-3">
                                    <div class="w-10 h-10 bg-red-100 rounded-full flex items-center justify-center"><i class="fas fa-crown text-red-600"></i></div>
                                    <div><p class="font-semibold">Administrateur</p><p class="text-xs text-gray-500">admin@autonova.ma</p></div>
                                </div>
                                <code class="bg-gray-100 px-3 py-1 rounded-lg text-sm">password123</code>
                            </div>
                            <div class="flex items-center justify-between p-3 bg-white rounded-lg shadow-sm">
                                <div class="flex items-center gap-3">
                                    <div class="w-10 h-10 bg-green-100 rounded-full flex items-center justify-center"><i class="fas fa-store text-green-600"></i></div>
                                    <div><p class="font-semibold">Vendeur</p><p class="text-xs text-gray-500">mohammed@email.com</p></div>
                                </div>
                                <code class="bg-gray-100 px-3 py-1 rounded-lg text-sm">password123</code>
                            </div>
                        </div>
                    </div>';
                    
                    // 6. Boutons d'action
                    echo '
                    <div class="flex flex-wrap gap-4 mt-4">
                        <a href="index.php" class="flex-1 bg-blue-600 hover:bg-blue-700 text-white text-center py-3 rounded-xl font-semibold transition flex items-center justify-center gap-2">
                            <i class="fas fa-home"></i> Accéder au site
                        </a>
                        <a href="admin/dashboard.php" class="flex-1 bg-gray-800 hover:bg-gray-900 text-white text-center py-3 rounded-xl font-semibold transition flex items-center justify-center gap-2">
                            <i class="fas fa-tachometer-alt"></i> Panel Admin
                        </a>
                    </div>
                    <div class="mt-4 text-center">
                        <span class="text-xs text-gray-400 inline-flex items-center gap-1">
                            <i class="fas fa-shield-alt"></i> Supprimez ce fichier après installation
                        </span>
                    </div>';
                    
                } catch(Exception $e) {
                    echo '
                    <div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg mb-4 flex items-start gap-3">
                        <i class="fas fa-exclamation-triangle text-xl"></i>
                        <div>
                            <strong class="font-bold">❌ Erreur</strong><br>
                            <span class="text-sm">' . htmlspecialchars($e->getMessage()) . '</span>
                        </div>
                    </div>
                    
                    <div class="bg-yellow-50 border border-yellow-200 rounded-xl p-5">
                        <h3 class="font-bold text-yellow-800 mb-2 flex items-center gap-2">
                            <i class="fas fa-lightbulb"></i> Solutions
                        </h3>
                        <ul class="text-sm text-yellow-700 space-y-1 list-disc list-inside">
                            <li>Vérifiez que XAMPP/WAMP est démarré (Apache + MySQL)</li>
                            <li>Vérifiez que MySQL est sur le port 3306</li>
                            <li>Vérifiez vos identifiants dans config/database.php</li>
                            <li>Assurez-vous que le fichier <strong>database/autonova.sql</strong> existe</li>
                        </ul>
                    </div>';
                }
                ?>
            </div>
        </div>

        <!-- Footer -->
        <div class="text-center mt-6 text-gray-400 text-xs">
            <p>AutoNova.ma - Plateforme de confiance automobile</p>
        </div>

    </div>
</div>

<!-- Font Awesome -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/js/all.min.js"></script>
</body>
</html>
