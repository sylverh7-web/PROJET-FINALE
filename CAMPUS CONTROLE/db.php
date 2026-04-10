<?php
// ================================================================
// CONFIGURATION BASE DE DONNÉES — Portail Étudiant Université de Yassa
// ================================================================

define('DB_HOST',     'localhost');      // Hôte MySQL (localhost sur la plupart des hébergeurs)
define('DB_NAME',     'portail_yassa'); // Nom de la base de données
define('DB_USER',     'root');          // Utilisateur MySQL (à changer en production !)
define('DB_PASS',     '');              // Mot de passe MySQL (à changer en production !)
define('DB_CHARSET',  'utf8mb4');

// URL de base du projet (modifier selon ton hébergement)
define('BASE_URL', 'http://localhost/portail_yassa');

// ---- Connexion PDO ----
function getDB(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET;
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];
        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            http_response_code(500);
            die(json_encode(['success' => false, 'message' => 'Erreur de connexion à la base de données : ' . $e->getMessage()]));
        }
    }
    return $pdo;
}

// ---- En-têtes JSON pour les APIs ----
function jsonHeaders(): void {
    header('Content-Type: application/json; charset=utf-8');
    header('Access-Control-Allow-Origin: *');
    header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
    header('Access-Control-Allow-Headers: Content-Type, Authorization');
    if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(200); exit; }
}

// ---- Réponse JSON ----
function jsonResponse(bool $success, string $message, array $data = []): void {
    jsonHeaders();
    echo json_encode(['success' => $success, 'message' => $message, 'data' => $data]);
    exit;
}

// ---- Récupérer le body JSON de la requête ----
function getJsonInput(): array {
    $raw = file_get_contents('php://input');
    return $raw ? (json_decode($raw, true) ?? []) : [];
}
