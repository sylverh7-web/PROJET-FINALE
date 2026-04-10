<?php
// ================================================================
// API : Étudiants — api/students.php
// ================================================================
require_once __DIR__ . '/../config/db.php';

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

switch ($action) {

    // ---- Connexion étudiant ----
    case 'login':
        if ($method !== 'POST') jsonResponse(false, 'Méthode non autorisée');
        $input = getJsonInput();
        $id  = trim($input['id'] ?? '');
        $pwd = $input['password'] ?? '';

        if (!$id || !$pwd) jsonResponse(false, 'Identifiants manquants');

        $pdo  = getDB();
        $stmt = $pdo->prepare('SELECT * FROM etudiants WHERE id = ?');
        $stmt->execute([$id]);
        $student = $stmt->fetch();

        if (!$student) jsonResponse(false, 'Étudiant introuvable');

        // Vérifier le mot de passe (supporte texte clair ET bcrypt pour la migration)
        $ok = ($student['password'] === $pwd) || password_verify($pwd, $student['password']);
        if (!$ok) jsonResponse(false, 'Mot de passe incorrect');

        // Charger notes et observations
        $student = enrichStudent($pdo, $student);
        jsonResponse(true, 'Connexion réussie', $student);
        break;

    // ---- Inscription étudiant (création de compte) ----
    case 'register':
        if ($method !== 'POST') jsonResponse(false, 'Méthode non autorisée');
        $input  = getJsonInput();
        $id     = strtoupper(trim($input['id'] ?? ''));
        $prenom = trim($input['prenom'] ?? '');
        $nom    = trim($input['nom'] ?? '');
        $email  = trim($input['email'] ?? '');
        $pwd    = $input['password'] ?? '';

        if (!$id || !$prenom || !$nom || !$email || !$pwd)
            jsonResponse(false, 'Tous les champs sont obligatoires');
        if (strlen($pwd) < 6)
            jsonResponse(false, 'Le mot de passe doit contenir au moins 6 caractères');

        $pdo  = getDB();
        $stmt = $pdo->prepare('SELECT id FROM etudiants WHERE id = ?');
        $stmt->execute([$id]);
        if (!$stmt->fetch()) jsonResponse(false, 'Numéro étudiant introuvable. Contactez la scolarité.');

        $hash = password_hash($pwd, PASSWORD_DEFAULT);
        $pdo->prepare('UPDATE etudiants SET email = ?, password = ? WHERE id = ?')
            ->execute([$email, $hash, $id]);

        jsonResponse(true, 'Compte créé avec succès. Vous pouvez maintenant vous connecter.');
        break;

    // ---- Récupérer un étudiant (public) ----
    case 'get':
        $term = trim($_GET['term'] ?? '');
        if (!$term) jsonResponse(false, 'Terme de recherche manquant');

        $pdo  = getDB();
        $like = '%' . $term . '%';
        $stmt = $pdo->prepare('SELECT * FROM etudiants WHERE id = ? OR id LIKE ? OR nom LIKE ? OR prenom LIKE ? OR CONCAT(prenom," ",nom) LIKE ? LIMIT 1');
        $stmt->execute([strtoupper($term), $like, $like, $like, $like]);
        $student = $stmt->fetch();

        if (!$student) jsonResponse(false, 'Étudiant introuvable');
        $student = enrichStudent($pdo, $student);
        jsonResponse(true, 'Étudiant trouvé', $student);
        break;

    // ---- Générer un code permission pour les parents ----
    case 'generate_parent_code':
        if ($method !== 'POST') jsonResponse(false, 'Méthode non autorisée');
        $input = getJsonInput();
        $id    = trim($input['id'] ?? '');
        if (!$id) jsonResponse(false, 'ID étudiant manquant');

        $pdo    = getDB();
        $code   = str_pad(random_int(100000, 999999), 6, '0', STR_PAD_LEFT);
        $expiry = (time() + 86400) * 1000; // 24h en ms

        $pdo->prepare('UPDATE etudiants SET parent_code = ?, parent_code_expiry = ? WHERE id = ?')
            ->execute([$code, $expiry, $id]);

        jsonResponse(true, 'Code généré', ['code' => $code, 'expiry' => $expiry]);
        break;

    // ---- Vérifier un code parent ----
    case 'verify_parent_code':
        if ($method !== 'POST') jsonResponse(false, 'Méthode non autorisée');
        $input    = getJsonInput();
        $childId  = strtoupper(trim($input['childId'] ?? ''));
        $code     = trim($input['code'] ?? '');

        $pdo  = getDB();
        $stmt = $pdo->prepare('SELECT parent_code, parent_code_expiry FROM etudiants WHERE id = ?');
        $stmt->execute([$childId]);
        $row = $stmt->fetch();

        if (!$row)               jsonResponse(false, 'Numéro étudiant introuvable');
        if (!$row['parent_code'])jsonResponse(false, 'Aucun code actif. Votre enfant doit en générer un.');
        if ($row['parent_code'] !== $code) jsonResponse(false, 'Code incorrect');
        if ((time() * 1000) > $row['parent_code_expiry']) jsonResponse(false, 'Code expiré. Votre enfant doit en générer un nouveau.');

        jsonResponse(true, 'Code valide');
        break;

    default:
        jsonResponse(false, 'Action inconnue');
}

// ================================================================
// HELPER : enrichir un étudiant avec ses notes et observations
// ================================================================
function enrichStudent(PDO $pdo, array $student): array {
    // Notes
    $stmt = $pdo->prepare('SELECT semestre, matiere, note, coefficient FROM notes WHERE etudiant_id = ? ORDER BY semestre, id');
    $stmt->execute([$student['id']]);
    $allNotes = $stmt->fetchAll();

    $notes = ['semestre1' => [], 'semestre2' => []];
    foreach ($allNotes as $n) {
        $key = 'semestre' . $n['semestre'];
        $notes[$key][] = [
            'matiere'     => $n['matiere'],
            'note'        => (float)$n['note'],
            'coefficient' => (int)$n['coefficient'],
            'semestre'    => (int)$n['semestre'],
        ];
    }
    $student['notes'] = $notes;

    // Observations
    $stmt2 = $pdo->prepare('SELECT texte, auteur, DATE_FORMAT(date_obs,"%%Y-%%m-%%d") as date FROM observations WHERE etudiant_id = ? ORDER BY date_obs ASC');
    $stmt2->execute([$student['id']]);
    $student['observations'] = $stmt2->fetchAll();

    // Scolarité sous forme d'objet compatible JS
    $student['scolarite'] = [
        'tranche1' => $student['tranche1'],
        'tranche2' => $student['tranche2'],
        'tranche3' => $student['tranche3'],
    ];
    $student['statut'] = [
        'semestre1' => $student['statut_sem1'],
        'semestre2' => $student['statut_sem2'],
    ];
    $student['absences'] = [
        'total'        => (int)$student['absences_just'] + (int)$student['absences_injust'],
        'justifiees'   => (int)$student['absences_just'],
        'injustifiees' => (int)$student['absences_injust'],
    ];
    $student['hideGrades']     = (bool)$student['hide_grades'];
    $student['hideValidation'] = (bool)$student['hide_validation'];

    // Supprimer le mot de passe avant envoi !
    unset($student['password'], $student['parent_code'], $student['parent_code_expiry']);

    return $student;
}
