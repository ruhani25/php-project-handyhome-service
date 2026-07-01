<?php
require_once '../includes/config.php';

if(!is_logged_in() || !is_customer()) {
    redirect('../login.php');
}

$user_id = (int)$_SESSION['user_id'];
$user_result = mysqli_query($conn, "SELECT * FROM users WHERE id = $user_id");
$user = mysqli_fetch_assoc($user_result);

if(!$user) {
    redirect('../login.php');
}

$admin_id = get_admin_user_id();
$message_error = '';

$selected_support = isset($_GET['support']);

if($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_message'])) {
    $support_chat = isset($_POST['support_chat']) && (int)$_POST['support_chat'] === 1;
    $receiver_id = $support_chat ? $admin_id : (int)($_POST['receiver_id'] ?? 0);
    $order_id = $support_chat ? 0 : (int)($_POST['order_id'] ?? 0);
    $message_text = clean_input($_POST['message'] ?? '');

    if($receiver_id <= 0) {
        $message_error = 'Please choose a provider to message.';
    } elseif(trim($message_text) === '') {
        $message_error = 'Message cannot be empty.';
    } else {
        $insert_query = "INSERT INTO messages (sender_id, receiver_id, order_id, message) VALUES ($user_id, $receiver_id, " . ($order_id > 0 ? $order_id : 'NULL') . ", '$message_text')";
        if(mysqli_query($conn, $insert_query)) {
            $redirect_url = 'messages.php?provider_id=' . $receiver_id;
            if($order_id > 0) {
                $redirect_url .= '&order_id=' . $order_id;
            }
            redirect($redirect_url . '&sent=1');
        }
        $message_error = 'Failed to send message. Please try again.';
    }
}

$selected_provider_id = isset($_GET['provider_id']) ? (int)$_GET['provider_id'] : 0;
$selected_order_id = isset($_GET['order_id']) ? (int)$_GET['order_id'] : 0;

if($selected_support && $admin_id > 0) {
    $selected_provider_id = $admin_id;
    $selected_order_id = 0;
}

$conversations = [];
$conversation_query = "SELECT m.*, 
                       sender.full_name AS sender_name, sender.profile_image AS sender_image,
                       receiver.full_name AS receiver_name, receiver.profile_image AS receiver_image,
                       o.order_number, s.title AS service_title,
                       CASE WHEN m.sender_id = $user_id THEN m.receiver_id ELSE m.sender_id END AS counterpart_id
                       FROM messages m
                       LEFT JOIN users sender ON m.sender_id = sender.id
                       LEFT JOIN users receiver ON m.receiver_id = receiver.id
                       LEFT JOIN orders o ON m.order_id = o.id
                       LEFT JOIN services s ON o.service_id = s.id
                       WHERE m.sender_id = $user_id OR m.receiver_id = $user_id
                       ORDER BY m.created_at DESC, m.id DESC";
$conversation_result = mysqli_query($conn, $conversation_query);

while($row = mysqli_fetch_assoc($conversation_result)) {
    $conversation_key = $row['counterpart_id'] . ':' . ($row['order_id'] ?: 'general');
    if(!isset($conversations[$conversation_key])) {
        $counterpart_name = ((int)$row['sender_id'] === $user_id) ? $row['receiver_name'] : $row['sender_name'];
        $counterpart_image = ((int)$row['sender_id'] === $user_id) ? $row['receiver_image'] : $row['sender_image'];
        $conversations[$conversation_key] = [
            'counterpart_id' => (int)$row['counterpart_id'],
            'order_id' => (int)$row['order_id'],
            'order_number' => $row['order_number'],
            'service_title' => $row['service_title'],
            'counterpart_name' => $counterpart_name,
            'counterpart_image' => $counterpart_image,
            'last_message' => $row['message'],
            'last_message_at' => $row['created_at'],
            'is_read' => (int)$row['is_read'],
        ];
    }
}

if($selected_support && $admin_id > 0 && !isset($conversations[$admin_id . ':general'])) {
    $conversations[$admin_id . ':general'] = [
        'counterpart_id' => $admin_id,
        'order_id' => 0,
        'order_number' => '',
        'service_title' => 'Admin Support',
        'counterpart_name' => 'Admin Support',
        'counterpart_image' => '',
        'last_message' => '',
        'last_message_at' => '',
        'is_read' => 1,
    ];
}

