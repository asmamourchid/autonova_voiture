<?php
require_once 'verifier_admin.php';

// Statistiques globales
// 1. Évolution mensuelle des inscriptions
$stmt = $pdo->query("
    SELECT DATE_FORMAT(date_inscription, '%Y-%m') as mois, COUNT(*) as total
    FROM utilisateurs
    WHERE date_inscription >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
    GROUP BY DATE_FORMAT(date_inscription, '%Y-%m')
    ORDER BY mois ASC
");
$inscriptions = $stmt->fetchAll();

// 2. Évolution mensuelle des annonces
$stmt = $pdo->query("
    SELECT DATE_FORMAT(created_at, '%Y-%m') as mois, COUNT(*) as total
    FROM annonces
    WHERE created_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
    GROUP BY DATE_FORMAT(created_at, '%Y-%m')
    ORDER BY mois ASC
");
$annonces_mois = $stmt->fetchAll();

// 3. Top marques les plus vendues
$stmt = $pdo->query("
    SELECT marque, COUNT(*) as total
    FROM annonces
    GROUP BY marque
    ORDER BY total DESC
    LIMIT 10
");
$top_marques = $stmt->fetchAll();

// 4. Répartition par carburant
$stmt = $pdo->query("
    SELECT carburant, COUNT(*) as total
    FROM annonces
    WHERE carburant IS NOT NULL
    GROUP BY carburant
");
$carburants = $stmt->fetchAll();

// 5. Prix moyen par marque
$stmt = $pdo->query("
    SELECT marque, AVG(prix) as prix_moyen
    FROM annonces
    GROUP BY marque
    ORDER BY prix_moyen DESC
    LIMIT 10
");
$prix_moyens = $stmt->fetchAll();

// 6. Car Score moyen par marque
$stmt = $pdo->query("
    SELECT marque, AVG(car_score) as score_moyen, COUNT(*) as nb_annonces
    FROM annonces
    WHERE car_score > 0
    GROUP BY marque
    HAVING nb_annonces >= 3
    ORDER BY score_moyen DESC
    LIMIT 10
");
$scores_marques = $stmt->fetchAll();

// 7. Activité quotidienne (7 derniers jours)
$activite = [];
for($i = 6; $i >= 0; $i--) {
    $date = date('Y-m-d', strtotime("-$i days"));
    $stmt = $pdo->prepare("
        SELECT 
            (SELECT COUNT(*) FROM utilisateurs WHERE DATE(date_inscription) = ?) as new_users,
            (SELECT COUNT(*) FROM annonces WHERE DATE(created_at) = ?) as new_annonces
    ");
    $stmt->execute([$date, $date]);
    $activite[$date] = $stmt->fetch();
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Statistiques - Admin AutoNova</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body class="bg-gray-100">

<div class="flex min-h-screen">
    <!-- Sidebar -->
    <div class="w-64 bg-gray-800 text-white fixed h-full">
        <div class="p-4 border-b border-gray-700">
            <div class="flex items-center gap-2">
                <i class="fas fa-car text-blue-400 text-2xl"></i>
                <span class="text-xl font-bold">AutoNova<span class="text-red-400">Admin</span></span>
            </div>
        </div>
        <nav class="p-4">
            <a href="dashboard.php" class="flex items-center gap-3 p-3 hover:bg-gray-700 rounded-lg mb-2">
                <i class="fas fa-tachometer-alt w-5"></i> Dashboard
            </a>
            <a href="gestion_annonces.php" class="flex items-center gap-3 p-3 hover:bg-gray-700 rounded-lg mb-2">
                <i class="fas fa-car w-5"></i> Annonces
            </a>
            <a href="gestion_utilisateurs.php" class="flex items-center gap-3 p-3 hover:bg-gray-700 rounded-lg mb-2">
                <i class="fas fa-users w-5"></i> Utilisateurs
            </a>
            <a href="gestion_signalements.php" class="flex items-center gap-3 p-3 hover:bg-gray-700 rounded-lg mb-2">
                <i class="fas fa-flag w-5"></i> Signalements
            </a>
            <a href="statistiques.php" class="flex items-center gap-3 p-3 bg-gray-700 rounded-lg mb-2">
                <i class="fas fa-chart-line w-5"></i> Statistiques
            </a>
            <hr class="my-4 border-gray-700">
            <a href="/auth/logout.php" class="flex items-center gap-3 p-3 hover:bg-red-600 rounded-lg">
                <i class="fas fa-sign-out-alt w-5"></i> Déconnexion
            </a>
        </nav>
    </div>

    <!-- Main content -->
    <div class="ml-64 flex-1 p-6">
        <h1 class="text-3xl font-bold mb-6">
            <i class="fas fa-chart-line text-blue-600"></i> Statistiques avancées
        </h1>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <!-- Graphique inscriptions vs annonces -->
            <div class="bg-white rounded-xl shadow-lg p-6">
                <h2 class="text-lg font-bold mb-4">📈 Évolution (6 mois)</h2>
                <canvas id="evolutionChart" height="250"></canvas>
            </div>

            <!-- Top marques -->
            <div class="bg-white rounded-xl shadow-lg p-6">
                <h2 class="text-lg font-bold mb-4">🏆 Top 10 marques</h2>
                <canvas id="marquesChart" height="250"></canvas>
            </div>

            <!-- Répartition carburant -->
            <div class="bg-white rounded-xl shadow-lg p-6">
                <h2 class="text-lg font-bold mb-4">⛽ Répartition par carburant</h2>
                <canvas id="carburantChart" height="250"></canvas>
            </div>

            <!-- Car Score moyen par marque -->
            <div class="bg-white rounded-xl shadow-lg p-6">
                <h2 class="text-lg font-bold mb-4">⭐ Car Score moyen par marque</h2>
                <div class="space-y-3">
                    <?php foreach($scores_marques as $s): ?>
                        <div>
                            <div class="flex justify-between text-sm mb-1">
                                <span><?= $s['marque'] ?></span>
                                <span class="font-bold"><?= round($s['score_moyen']) ?>/100</span>
                            </div>
                            <div class="bg-gray-200 rounded-full h-2">
                                <div class="bg-blue-600 rounded-full h-2" style="width: <?= $s['score_moyen'] ?>%"></div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Prix moyen par marque -->
            <div class="bg-white rounded-xl shadow-lg p-6">
                <h2 class="text-lg font-bold mb-4">💰 Prix moyen par marque</h2>
                <div class="space-y-3">
                    <?php foreach($prix_moyens as $p): ?>
                        <div>
                            <div class="flex justify-between text-sm mb-1">
                                <span><?= $p['marque'] ?></span>
                                <span class="font-bold text-blue-600"><?= number_format($p['prix_moyen']) ?> DH</span>
                            </div>
                            <div class="bg-gray-200 rounded-full h-2">
                                <div class="bg-green-600 rounded-full h-2" style="width: <?= min(100, $p['prix_moyen'] / 5000) ?>%"></div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Activité récente -->
            <div class="bg-white rounded-xl shadow-lg p-6">
                <h2 class="text-lg font-bold mb-4">📊 Activité des 7 derniers jours</h2>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-3 py-2 text-left">Date</th>
                                <th class="px-3 py-2 text-center">Nouveaux users</th>
                                <th class="px-3 py-2 text-center">Nouvelles annonces</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y">
                            <?php foreach($activite as $date => $data): ?>
                                <tr>
                                    <td class="px-3 py-2"><?= date('d/m/Y', strtotime($date)) ?></td>
                                    <td class="px-3 py-2 text-center">+<?= $data['new_users'] ?></td>
                                    <td class="px-3 py-2 text-center">+<?= $data['new_annonces'] ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Graphique évolution
const ctx1 = document.getElementById('evolutionChart').getContext('2d');
new Chart(ctx1, {
    type: 'line',
    data: {
        labels: [<?php foreach($inscriptions as $i) { echo "'" . $i['mois'] . "',"; } ?>],
        datasets: [
            {
                label: 'Inscriptions',
                data: [<?php foreach($inscriptions as $i) { echo $i['total'] . ","; } ?>],
                borderColor: 'rgb(34, 197, 94)',
                backgroundColor: 'rgba(34, 197, 94, 0.1)',
                tension: 0.4
            },
            {
                label: 'Annonces',
                data: [<?php foreach($annonces_mois as $a) { echo $a['total'] . ","; } ?>],
                borderColor: 'rgb(59, 130, 246)',
                backgroundColor: 'rgba(59, 130, 246, 0.1)',
                tension: 0.4
            }
        ]
    },
    options: { responsive: true, maintainAspectRatio: true }
});

// Graphique top marques
const ctx2 = document.getElementById('marquesChart').getContext('2d');
new Chart(ctx2, {
    type: 'bar',
    data: {
        labels: [<?php foreach($top_marques as $m) { echo "'" . $m['marque'] . "',"; } ?>],
        datasets: [{
            label: 'Nombre d\'annonces',
            data: [<?php foreach($top_marques as $m) { echo $m['total'] . ","; } ?>],
            backgroundColor: 'rgba(59, 130, 246, 0.7)',
            borderRadius: 8
        }]
    },
    options: { responsive: true, maintainAspectRatio: true }
});

// Graphique carburant
const ctx3 = document.getElementById('carburantChart').getContext('2d');
new Chart(ctx3, {
    type: 'pie',
    data: {
        labels: [<?php foreach($carburants as $c) { echo "'" . $c['carburant'] . "',"; } ?>],
        datasets: [{
            data: [<?php foreach($carburants as $c) { echo $c['total'] . ","; } ?>],
            backgroundColor: ['#3b82f6', '#22c55e', '#eab308', '#ef4444', '#8b5cf6']
        }]
    },
    options: { responsive: true, maintainAspectRatio: true }
});
</script>

</body>
</html>
