<?php
// index.php
require_once 'includes/header.php';
require_once 'includes/functions.php';

$user_role = isset($_SESSION['user_role']) ? $_SESSION['user_role'] : null;
$user_id = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : null;

$stats = [];
$dernieres_annonces_user = [];
$messages_non_lus = 0;

if ($user_id) {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM annonces WHERE utilisateur_id = ?");
    $stmt->execute([$user_id]);
    $stats['nb_annonces'] = $stmt->fetchColumn();

    $stmt = $pdo->prepare("SELECT SUM(nb_vues) FROM annonces WHERE utilisateur_id = ?");
    $stmt->execute([$user_id]);
    $stats['total_vues'] = $stmt->fetchColumn() ?: 0;

    $stmt = $pdo->prepare("SELECT AVG(car_score) FROM annonces WHERE utilisateur_id = ? AND car_score > 0");
    $stmt->execute([$user_id]);
    $stats['car_score_moyen'] = round($stmt->fetchColumn() ?: 0);

    $stmt = $pdo->prepare("SELECT COUNT(*) FROM messages WHERE destinataire_id = ? AND lu = 0");
    $stmt->execute([$user_id]);
    $stats['messages_non_lus'] = $stmt->fetchColumn();

    $stmt = $pdo->prepare("SELECT * FROM annonces WHERE utilisateur_id = ? ORDER BY created_at DESC LIMIT 3");
    $stmt->execute([$user_id]);
    $dernieres_annonces_user = $stmt->fetchAll();
}

