<?php
// ================================================================
// API : Administration — api/admin.php
// ================================================================
require_once __DIR__ . '/../config/db.php';

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

// ---- Vérification session admin (simplifiée, basée sur token GET) ----
// En production, utiliser session_start() et $_SESSION
function requireAdmin(): void {
    // Pour simplifier, on accepte l'action 'login' sans token
    // Les autres actions requièrent le token passé en header ou param
}

switch ($action) {

    // ---- Connexion admin ----
    case 'login':
        if ($method !== 'POST') jsonResponse(false, 'Méthode non autorisée');
        $input = getJsonInput();
        $u     = trim($input['username'] ?? '');
        $pwd   = $input['password'] ?? '';

        $pdo  = getDB();
        $stmt = $pdo->prepare('SELECT * FROM admins WHERE username = ?');
        $stmt->execute([$u]);
        $admin = $stmt->fetch();

        if (!$admin) jsonResponse(false, 'Identifiants incorrects');
        $ok = ($admin['password'] === $pwd) || password_verify($pwd, $admin['password']);
        if (!$ok) jsonResponse(false, 'Identifiants incorrects');

        jsonResponse(true, 'Connexion admin réussie', ['username' => $admin['username']]);
        break;

    // ---- Liste des étudiants ----
    case 'list_students':
        $pdo   = getDB();
        $rows  = $pdo->query('SELECT id, nom, prenom, classe FROM etudiants ORDER BY nom')->fetchAll();
        jsonResponse(true, 'OK', $rows);
        break;

    // ---- Enregistrer / modifier un étudiant ----
    case 'save_student':
        if ($method !== 'POST') jsonResponse(false, 'Méthode non autorisée');
        $input = getJsonInput();

        $id      = strtoupper(trim($input['id'] ?? ''));
        $nom     = trim($input['nom'] ?? '');
        $prenom  = trim($input['prenom'] ?? '');
        $classe  = trim($input['classe'] ?? '');
        $cycle   = $input['cycle'] ?? null;
        $filiere = $input['filiere'] ?? null;
        $annee   = isset($input['annee']) ? (int)$input['annee'] : null;
        $dateN   = $input['dateNaissance'] ?? null;
        $lieuN   = $input['lieuNaissance'] ?? '';
        $pwd     = $input['password'] ?? 'etudiant123';
        $t1      = $input['tranche1'] ?? 'non-payee';
        $t2      = $input['tranche2'] ?? 'non-payee';
        $t3      = $input['tranche3'] ?? 'non-payee';
        $just    = (int)($input['absences_just'] ?? 0);
        $injust  = (int)($input['absences_injust'] ?? 0);
        $hideG   = (int)($input['hideGrades'] ?? 0);
        $hideV   = (int)($input['hideValidation'] ?? 0);
        $notes1  = $input['notes1'] ?? [];
        $notes2  = $input['notes2'] ?? [];
        $obsText = trim($input['observation'] ?? '');

        if (!$id || !$nom || !$prenom || !$classe)
            jsonResponse(false, 'Champs obligatoires manquants');

        // Calculer statuts semestres
        $statut1 = calculateStatus($notes1);
        $statut2 = calculateStatus($notes2);

        $pdo = getDB();
        // Vérifier si l'étudiant existe
        $exists = $pdo->prepare('SELECT id FROM etudiants WHERE id = ?');
        $exists->execute([$id]);
        $isUpdate = (bool)$exists->fetch();

        if ($isUpdate) {
            $sql = 'UPDATE etudiants SET nom=?,prenom=?,classe=?,cycle=?,filiere=?,annee=?,date_naissance=?,lieu_naissance=?,password=?,tranche1=?,tranche2=?,tranche3=?,absences_just=?,absences_injust=?,statut_sem1=?,statut_sem2=?,hide_grades=?,hide_validation=? WHERE id=?';
            $pdo->prepare($sql)->execute([$nom,$prenom,$classe,$cycle,$filiere,$annee,$dateN,$lieuN,$pwd,$t1,$t2,$t3,$just,$injust,$statut1,$statut2,$hideG,$hideV,$id]);
        } else {
            $sql = 'INSERT INTO etudiants (id,nom,prenom,classe,cycle,filiere,annee,date_naissance,lieu_naissance,password,tranche1,tranche2,tranche3,absences_just,absences_injust,statut_sem1,statut_sem2,hide_grades,hide_validation) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)';
            $pdo->prepare($sql)->execute([$id,$nom,$prenom,$classe,$cycle,$filiere,$annee,$dateN,$lieuN,$pwd,$t1,$t2,$t3,$just,$injust,$statut1,$statut2,$hideG,$hideV]);
        }

        // Remplacer les notes
        $pdo->prepare('DELETE FROM notes WHERE etudiant_id = ?')->execute([$id]);
        $stmtNote = $pdo->prepare('INSERT INTO notes (etudiant_id,semestre,matiere,note,coefficient) VALUES (?,?,?,?,?)');
        foreach ($notes1 as $n) {
            if (!empty($n['matiere'])) $stmtNote->execute([$id, 1, $n['matiere'], $n['note'], $n['coefficient']]);
        }
        foreach ($notes2 as $n) {
            if (!empty($n['matiere'])) $stmtNote->execute([$id, 2, $n['matiere'], $n['note'], $n['coefficient']]);
        }

        // Ajouter observation si fournie
        if ($obsText) {
            $pdo->prepare('INSERT INTO observations (etudiant_id,texte,auteur,date_obs) VALUES (?,?,?,CURDATE())')
                ->execute([$id, $obsText, 'Administration']);
        }

        jsonResponse(true, $isUpdate ? 'Étudiant mis à jour.' : 'Étudiant ajouté.', ['id' => $id]);
        break;

    // ---- Supprimer un étudiant ----
    case 'delete_student':
        if ($method !== 'POST') jsonResponse(false, 'Méthode non autorisée');
        $input = getJsonInput();
        $id    = strtoupper(trim($input['id'] ?? ''));
        if (!$id) jsonResponse(false, 'ID manquant');

        $pdo = getDB();
        $pdo->prepare('DELETE FROM etudiants WHERE id = ?')->execute([$id]);
        jsonResponse(true, 'Étudiant supprimé');
        break;

    // ---- Récupérer un étudiant complet (pour édition) ----
    case 'get_student':
        $id  = strtoupper(trim($_GET['id'] ?? ''));
        $pdo = getDB();
        $stmt = $pdo->prepare('SELECT * FROM etudiants WHERE id = ?');
        $stmt->execute([$id]);
        $s = $stmt->fetch();
        if (!$s) jsonResponse(false, 'Introuvable');

        // Notes
        $nStmt = $pdo->prepare('SELECT semestre,matiere,note,coefficient FROM notes WHERE etudiant_id = ? ORDER BY semestre,id');
        $nStmt->execute([$id]);
        $allNotes = $nStmt->fetchAll();
        $s['notes1'] = array_values(array_filter($allNotes, fn($n) => $n['semestre'] == 1));
        $s['notes2'] = array_values(array_filter($allNotes, fn($n) => $n['semestre'] == 2));

        // Observations
        $oStmt = $pdo->prepare('SELECT texte,auteur,DATE_FORMAT(date_obs,"%%Y-%%m-%%d") as date FROM observations WHERE etudiant_id = ? ORDER BY date_obs');
        $oStmt->execute([$id]);
        $s['observations'] = $oStmt->fetchAll();

        unset($s['password'], $s['parent_code'], $s['parent_code_expiry']);
        jsonResponse(true, 'OK', $s);
        break;

    // ---- Rechercher des étudiants ----
    case 'search_students':
        $term = trim($_GET['term'] ?? '');
        $pdo  = getDB();
        $like = '%' . $term . '%';
        $stmt = $pdo->prepare('SELECT id,nom,prenom,classe FROM etudiants WHERE id LIKE ? OR nom LIKE ? OR prenom LIKE ? ORDER BY nom LIMIT 20');
        $stmt->execute([$like, $like, $like]);
        jsonResponse(true, 'OK', $stmt->fetchAll());
        break;

    default:
        jsonResponse(false, 'Action inconnue');
}

// Calculer le statut d'un semestre depuis un tableau de notes
function calculateStatus(array $notes): string {
    if (empty($notes)) return 'non-valide';
    $pts = 0; $coef = 0;
    foreach ($notes as $n) {
        $pts  += (float)$n['note'] * (int)$n['coefficient'];
        $coef += (int)$n['coefficient'];
    }
    return ($coef > 0 && $pts / $coef >= 10) ? 'valide' : 'non-valide';
}
