<?php
ob_start();
session_start();

define('ROOT_PATH', dirname(__DIR__));

require_once ROOT_PATH . '/config/database.php';
require_once ROOT_PATH . '/includes/functions.php';

$user_id = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : null;
$user_role = isset($_SESSION['user_role']) ? $_SESSION['user_role'] : null;
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AutoNova.ma - Confiance Automobile</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        * { font-family: 'Inter', sans-serif; }
        .nav-link { transition: all 0.3s ease; }
        .nav-link:hover { color: #2563eb; }
        .btn-vendre { background: linear-gradient(135deg, #2563eb 0%, #7c3aed 100%); transition: all 0.3s ease; }
        .btn-vendre:hover { transform: scale(1.05); box-shadow: 0 10px 25px -5px rgba(37,99,235,0.4); }
    </style>
</head>
<body class="bg-gray-50">

<nav class="bg-white shadow-lg sticky top-0 z-50">
    <div class="max-w-7xl mx-auto px-4">
        <div class="flex justify-between items-center py-3">
            <!-- Logo -->
            <a href="/index.php" class="flex items-baseline gap-1">
                <span class="text-3xl font-black text-blue-600">A</span>
                <span class="text-2xl font-semibold text-gray-800">uto</span>
                <span class="text-2xl font-bold text-red-500">N</span>
                <span class="text-2xl font-semibold text-gray-800">ova</span>
                <span class="text-sm font-light text-gray-400 ml-1">.ma</span>
            </a>

            <!-- Menu principal (sans Comparer) -->
            <div class="hidden md:flex items-center gap-6">
                <a href="/index.php" class="nav-link text-gray-600 hover:text-blue-600 font-medium">Accueil</a>
                <a href="/pages/annonces.php" class="nav-link text-gray-600 hover:text-blue-600 font-medium">
                    <i class="fas fa-search text-blue-500"></i> Acheter une voiture
                </a>
                <a href="/pages/ajouter_avance.php" class="nav-link text-gray-600 hover:text-blue-600 font-medium">
                    <i class="fas fa-plus-circle text-green-500"></i> Vendre une voiture
                </a>
                <a href="/pages/diagnostic_ai.php" class="nav-link text-gray-600 hover:text-blue-600 font-medium">
                    <i class="fas fa-microphone-alt text-purple-500"></i> Diagnostic AI
                </a>

                <?php if($user_id): ?>
                    <a href="/pages/dashboard.php" class="nav-link text-gray-600 hover:text-blue-600 font-medium">Dashboard</a>
                    <?php if($user_role == 'vendeur' || $user_role == 'admin'): ?>
                        <a href="/pages/ajouter_avance.php" class="btn-vendre text-white px-4 py-2 rounded-lg font-semibold shadow-md">+ Publier</a>
                    <?php endif; ?>
                    <div class="relative group">
                        <button class="flex items-center gap-2 text-gray-600 hover:text-blue-600">
                            <i class="fas fa-user-circle text-xl"></i>
                            <span><?= htmlspecialchars($_SESSION['user_nom'] ?? 'User') ?></span>
                            <i class="fas fa-chevron-down text-xs"></i>
                        </button>
                        <div class="absolute right-0 mt-2 w-48 bg-white rounded-lg shadow-xl hidden group-hover:block z-50 border">
                            <a href="/auth/profil.php" class="block px-4 py-2 hover:bg-gray-50">Profil</a>
                            <a href="/pages/mes_annonces.php" class="block px-4 py-2 hover:bg-gray-50">Mes annonces</a>
                            <a href="/pages/favoris.php" class="block px-4 py-2 hover:bg-gray-50">Favoris</a>
                            <a href="/pages/messagerie.php" class="block px-4 py-2 hover:bg-gray-50">Messages</a>
                            <hr>
                            <a href="/auth/logout.php" class="block px-4 py-2 text-red-600 hover:bg-gray-50">Déconnexion</a>
                        </div>
                    </div>
                <?php else: ?>
                    <a href="/auth/login.php" class="nav-link text-gray-600 hover:text-blue-600 font-medium">Connexion</a>
                    <a href="/auth/register.php" class="border-2 border-blue-600 text-blue-600 px-4 py-2 rounded-lg font-semibold hover:bg-blue-600 hover:text-white transition">Inscription</a>
                <?php endif; ?>
            </div>

            <!-- Mobile menu button -->
            <div class="md:hidden">
                <button id="mobileMenuBtn" class="text-gray-600 text-2xl">
                    <i class="fas fa-bars"></i>
                </button>
            </div>
        </div>

        <!-- Mobile dropdown (sans Comparer) -->
        <div id="mobileMenu" class="hidden md:hidden pb-4 border-t">
            <div class="flex flex-col gap-3 pt-3">
                <a href="/index.php" class="text-gray-600 hover:text-blue-600">Accueil</a>
                <a href="/pages/annonces.php" class="text-gray-600 hover:text-blue-600">Acheter une voiture</a>
                <a href="/pages/ajouter_avance.php" class="text-gray-600 hover:text-blue-600">Vendre une voiture</a>
                <a href="/pages/diagnostic_ai.php" class="text-gray-600 hover:text-blue-600">Diagnostic AI</a>
                <?php if($user_id): ?>
                    <a href="/pages/dashboard.php" class="text-gray-600 hover:text-blue-600">Dashboard</a>
                    <?php if($user_role == 'vendeur' || $user_role == 'admin'): ?>
                        <a href="/pages/ajouter_avance.php" class="bg-blue-600 text-white text-center px-4 py-2 rounded-lg">+ Publier</a>
                    <?php endif; ?>
                    <a href="/auth/profil.php" class="text-gray-600 hover:text-blue-600">Profil</a>
                    <a href="/pages/mes_annonces.php" class="text-gray-600 hover:text-blue-600">Mes annonces</a>
                    <a href="/pages/favoris.php" class="text-gray-600 hover:text-blue-600">Favoris</a>
                    <a href="/pages/messagerie.php" class="text-gray-600 hover:text-blue-600">Messages</a>
                    <a href="/auth/logout.php" class="text-red-600">Déconnexion</a>
                <?php else: ?>
                    <a href="/auth/login.php" class="text-gray-600 hover:text-blue-600">Connexion</a>
                    <a href="/auth/register.php" class="border border-blue-600 text-blue-600 text-center px-4 py-2 rounded-lg">Inscription</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</nav>

<script>
    document.getElementById('mobileMenuBtn')?.addEventListener('click', function() {
        const menu = document.getElementById('mobileMenu');
        menu.classList.toggle('hidden');
    });
</script>

<main class="max-w-7xl mx-auto px-4 py-8">