// Récupérer les 6 dernières annonces avec leur première photo
$stmt = $pdo->prepare("
    SELECT a.*, 
           (SELECT photo_path FROM photos_voiture WHERE annonce_id = a.id ORDER BY ordre ASC LIMIT 1) as photo
    FROM annonces a 
    WHERE a.statut = 'active' 
    ORDER BY a.created_at DESC 
    LIMIT 6
");
$stmt->execute();
$recent_annonces = $stmt->fetchAll();

$stmt = $pdo->query("SELECT COUNT(*) FROM annonces");
$total_annonces = $stmt->fetchColumn();
$stmt = $pdo->query("SELECT AVG(car_score) FROM annonces WHERE car_score > 0");
$avg_score = round($stmt->fetchColumn() ?: 0);

$annonces_suspectes = [];
if ($user_role == 'admin') {
    $stmt = $pdo->query("SELECT a.*, COUNT(s.id) as nb_signalements FROM annonces a JOIN signalements s ON a.id = s.annonce_id WHERE a.statut = 'signalee' GROUP BY a.id LIMIT 3");
    $annonces_suspectes = $stmt->fetchAll();
}

?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AutoNova.ma - Confiance Automobile</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <style>
        * { font-family: 'Inter', sans-serif; }
        
        /* Hero avec image de fond : beaucoup de voitures */
        .hero-section {
            position: relative;
            min-height: 90vh;
            overflow: hidden;
        }
        .hero-bg {
            position: absolute;
            inset: 0;
            background: url('https://images.pexels.com/photos/112460/pexels-photo-112460.jpeg?auto=compress&cs=tinysrgb&w=1920&h=1080&fit=crop') center/cover no-repeat;
            animation: scaleZoom 20s ease-in-out infinite;
        }
        @keyframes scaleZoom {
            0%, 100% { transform: scale(1); }
            50% { transform: scale(1.1); }
        }
        .hero-overlay {
            position: absolute;
            inset: 0;
            background: linear-gradient(135deg, rgba(0,0,0,0.85) 0%, rgba(0,0,0,0.4) 50%, rgba(0,0,0,0.7) 100%);
        }
        
        /* Feature Card */
        .feature-card {
            background: white;
            border-radius: 1.5rem;
            padding: 1.8rem 1.5rem;
            text-align: center;
            transition: all 0.4s cubic-bezier(0.4,0,0.2,1);
            box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05);
            border: 1px solid rgba(0,0,0,0.03);
        }
        .feature-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 25px 35px -12px rgba(0,0,0,0.2);
            border-color: rgba(59,130,246,0.2);
        }
        .feature-icon {
            width: 70px;
            height: 70px;
            background: linear-gradient(135deg, #2563eb 0%, #7c3aed 100%);
            border-radius: 1.2rem;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 1.2rem;
            transition: all 0.3s ease;
        }
        .feature-card:hover .feature-icon {
            transform: scale(1.1) rotate(5deg);
            box-shadow: 0 10px 25px -5px rgba(37,99,235,0.4);
        }
        
        /* AI Card */
        .ai-card {
            background: linear-gradient(135deg, #1e1b4b 0%, #312e81 100%);
            border-radius: 1.5rem;
            padding: 2rem;
            transition: all 0.4s ease;
            position: relative;
            overflow: hidden;
        }
        .ai-card::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -50%;
            width: 200%;
            height: 200%;
            background: radial-gradient(circle, rgba(255,255,255,0.1) 0%, transparent 70%);
            opacity: 0;
            transition: opacity 0.5s;
        }
        .ai-card:hover::before { opacity: 1; }
        .ai-card:hover { transform: translateY(-8px); }
        
        /* Dashboard */
        .dashboard-gradient {
            background: linear-gradient(135deg, #1e40af 0%, #4f46e5 50%, #7c3aed 100%);
            border-radius: 1.5rem;
            box-shadow: 0 20px 25px -5px rgba(79,70,229,0.3);
        }
        
        /* Car Card */
        .car-card {
            background: white;
            border-radius: 1.5rem;
            overflow: hidden;
            transition: all 0.4s cubic-bezier(0.4,0,0.2,1);
            box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05);
        }
        .car-card:hover {
            transform: translateY(-12px);
            box-shadow: 0 30px 40px -15px rgba(0,0,0,0.25);
        }
        .car-image {
            height: 220px;
            background: linear-gradient(135deg, #e0e7ff 0%, #c7d2fe 100%);
            position: relative;
            overflow: hidden;
        }
        .car-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.6s ease;
        }
        .car-card:hover .car-image img {
            transform: scale(1.08);
        }
        
        /* CTA Button */
        .btn-gradient {
            background: linear-gradient(135deg, #2563eb 0%, #7c3aed 100%);
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }
        .btn-gradient::after {
            content: '';
            position: absolute;
            top: 50%;
            left: 50%;
            width: 0;
            height: 0;
            background: rgba(255,255,255,0.3);
            border-radius: 50%;
            transform: translate(-50%,-50%);
            transition: width 0.6s, height 0.6s;
        }
        .btn-gradient:hover::after {
            width: 300px;
            height: 300px;
        }
        .btn-gradient:hover {
            transform: scale(1.05);
            box-shadow: 0 15px 30px -10px rgba(37,99,235,0.5);
        }
        
        /* CTA Final */
        .cta-gradient {
            background: linear-gradient(135deg, #7c3aed 0%, #db2777 50%, #7c3aed 100%);
            background-size: 200% 200%;
            animation: gradientShift 4s ease infinite;
            border-radius: 1.5rem;
        }
        @keyframes gradientShift {
            0%,100% { background-position: 0% 50%; }
            50% { background-position: 100% 50%; }
        }
        
        /* Animations */
        .scroll-reveal {
            opacity: 0;
            transform: translateY(40px);
            transition: all 0.8s cubic-bezier(0.4,0,0.2,1);
        }
        .scroll-reveal.revealed {
            opacity: 1;
            transform: translateY(0);
        }
        .fade-up {
            animation: fadeUp 0.8s ease-out;
        }
        @keyframes fadeUp {
            from { opacity: 0; transform: translateY(30px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .pulse-slow {
            animation: pulse 3s ease-in-out infinite;
        }
        @keyframes pulse {
            0%,100% { opacity: 1; transform: scale(1); }
            50% { opacity: 0.9; transform: scale(1.02); }
        }
        .badge-glow {
            background: rgba(255,255,255,0.1);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255,255,255,0.2);
            box-shadow: 0 0 15px rgba(59,130,246,0.3);
        }
        .stat-number {
            font-size: 2.5rem;
            font-weight: 800;
            background: linear-gradient(135deg, #fff, #93c5fd);
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
        }
    </style>
</head>
<body class="bg-gray-50">

<main>

    <!-- ========== HERO SECTION ========== -->
    <section class="hero-section">
        <div class="hero-bg"></div>
        <div class="hero-overlay"></div>
        <div class="relative z-20 max-w-7xl mx-auto px-4 flex items-center min-h-[90vh]">
            <div class="max-w-2xl fade-up">
                <div class="inline-flex items-center gap-2 bg-white/10 backdrop-blur-md rounded-full px-5 py-2 mb-6 badge-glow pulse-slow">
                    <span class="w-2 h-2 bg-green-400 rounded-full animate-pulse"></span>
                    <span class="text-white text-sm font-medium">✨ Plateforme certifiée ✨</span>
                </div>
                <h1 class="text-6xl md:text-7xl font-black text-white mb-6 leading-tight">
                    Achetez votre <span class="text-transparent bg-clip-text bg-gradient-to-r from-blue-400 via-purple-400 to-pink-400">voiture</span><br>en toute confiance
                </h1>
                <p class="text-xl text-gray-200 max-w-xl mb-8 leading-relaxed">
                    AutoNova analyse chaque annonce avec l'IA et vous donne un score de confiance,
                    une estimation du prix et un diagnostic complet.
                </p>
                <div class="flex flex-wrap gap-4">
                    <a href="pages/annonces.php" class="btn-gradient text-white px-8 py-3 rounded-xl font-bold shadow-xl inline-flex items-center gap-2">
                        <i class="fas fa-search"></i> Explorer les annonces
                        <i class="fas fa-arrow-right group-hover:translate-x-1 transition"></i>
                    </a>
                    <a href="pages/diagnostic_ai.php" class="bg-white/10 backdrop-blur-md border border-white/30 px-8 py-3 rounded-xl font-semibold text-white hover:bg-white/20 transition">
                        <i class="fas fa-microphone-alt"></i> Diagnostic AI gratuit
                    </a>
                </div>
                <div class="flex gap-8 mt-12">
                    <div class="text-center"><p class="stat-number"><?= $total_annonces ?>+</p><p class="text-gray-300 text-sm">Annonces</p></div>
                    <div class="text-center"><p class="stat-number"><?= $avg_score ?>/100</p><p class="text-gray-300 text-sm">Score moyen</p></div>
                    <div class="text-center"><p class="stat-number">98%</p><p class="text-gray-300 text-sm">Satisfaction</p></div>
                </div>
                <?php if ($user_id): ?>
                    <div class="mt-6">
                        <?php if ($user_role == 'admin'): ?>
                            <span class="bg-gradient-to-r from-red-500 to-pink-500 px-4 py-1.5 rounded-full text-sm text-white shadow-lg"><i class="fas fa-crown"></i> Administrateur</span>
                        <?php elseif ($user_role == 'vendeur'): ?>
                            <span class="bg-gradient-to-r from-green-500 to-emerald-500 px-4 py-1.5 rounded-full text-sm text-white shadow-lg"><i class="fas fa-store"></i> Vendeur Pro</span>
                        <?php else: ?>
                            <span class="bg-gradient-to-r from-blue-500 to-indigo-500 px-4 py-1.5 rounded-full text-sm text-white shadow-lg"><i class="fas fa-user-check"></i> Acheteur vérifié</span>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        <div class="absolute bottom-0 left-0 right-0">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1440 120" fill="white">
                <path d="M0,64L80,69.3C160,75,320,85,480,80C640,75,800,53,960,48C1120,43,1280,53,1360,58.7L1440,64L1440,120L1360,120C1280,120,1120,120,960,120C800,120,640,120,480,120C320,120,160,120,80,120L0,120Z"></path>
            </svg>
        </div>
    </section>

    <!-- ========== 7 FONCTIONNALITÉS ========== -->
    <section class="py-24 bg-white">
        <div class="max-w-7xl mx-auto px-4">
            <div class="text-center mb-16 scroll-reveal">
                <span class="text-blue-600 font-semibold text-sm uppercase tracking-wider bg-blue-50 px-4 py-1 rounded-full">Pourquoi nous choisir</span>
                <h2 class="text-4xl md:text-5xl font-bold text-gray-900 mt-4">⭐ 7 raisons de nous faire confiance</h2>
                <p class="text-gray-500 mt-3 max-w-2xl mx-auto">Des fonctionnalités uniques pour une expérience d'achat sereine</p>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
                <?php
                $features = [
                    ['icon'=>'fa-car', 'title'=>'Gestion des annonces', 'desc'=>'Publiez et gérez vos véhicules'],
                    ['icon'=>'fa-lock', 'title'=>'Authentification', 'desc'=>'Comptes sécurisés'],
                    ['icon'=>'fa-envelope', 'title'=>'Messagerie', 'desc'=>'Communication directe'],
                    ['icon'=>'fa-chart-line', 'title'=>'Comparaison', 'desc'=>'Jusqu\'à 3 véhicules'],
                    ['icon'=>'fa-chart-simple', 'title'=>'Prix Predictor', 'desc'=>'Estimation intelligente'],
                    ['icon'=>'fa-shield-alt', 'title'=>'Anti-arnaque', 'desc'=>'Détection des fraudes'],
                    ['icon'=>'fa-star', 'title'=>'Car Score', 'desc'=>'Score de confiance /100'],
                    ['icon'=>'fa-microphone-alt', 'title'=>'Diagnostic AI', 'desc'=>'Analyse de fiabilité']
                ];
                foreach ($features as $f) : ?>
                <div class="feature-card scroll-reveal">
                    <div class="feature-icon"><i class="fas <?= $f['icon'] ?> text-white text-2xl"></i></div>
                    <h3 class="text-lg font-bold text-gray-800 mb-1"><?= $f['title'] ?></h3>
                    <p class="text-sm text-gray-500"><?= $f['desc'] ?></p>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- ========== FEATURES AI ========== -->
    <section class="py-20 bg-gradient-to-br from-gray-50 via-white to-gray-50">
        <div class="max-w-7xl mx-auto px-4">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
                <div class="ai-card text-white scroll-reveal">
                    <div class="w-16 h-16 bg-white/20 rounded-2xl flex items-center justify-center mb-5"><i class="fas fa-microphone-alt text-3xl"></i></div>
                    <h3 class="text-2xl font-bold mb-2">Diagnostic AI</h3>
                    <p class="text-purple-200 mb-4">Analyse la fiabilité, les problèmes fréquents et les coûts cachés.</p>
                    <a href="pages/diagnostic_ai.php" class="inline-flex items-center gap-2 text-purple-300 hover:text-white transition">Essayer gratuit <i class="fas fa-arrow-right"></i></a>
                </div>
                <div class="ai-card text-white scroll-reveal" style="background: linear-gradient(135deg, #1e3a5f 0%, #1e40af 100%);">
                    <div class="w-16 h-16 bg-white/20 rounded-2xl flex items-center justify-center mb-5"><i class="fas fa-chart-line text-3xl"></i></div>
                    <h3 class="text-2xl font-bold mb-2">Prix Predictor</h3>
                    <p class="text-blue-200 mb-4">Estimation du prix actuel et valeur dans 1, 3 et 5 ans.</p>
                    <a href="pages/annonces.php" class="inline-flex items-center gap-2 text-blue-300 hover:text-white transition">Voir les annonces <i class="fas fa-arrow-right"></i></a>
                </div>
                <div class="ai-card text-white scroll-reveal" style="background: linear-gradient(135deg, #5b21b6 0%, #7c3aed 100%);">
                    <div class="w-16 h-16 bg-white/20 rounded-2xl flex items-center justify-center mb-5"><i class="fas fa-bolt text-3xl"></i></div>
                    <h3 class="text-2xl font-bold mb-2">Quick Sell Index</h3>
                    <p class="text-purple-200 mb-4">Découvrez la probabilité de vente rapide de votre véhicule.</p>
                    <a href="pages/annonces.php" class="inline-flex items-center gap-2 text-purple-300 hover:text-white transition">Calculer <i class="fas fa-arrow-right"></i></a>
                </div>
            </div>
        </div>
    </section>

  

   

    <!-- ========== CTA FINAL ========== -->
    <section class="py-16 max-w-7xl mx-auto px-4">
        <div class="cta-gradient p-12 text-white text-center scroll-reveal">
            <div class="flex flex-col md:flex-row items-center justify-between gap-6">
                <div><h3 class="text-2xl font-bold">🔍 Vous hésitez avant d'acheter ?</h3><p class="text-purple-200 mt-1">Utilisez notre Diagnostic AI gratuit en 2 minutes</p></div>
                <a href="pages/diagnostic_ai.php" class="bg-white text-purple-600 px-8 py-3 rounded-xl font-bold hover:bg-gray-100 transition shadow-xl inline-flex items-center gap-2">
                    <i class="fas fa-microphone-alt"></i> Diagnostiquer maintenant
                    <i class="fas fa-arrow-right"></i>
                </a>
            </div>
        </div>
    </section>

</main>

<script>
    const observerOptions = { threshold: 0.1, rootMargin: '0px 0px -50px 0px' };
    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => { if (entry.isIntersecting) entry.target.classList.add('revealed'); });
    }, observerOptions);
    document.querySelectorAll('.scroll-reveal').forEach(el => observer.observe(el));
</script>

<?php require_once 'includes/footer.php'; ?>
</body>
</html>
