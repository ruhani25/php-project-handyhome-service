<?php
require_once '../includes/config.php';

header('Content-Type: application/json; charset=utf-8'); //jeson response header

if(!is_logged_in() || !is_admin()) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit();
}

$admin_id = get_admin_user_id();
$action = $_GET['action'] ?? $_POST['action'] ?? '';

function support_api_output($payload, $statusCode = 200) {
    http_response_code($statusCode);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit();
}

if($admin_id <= 0) {
    support_api_output(['error' => 'Admin account not found'], 500);
}

if($action === 'threads') {
    $query = "SELECT m.id, m.sender_id, m.receiver_id, m.message, m.is_read, m.created_at,
                     sender.full_name AS sender_name, sender.user_type AS sender_type, sender.profile_image AS sender_image,
                     receiver.full_name AS receiver_name, receiver.user_type AS receiver_type, receiver.profile_image AS receiver_image,
                     CASE WHEN m.sender_id = $admin_id THEN m.receiver_id ELSE m.sender_id END AS counterpart_id
              FROM messages m
              JOIN users sender ON m.sender_id = sender.id
              JOIN users receiver ON m.receiver_id = receiver.id
              WHERE (m.sender_id = $admin_id OR m.receiver_id = $admin_id) AND m.order_id IS NULL
              ORDER BY m.created_at DESC, m.id DESC";
    $result = mysqli_query($conn, $query);

    $threads = [];
    $signatureParts = [];

    while($row = mysqli_fetch_assoc($result)) {
        $user_id = (int)$row['counterpart_id'];
        if(isset($threads[$user_id])) {
            continue;
        }

        $user = ((int)$row['sender_id'] === $admin_id) ? [
            'full_name' => $row['receiver_name'],
            'user_type' => $row['receiver_type'],
            'profile_image' => $row['receiver_image'],
        ] : [
            'full_name' => $row['sender_name'],
            'user_type' => $row['sender_type'],
            'profile_image' => $row['sender_image'],
        ];

        $unread_query = "SELECT COUNT(*) AS unread_count FROM messages WHERE sender_id = $user_id AND receiver_id = $admin_id AND is_read = 0 AND order_id IS NULL";
        $unread_result = mysqli_query($conn, $unread_query);
        $unread_row = mysqli_fetch_assoc($unread_result);

        $threads[$user_id] = [
            'counterpart_id' => $user_id,
            'full_name' => $user['full_name'],
            'user_type' => $user['user_type'],
            'profile_image' => $user['profile_image'],
            'last_message' => $row['message'],
            'last_message_at' => $row['created_at'],
            'unread_count' => (int)($unread_row['unread_count'] ?? 0),
        ];
        $signatureParts[] = $user_id . ':' . $row['id'];
    }

    support_api_output([
        'threads' => array_values($threads),
        'signature' => md5(implode('|', $signatureParts)),
    ]);
}

if($action === 'thread') {
    $user_id = isset($_GET['user_id']) ? (int)$_GET['user_id'] : 0;
    if($user_id <= 0) {
        support_api_output(['error' => 'Missing user id'], 400);
    }

    $user_result = mysqli_query($conn, "SELECT id, full_name, user_type, profile_image FROM users WHERE id = $user_id LIMIT 1");
    $user = mysqli_fetch_assoc($user_result);
    if(!$user) {
        support_api_output(['error' => 'User not found'], 404);
    }

    mysqli_query($conn, "UPDATE messages SET is_read = 1 WHERE sender_id = $user_id AND receiver_id = $admin_id AND order_id IS NULL");

    $thread_query = "SELECT m.id, m.sender_id, m.receiver_id, m.message, m.is_read, m.created_at,
                            sender.full_name AS sender_name, sender.user_type AS sender_type
                     FROM messages m
                     JOIN users sender ON m.sender_id = sender.id
                     WHERE ((m.sender_id = $user_id AND m.receiver_id = $admin_id) OR (m.sender_id = $admin_id AND m.receiver_id = $user_id))
                       AND m.order_id IS NULL
                     ORDER BY m.created_at ASC, m.id ASC";
    $thread_result = mysqli_query($conn, $thread_query);
    $messages = [];
    while($row = mysqli_fetch_assoc($thread_result)) {
        $messages[] = $row;
    }

    support_api_output([
        'user' => $user,
        'messages' => $messages,
    ]);
}

if($action === 'send') {
    $receiver_id = isset($_POST['receiver_id']) ? (int)$_POST['receiver_id'] : 0;
    $message = clean_input($_POST['message'] ?? '');

    if($receiver_id <= 0 || trim($message) === '') {
        support_api_output(['error' => 'Invalid request'], 400);
    }

    $receiver_result = mysqli_query($conn, "SELECT id FROM users WHERE id = $receiver_id LIMIT 1");
    if(!mysqli_fetch_assoc($receiver_result)) {
        support_api_output(['error' => 'Receiver not found'], 404);
    }

    $insert_query = "INSERT INTO messages (sender_id, receiver_id, order_id, message) VALUES ($admin_id, $receiver_id, NULL, '$message')";
    if(mysqli_query($conn, $insert_query)) {
        support_api_output(['success' => true]);
    }

    support_api_output(['error' => 'Failed to send message'], 500);
}

support_api_output(['error' => 'Unsupported action'], 400);