if(!$selected_provider_id && !empty($conversations)) {
    $first_conversation = reset($conversations);
    $selected_provider_id = $first_conversation['counterpart_id'];
    if($selected_order_id <= 0) {
        $selected_order_id = $first_conversation['order_id'];
    }
}

if($selected_provider_id > 0) {
    if($selected_order_id > 0) {
        mysqli_query($conn, "UPDATE messages SET is_read = 1 WHERE sender_id = $selected_provider_id AND receiver_id = $user_id AND (order_id = $selected_order_id OR order_id IS NULL)");
    } else {
        mysqli_query($conn, "UPDATE messages SET is_read = 1 WHERE sender_id = $selected_provider_id AND receiver_id = $user_id");
    }
}

$thread_messages = [];
if($selected_provider_id > 0) {
    $thread_query = "SELECT m.*, sender.full_name AS sender_name, sender.profile_image AS sender_image,
                    receiver.full_name AS receiver_name, receiver.profile_image AS receiver_image,
                    o.order_number, s.title AS service_title
                    FROM messages m
                    JOIN users sender ON m.sender_id = sender.id
                    JOIN users receiver ON m.receiver_id = receiver.id
                    LEFT JOIN orders o ON m.order_id = o.id
                    LEFT JOIN services s ON o.service_id = s.id
                    WHERE ((m.sender_id = $user_id AND m.receiver_id = $selected_provider_id) OR (m.sender_id = $selected_provider_id AND m.receiver_id = $user_id))";
    if($selected_order_id > 0) {
        $thread_query .= " AND m.order_id = $selected_order_id";
    } elseif($selected_provider_id === $admin_id) {
        $thread_query .= " AND m.order_id IS NULL";
    }
    $thread_query .= " ORDER BY m.created_at ASC, m.id ASC";
    $thread_result = mysqli_query($conn, $thread_query);
    while($thread_row = mysqli_fetch_assoc($thread_result)) {
        $thread_messages[] = $thread_row;
    }
}

$recent_providers_query = "SELECT DISTINCT u.id, u.full_name, u.profile_image, pd.business_name, o.id AS order_id, o.order_number, o.created_at
                           FROM orders o
                           JOIN users u ON o.provider_id = u.id
                           LEFT JOIN provider_details pd ON u.id = pd.user_id
                           WHERE o.customer_id = $user_id
                           ORDER BY o.created_at DESC";
$recent_providers_result = mysqli_query($conn, $recent_providers_query);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Messages - HandyHome</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../css/style.css">
    <style>
        .chat-shell { min-height: 72vh; }
        .chat-thread { max-height: 55vh; overflow-y: auto; }
        .message-bubble { max-width: 78%; }
    </style>
