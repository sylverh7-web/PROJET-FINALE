<?php
// ================================================================
// API : Messagerie — api/messages.php
// ================================================================
require_once __DIR__ . '/../config/db.php';

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

switch ($action) {

    // ---- Envoyer un message (étudiant ou parent) ----
    case 'send':
        if ($method !== 'POST') jsonResponse(false, 'Méthode non autorisée');
        $input      = getJsonInput();
        $fromType   = $input['from_type'] ?? '';   // 'student' ou 'parent'
        $senderId   = trim($input['sender_id'] ?? '');
        $senderName = trim($input['sender_name'] ?? '');
        $subject    = trim($input['subject'] ?? '');
        $body       = trim($input['body'] ?? '');

        if (!in_array($fromType, ['student','parent'])) jsonResponse(false, 'Type expéditeur invalide');
        if (!$senderId || !$subject || !$body)           jsonResponse(false, 'Champs obligatoires manquants');

        $pdo = getDB();
        $pdo->prepare('INSERT INTO messages (from_type,sender_id,sender_name,subject,body) VALUES (?,?,?,?,?)')
            ->execute([$fromType, $senderId, $senderName, $subject, $body]);

        jsonResponse(true, 'Message envoyé à l\'administration.');
        break;

    // ---- Récupérer les messages d'un expéditeur ----
    case 'get_mine':
        $senderId = trim($_GET['sender_id'] ?? '');
        if (!$senderId) jsonResponse(false, 'sender_id manquant');

        $pdo  = getDB();
        $stmt = $pdo->prepare('SELECT m.*, GROUP_CONCAT(r.body ORDER BY r.created_at SEPARATOR "|||") as reply_bodies, GROUP_CONCAT(DATE_FORMAT(r.created_at,"%d/%m/%Y %H:%i") ORDER BY r.created_at SEPARATOR "|||") as reply_dates FROM messages m LEFT JOIN message_replies r ON r.message_id = m.id WHERE m.sender_id = ? GROUP BY m.id ORDER BY m.created_at DESC');
        $stmt->execute([$senderId]);
        $rows = $stmt->fetchAll();

        // Formater les réponses
        foreach ($rows as &$row) {
            $row['replies'] = [];
            if ($row['reply_bodies']) {
                $bodies = explode('|||', $row['reply_bodies']);
                $dates  = explode('|||', $row['reply_dates']);
                foreach ($bodies as $i => $b) {
                    $row['replies'][] = ['body' => $b, 'date' => $dates[$i] ?? ''];
                }
            }
            unset($row['reply_bodies'], $row['reply_dates']);
        }

        jsonResponse(true, 'OK', $rows);
        break;

    // ---- Récupérer tous les messages (admin) ----
    case 'get_all':
        $pdo  = getDB();
        $stmt = $pdo->query('SELECT m.*, GROUP_CONCAT(r.body ORDER BY r.created_at SEPARATOR "|||") as reply_bodies, GROUP_CONCAT(DATE_FORMAT(r.created_at,"%d/%m/%Y %H:%i") ORDER BY r.created_at SEPARATOR "|||") as reply_dates FROM messages m LEFT JOIN message_replies r ON r.message_id = m.id GROUP BY m.id ORDER BY m.created_at DESC');
        $rows = $stmt->fetchAll();

        foreach ($rows as &$row) {
            $row['replies'] = [];
            if ($row['reply_bodies']) {
                $bodies = explode('|||', $row['reply_bodies']);
                $dates  = explode('|||', $row['reply_dates']);
                foreach ($bodies as $i => $b) {
                    $row['replies'][] = ['body' => $b, 'date' => $dates[$i] ?? ''];
                }
            }
            unset($row['reply_bodies'], $row['reply_dates']);
        }

        jsonResponse(true, 'OK', $rows);
        break;

    // ---- Répondre à un message (admin) ----
    case 'reply':
        if ($method !== 'POST') jsonResponse(false, 'Méthode non autorisée');
        $input     = getJsonInput();
        $messageId = (int)($input['message_id'] ?? 0);
        $body      = trim($input['body'] ?? '');

        if (!$messageId || !$body) jsonResponse(false, 'Données manquantes');

        $pdo = getDB();
        $pdo->prepare('INSERT INTO message_replies (message_id,body) VALUES (?,?)')
            ->execute([$messageId, $body]);

        jsonResponse(true, 'Réponse envoyée.');
        break;

    default:
        jsonResponse(false, 'Action inconnue');
}
