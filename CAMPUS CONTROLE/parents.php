<?php
// ================================================================
// API : Parents — api/parents.php
// ================================================================
require_once __DIR__ . '/../config/db.php';
// On réutilise la fonction enrichStudent depuis students.php
require_once __DIR__ . '/students.php'; // Attention : ne pas re-exécuter le switch

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

switch ($action) {

    // ---- Connexion parent ----
    case 'login':
        if ($method !== 'POST') jsonResponse(false, 'Méthode non autorisée');
        $input = getJsonInput();
        $u     = trim($input['username'] ?? '');
        $pwd   = $input['password'] ?? '';

        if (!$u || !$pwd) jsonResponse(false, 'Identifiants manquants');

        $pdo  = getDB();
        $stmt = $pdo->prepare('SELECT * FROM parents WHERE username = ?');
        $stmt->execute([$u]);
        $parent = $stmt->fetch();

        if (!$parent) jsonResponse(false, 'Compte parent introuvable');
        $ok = ($parent['password'] === $pwd) || password_verify($pwd, $parent['password']);
        if (!$ok) jsonResponse(false, 'Mot de passe incorrect');

        // Charger l'enfant
        $stmtE = $pdo->prepare('SELECT * FROM etudiants WHERE id = ?');
        $stmtE->execute([$parent['child_id']]);
        $child = $stmtE->fetch();
        if ($child) {
            $parent['child'] = enrichStudent($pdo, $child);
        }

        unset($parent['password']);
        jsonResponse(true, 'Connexion réussie', $parent);
        break;

    // ---- Inscription parent (finalisation après code vérifié) ----
    case 'register':
        if ($method !== 'POST') jsonResponse(false, 'Méthode non autorisée');
        $input   = getJsonInput();
        $nom     = trim($input['nom'] ?? '');
        $childId = strtoupper(trim($input['childId'] ?? ''));
        $u       = trim($input['username'] ?? '');
        $pwd     = $input['password'] ?? '';

        if (!$nom || !$childId || !$u || !$pwd)
            jsonResponse(false, 'Champs obligatoires manquants');
        if (strlen($pwd) < 6)
            jsonResponse(false, 'Mot de passe trop court (min. 6 caractères)');

        $pdo = getDB();
        // Vérifier doublon username
        $chk = $pdo->prepare('SELECT id FROM parents WHERE username = ?');
        $chk->execute([$u]);
        if ($chk->fetch()) jsonResponse(false, 'Cet identifiant est déjà utilisé');

        $hash = password_hash($pwd, PASSWORD_DEFAULT);
        $pdo->prepare('INSERT INTO parents (username, password, nom, child_id) VALUES (?,?,?,?)')
            ->execute([$u, $hash, $nom, $childId]);

        // Invalider le code après utilisation
        $pdo->prepare('UPDATE etudiants SET parent_code = NULL, parent_code_expiry = NULL WHERE id = ?')
            ->execute([$childId]);

        jsonResponse(true, 'Compte parent créé avec succès. Vous pouvez maintenant vous connecter.');
        break;

    // ---- Récupérer les données de l'enfant (vue parent) ----
    case 'get_child':
        $parentId = trim($_GET['parent_id'] ?? '');
        $term     = trim($_GET['term'] ?? '');

        $pdo = getDB();
        // Récupérer le parent et son enfant
        $stmt = $pdo->prepare('SELECT * FROM parents WHERE username = ?');
        $stmt->execute([$parentId]);
        $parent = $stmt->fetch();

        if (!$parent) jsonResponse(false, 'Parent introuvable');

        $searchId = $term ?: $parent['child_id'];
        $stmtE = $pdo->prepare('SELECT * FROM etudiants WHERE id = ? OR nom LIKE ? OR prenom LIKE ? LIMIT 1');
        $like  = '%' . $searchId . '%';
        $stmtE->execute([$searchId, $like, $like]);
        $child = $stmtE->fetch();

        if (!$child) jsonResponse(false, 'Étudiant introuvable');
        jsonResponse(true, 'OK', enrichStudent($pdo, $child));
        break;

    default:
        jsonResponse(false, 'Action inconnue');
}