</head>
<body class="bg-light">
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container-fluid">
            <a class="navbar-brand fw-bold" href="../index.php"><i class="fas fa-home-lg-alt"></i> HandyHome</a>
            <div class="ms-auto d-flex gap-2">
                <a href="dashboard.php" class="btn btn-outline-light btn-sm">Dashboard</a>
                <a href="../contact.php" class="btn btn-light btn-sm">Contact Admin</a>
            </div>
        </div>
    </nav>

    <div class="container-fluid">
        <div class="row">
            <div class="col-lg-2 col-md-3 bg-white shadow-sm min-vh-100 py-4">
                <div class="list-group list-group-flush">
                    <a href="dashboard.php" class="list-group-item list-group-item-action"><i class="fas fa-tachometer-alt me-2"></i>Dashboard</a>
                    <a href="orders.php" class="list-group-item list-group-item-action"><i class="fas fa-shopping-bag me-2"></i>My Orders</a>
                    <a href="favorites.php" class="list-group-item list-group-item-action"><i class="fas fa-heart me-2"></i>Favorites</a>
                    <a href="messages.php" class="list-group-item list-group-item-action active"><i class="fas fa-comments me-2"></i>Messages</a>
                    <a href="settings.php" class="list-group-item list-group-item-action"><i class="fas fa-cog me-2"></i>Settings</a>
                    <a href="profile.php" class="list-group-item list-group-item-action"><i class="fas fa-user me-2"></i>Profile</a>
                </div>
            </div>

            <div class="col-lg-10 col-md-9 py-4">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div>
                        <h2 class="fw-bold mb-1">Messages</h2>
                        <p class="text-muted mb-0">Chat with providers about your bookings.</p>
                    </div>
                    <a href="orders.php" class="btn btn-outline-primary"><i class="fas fa-list me-2"></i>Open Orders</a>
                </div>

                <?php if(isset($_GET['sent'])): ?>
                    <div class="alert alert-success"><i class="fas fa-check-circle me-2"></i>Your message was sent successfully.</div>
                <?php endif; ?>
                <?php if($message_error): ?>
                    <div class="alert alert-danger"><i class="fas fa-exclamation-circle me-2"></i><?php echo htmlspecialchars($message_error); ?></div>
                <?php endif; ?>

                <div class="row g-4 chat-shell">
                    <div class="col-lg-4">
                        <div class="card border-0 shadow-sm h-100">
                            <div class="card-header bg-white py-3">
                                <h5 class="fw-semibold mb-0">Conversations</h5>
                            </div>
                            <div class="list-group list-group-flush">
                                <?php if(!empty($conversations)): ?>
                                    <?php foreach($conversations as $conversation): ?>
                                        <?php $is_active = $conversation['counterpart_id'] === $selected_provider_id && ($selected_order_id <= 0 || $conversation['order_id'] === $selected_order_id); ?>
                                        <a class="list-group-item list-group-item-action <?php echo $is_active ? 'active' : ''; ?>" href="<?php echo ((int)$conversation['counterpart_id'] === $admin_id && (int)$conversation['order_id'] === 0) ? 'messages.php?support=1' : 'messages.php?provider_id=' . (int)$conversation['counterpart_id'] . ($conversation['order_id'] ? '&order_id=' . (int)$conversation['order_id'] : ''); ?>">
                                            <div class="d-flex align-items-center">
                                                <img src="<?php echo ((int)$conversation['counterpart_id'] === $admin_id && (int)$conversation['order_id'] === 0) ? '../images/default-avatar.jpg' : ($conversation['counterpart_image'] ? '../' . $conversation['counterpart_image'] : '../images/default-avatar.jpg'); ?>" alt="Provider" class="rounded-circle me-3" width="42" height="42">
                                                <div class="flex-grow-1">
                                                    <div class="fw-semibold"><?php echo ((int)$conversation['counterpart_id'] === $admin_id && (int)$conversation['order_id'] === 0) ? 'Admin Support' : htmlspecialchars($conversation['counterpart_name']); ?></div>
                                                    <small class="d-block text-truncate"><?php echo htmlspecialchars(((int)$conversation['counterpart_id'] === $admin_id && (int)$conversation['order_id'] === 0) ? 'Support chat' : ($conversation['service_title'] ?: 'General conversation')); ?></small>
                                                    <?php if($conversation['order_number']): ?>
                                                        <small class="opacity-75">Order <?php echo htmlspecialchars($conversation['order_number']); ?></small>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </a>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <div class="p-4 text-center text-muted">
                                        <i class="fas fa-comments fa-2x mb-3"></i>
                                        <p class="mb-0">No conversations yet.</p>
                                    </div>
                                <?php endif; ?>
                            </div>
                            <div class="card-footer bg-white border-0">
                                <small class="text-muted">Start a new chat from one of your recent providers.</small>
                                <div class="mt-2">
                                    <a class="btn btn-outline-dark btn-sm" href="messages.php?support=1"><i class="fas fa-headset me-2"></i>Message Admin</a>
                                </div>
                                <div class="mt-3 d-grid gap-2">
                                    <?php while($provider = mysqli_fetch_assoc($recent_providers_result)): ?>
                                        <a class="btn btn-outline-primary btn-sm text-start" href="messages.php?provider_id=<?php echo (int)$provider['id']; ?>&order_id=<?php echo (int)$provider['order_id']; ?>">
                                            <i class="fas fa-plus-circle me-2"></i><?php echo htmlspecialchars($provider['business_name'] ?: $provider['full_name']); ?>
                                        </a>
                                    <?php endwhile; ?>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-8">
                        <div class="card border-0 shadow-sm h-100">
                            <div class="card-header bg-white py-3">
                                <?php if($selected_provider_id > 0): ?>
                                    <?php if($selected_provider_id === $admin_id && $selected_order_id === 0): ?>
                                        <div class="d-flex align-items-center">
                                            <img src="../images/default-avatar.jpg" alt="Recipient" class="rounded-circle me-3" width="44" height="44">
                                            <div>
                                                <h5 class="fw-semibold mb-0">Admin Support</h5>
                                                <small class="text-muted">Live support chat</small>
                                            </div>
                                        </div>
                                    <?php else: ?>
                                        <?php
                                        $selected_user_result = mysqli_query($conn, "SELECT u.*, pd.business_name FROM users u LEFT JOIN provider_details pd ON u.id = pd.user_id WHERE u.id = $selected_provider_id");
                                        $selected_user = mysqli_fetch_assoc($selected_user_result);
                                        ?>
                                        <div class="d-flex align-items-center">
                                            <img src="<?php echo $selected_user && $selected_user['profile_image'] ? '../' . $selected_user['profile_image'] : '../images/default-avatar.jpg'; ?>" alt="Recipient" class="rounded-circle me-3" width="44" height="44">
                                            <div>
                                                <h5 class="fw-semibold mb-0"><?php echo htmlspecialchars($selected_user['business_name'] ?: $selected_user['full_name']); ?></h5>
                                                <small class="text-muted"><?php echo $selected_order_id > 0 ? 'Order #' . htmlspecialchars($selected_order_id) : 'General chat'; ?></small>
                                            </div>
                                        </div>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <h5 class="fw-semibold mb-0">Select a conversation</h5>
                                <?php endif; ?>
                            </div>

                            <div class="card-body chat-thread">
                                <?php if($selected_provider_id > 0): ?>
                                    <?php if(!empty($thread_messages)): ?>
                                        <div class="d-flex flex-column gap-3">
                                            <?php foreach($thread_messages as $message): ?>
                                                <?php $is_me = (int)$message['sender_id'] === $user_id; ?>
                                                <div class="d-flex <?php echo $is_me ? 'justify-content-end' : 'justify-content-start'; ?>">
                                                    <div class="message-bubble p-3 rounded-3 <?php echo $is_me ? 'bg-primary text-white' : 'bg-light'; ?>">
                                                        <p class="mb-1"><?php echo nl2br(htmlspecialchars($message['message'])); ?></p>
                                                        <small class="<?php echo $is_me ? 'text-white-50' : 'text-muted'; ?>"><?php echo date('M d, Y h:i A', strtotime($message['created_at'])); ?></small>
                                                    </div>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php else: ?>
                                        <div class="text-center text-muted py-5">
                                            <i class="fas fa-comment-dots fa-2x mb-3"></i>
                                            <p class="mb-0">No messages in this conversation yet. Say hello.</p>
                                        </div>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <div class="text-center text-muted py-5">
                                        <i class="fas fa-comments fa-2x mb-3"></i>
                                        <p class="mb-0">Pick a provider on the left to continue.</p>
                                    </div>
                                <?php endif; ?>
                            </div>

                            <div class="card-footer bg-white border-0 pt-0">
                                <?php if($selected_provider_id > 0): ?>
                                    <form method="POST" class="mt-2">
                                        <input type="hidden" name="receiver_id" value="<?php echo (int)$selected_provider_id; ?>">
                                        <input type="hidden" name="order_id" value="<?php echo (int)$selected_order_id; ?>">
                                        <?php if($selected_provider_id === $admin_id && $selected_order_id === 0): ?>
                                            <input type="hidden" name="support_chat" value="1">
                                        <?php endif; ?>
                                        <div class="input-group input-group-lg">
                                            <textarea name="message" class="form-control" rows="2" placeholder="Type your message..."></textarea>
                                            <button class="btn btn-primary" type="submit" name="send_message"><i class="fas fa-paper-plane me-2"></i>Send</button>
                                        </div>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>