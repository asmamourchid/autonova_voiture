<?php
require_once '../includes/header.php';

if(!isset($_SESSION['user_id'])) {
    header('Location: /auth/login.php');
    exit();
}

$user_id = $_SESSION['user_id'];

// Envoyer un message
if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['envoyer'])) {
    $destinataire_id = (int)$_POST['destinataire_id'];
    $annonce_id = isset($_POST['annonce_id']) && !empty($_POST['annonce_id']) ? (int)$_POST['annonce_id'] : null;
    $contenu = trim($_POST['contenu']);
    
    if(!empty($contenu) && $destinataire_id > 0) {
        // Sécurité : ne pas s'envoyer de message à soi-même
        if ($destinataire_id === (int)$user_id) {
            header("Location: messagerie.php?error=self_message");
            exit();
        }

        // Vérifier que l'annonce existe si un ID est fourni
        if($annonce_id) {
            $check = $pdo->prepare("SELECT id FROM annonces WHERE id = ?");
            $check->execute([$annonce_id]);
            if(!$check->fetch()) {
                $annonce_id = null; // Annonce invalide => on met NULL
            }
        }
        
        $stmt = $pdo->prepare("
            INSERT INTO messages (expediteur_id, destinataire_id, annonce_id, contenu) 
            VALUES (?, ?, ?, ?)
        ");
        $stmt->execute([$user_id, $destinataire_id, $annonce_id, $contenu]);
        
        header("Location: messagerie.php?success=1");
        exit();
    }
}

// Marquer un message comme lu
if(isset($_GET['lu'])) {
    $id = (int)$_GET['lu'];
    $stmt = $pdo->prepare("UPDATE messages SET lu = 1 WHERE id = ? AND destinataire_id = ?");
    $stmt->execute([$id, $user_id]);
    header("Location: messagerie.php");
    exit();
}

// Supprimer un message
if(isset($_GET['supprimer'])) {
    $id = (int)$_GET['supprimer'];
    $stmt = $pdo->prepare("DELETE FROM messages WHERE id = ? AND (expediteur_id = ? OR destinataire_id = ?)");
    $stmt->execute([$id, $user_id, $user_id]);
    header("Location: messagerie.php");
    exit();
}

// Récupérer tous les messages de l'utilisateur
$stmt = $pdo->prepare("
    SELECT m.*, 
           e.nom as expediteur_nom, e.email as expediteur_email,
           d.nom as destinataire_nom,
           a.marque, a.modele, a.prix
    FROM messages m
    JOIN utilisateurs e ON m.expediteur_id = e.id
    JOIN utilisateurs d ON m.destinataire_id = d.id
    LEFT JOIN annonces a ON m.annonce_id = a.id
    WHERE m.expediteur_id = ? OR m.destinataire_id = ?
    ORDER BY m.created_at DESC
");
$stmt->execute([$user_id, $user_id]);
$messages = $stmt->fetchAll();

// Compter les messages non lus
$stmt = $pdo->prepare("SELECT COUNT(*) FROM messages WHERE destinataire_id = ? AND lu = 0");
$stmt->execute([$user_id]);
$nb_non_lus = $stmt->fetchColumn();

// Récupérer une conversation spécifique
$conversation = [];
if(isset($_GET['conversation'])) {
    $autre_id = (int)$_GET['conversation'];
    
    $stmt = $pdo->prepare("
        SELECT m.*, 
               e.nom as expediteur_nom, 
               d.nom as destinataire_nom,
               a.marque, a.modele, a.prix
        FROM messages m
        JOIN utilisateurs e ON m.expediteur_id = e.id
        JOIN utilisateurs d ON m.destinataire_id = d.id
        LEFT JOIN annonces a ON m.annonce_id = a.id
        WHERE (m.expediteur_id = ? AND m.destinataire_id = ?)
           OR (m.expediteur_id = ? AND m.destinataire_id = ?)
        ORDER BY m.created_at ASC
    ");
    $stmt->execute([$user_id, $autre_id, $autre_id, $user_id]);
    $conversation = $stmt->fetchAll();
    
    // Marquer les messages reçus comme lus
    $stmt = $pdo->prepare("
        UPDATE messages SET lu = 1 
        WHERE destinataire_id = ? AND expediteur_id = ? AND lu = 0
    ");
    $stmt->execute([$user_id, $autre_id]);
}
?>

<div class="max-w-6xl mx-auto fade-in">
    <div class="flex justify-between items-center mb-6">
        <h1 class="text-3xl font-bold">
            <i class="fas fa-envelope text-blue-600"></i> Messagerie
        </h1>
        <?php if($nb_non_lus > 0): ?>
            <span class="bg-red-500 text-white px-3 py-1 rounded-full text-sm">
                <?= $nb_non_lus ?> non lu(s)
            </span>
        <?php endif; ?>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Liste des conversations -->
        <div class="bg-white rounded-xl shadow-lg overflow-hidden">
            <div class="bg-gray-50 px-4 py-3 border-b">
                <h2 class="font-semibold">💬 Conversations</h2>
            </div>
            <div class="divide-y max-h-96 overflow-y-auto">
                <?php
                $conversations_list = [];
                foreach($messages as $msg) {
                    $autre = ($msg['expediteur_id'] == $user_id) ? $msg['destinataire_id'] : $msg['expediteur_id'];
                    $autre_nom = ($msg['expediteur_id'] == $user_id) ? $msg['destinataire_nom'] : $msg['expediteur_nom'];
                    
                    if(!isset($conversations_list[$autre])) {
                        $conversations_list[$autre] = [
                            'id' => $autre,
                            'nom' => $autre_nom,
                            'dernier_message' => $msg['contenu'],
                            'date' => $msg['created_at'],
                            'non_lu' => ($msg['destinataire_id'] == $user_id && !$msg['lu']) ? 1 : 0
                        ];
                    }
                }
                ?>
                
                <?php if(count($conversations_list) > 0): ?>
                    <?php foreach($conversations_list as $conv): ?>
                        <a href="?conversation=<?= $conv['id'] ?>" 
                           class="block p-4 hover:bg-gray-50 <?= (isset($_GET['conversation']) && $_GET['conversation'] == $conv['id']) ? 'bg-blue-50' : '' ?>">
                            <div class="flex items-center justify-between">
                                <div class="flex items-center gap-3">
                                    <div class="w-10 h-10 bg-blue-100 rounded-full flex items-center justify-center">
                                        <i class="fas fa-user text-blue-600"></i>
                                    </div>
                                    <div>
                                        <p class="font-semibold"><?= htmlspecialchars($conv['nom']) ?></p>
                                        <p class="text-sm text-gray-500 truncate max-w-[150px]">
                                            <?= substr(htmlspecialchars($conv['dernier_message']), 0, 40) ?>
                                        </p>
                                    </div>
                                </div>
                                <div class="text-right">
                                    <p class="text-xs text-gray-400"><?= date('d/m H:i', strtotime($conv['date'])) ?></p>
                                    <?php if($conv['non_lu']): ?>
                                        <span class="bg-red-500 text-white text-xs px-2 py-1 rounded-full">Nouveau</span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </a>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="p-8 text-center text-gray-500">
                        <i class="fas fa-inbox text-4xl mb-2"></i>
                        <p>Aucun message</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Zone de conversation -->
        <div class="lg:col-span-2">
            <?php if(isset($_GET['conversation']) && !empty($conversation)): ?>
                <div class="bg-white rounded-xl shadow-lg overflow-hidden">
                    <div class="bg-gray-50 px-4 py-3 border-b flex justify-between items-center">
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 bg-blue-100 rounded-full flex items-center justify-center">
                                <i class="fas fa-user text-blue-600"></i>
                            </div>
                            <div>
                                <h2 class="font-semibold">
                                    <?php 
                                    $autre_nom = ($conversation[0]['expediteur_id'] == $user_id) 
                                        ? $conversation[0]['destinataire_nom'] 
                                        : $conversation[0]['expediteur_nom'];
                                    echo htmlspecialchars($autre_nom);
                                    ?>
                                </h2>
                                <?php if(!empty($conversation[0]['marque'])): ?>
                                    <p class="text-xs text-gray-500">
                                        À propos: <?= $conversation[0]['marque'] ?> <?= $conversation[0]['modele'] ?> (<?= number_format($conversation[0]['prix']) ?> DH)
                                    </p>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <div class="h-96 overflow-y-auto p-4 space-y-4">
                        <?php foreach($conversation as $msg): ?>
                            <div class="flex <?= $msg['expediteur_id'] == $user_id ? 'justify-end' : 'justify-start' ?>">
                                <div class="max-w-[70%] <?= $msg['expediteur_id'] == $user_id ? 'bg-blue-600 text-white' : 'bg-gray-100 text-gray-800' ?> rounded-lg p-3">
                                    <p><?= nl2br(htmlspecialchars($msg['contenu'])) ?></p>
                                    <p class="text-xs <?= $msg['expediteur_id'] == $user_id ? 'text-blue-200' : 'text-gray-400' ?> mt-1 text-right">
                                        <?= date('H:i', strtotime($msg['created_at'])) ?>
                                        <?php if($msg['expediteur_id'] == $user_id && $msg['lu']): ?>
                                            <i class="fas fa-check-double ml-1"></i>
                                        <?php endif; ?>
                                    </p>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <div class="border-t p-4">
                        <form method="POST" action="" class="flex gap-2">
                            <input type="hidden" name="destinataire_id" value="<?= $_GET['conversation'] ?>">
                            <textarea name="contenu" rows="2" required 
                                      placeholder="Écrivez votre message..."
                                      class="flex-1 border rounded-lg px-4 py-2 focus:outline-none focus:border-blue-500"></textarea>
                            <button type="submit" name="envoyer" 
                                    class="bg-blue-600 text-white px-6 py-2 rounded-lg hover:bg-blue-700">
                                <i class="fas fa-paper-plane"></i> Envoyer
                            </button>
                        </form>
                    </div>
                </div>

            <?php elseif(isset($_GET['to']) && isset($_GET['annonce'])): ?>
                <!-- Formulaire pour nouveau message -->
                <?php
                $destinataire_id = (int)$_GET['to'];
                $annonce_id = (int)$_GET['annonce'];
                
                $stmt = $pdo->prepare("SELECT nom, email FROM utilisateurs WHERE id = ?");
                $stmt->execute([$destinataire_id]);
                $destinataire = $stmt->fetch();
                
                $stmt = $pdo->prepare("SELECT marque, modele, prix FROM annonces WHERE id = ?");
                $stmt->execute([$annonce_id]);
                $annonce = $stmt->fetch();
                ?>
                
                <div class="bg-white rounded-xl shadow-lg p-6">
                    <h2 class="text-xl font-bold mb-4">📝 Nouveau message</h2>
                    <div class="bg-gray-50 rounded-lg p-4 mb-4">
                        <p><strong>À:</strong> <?= htmlspecialchars($destinataire['nom']) ?></p>
                        <p><strong>À propos:</strong> <?= $annonce['marque'] ?> <?= $annonce['modele'] ?> (<?= number_format($annonce['prix']) ?> DH)</p>
                    </div>
                    
                    <form method="POST" action="messagerie.php">
                        <input type="hidden" name="destinataire_id" value="<?= $destinataire_id ?>">
                        <input type="hidden" name="annonce_id" value="<?= $annonce_id ?>">
                        <div class="mb-4">
                            <label class="block text-gray-700 mb-2">Message</label>
                            <textarea name="contenu" rows="5" required 
                                      placeholder="Bonjour, je suis intéressé par votre véhicule..."
                                      class="w-full border rounded-lg px-4 py-2 focus:outline-none focus:border-blue-500"></textarea>
                        </div>
                        <button type="submit" name="envoyer" 
                                class="bg-blue-600 text-white px-6 py-2 rounded-lg hover:bg-blue-700">
                            <i class="fas fa-paper-plane"></i> Envoyer
                        </button>
                        <a href="messagerie.php" class="ml-2 text-gray-500 hover:underline">Annuler</a>
                    </form>
                </div>
                
            <?php else: ?>
                <div class="bg-white rounded-xl shadow-lg p-12 text-center">
                    <i class="fas fa-envelope-open-text text-6xl text-gray-300 mb-4"></i>
                    <p class="text-gray-500">Sélectionnez une conversation pour voir les messages</p>
                    <p class="text-sm text-gray-400 mt-2">Ou répondez à un message depuis une annonce</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
