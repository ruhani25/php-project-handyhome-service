<?php
require_once '../includes/config.php';

if(!is_logged_in() || !is_admin()) {
    redirect('../login.php');
}

$admin_id = (int)$_SESSION['user_id'];
$selected_user_id = isset($_GET['user_id']) ? (int)$_GET['user_id'] : 0;
$admin_result = mysqli_query($conn, "SELECT * FROM users WHERE id = $admin_id");
$admin = mysqli_fetch_assoc($admin_result);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Support Inbox - HandyHome Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../css/style.css">
    <style>
        .support-shell { min-height: 72vh; }
        .thread-list { max-height: 70vh; overflow-y: auto; }
        .chat-messages { max-height: 58vh; overflow-y: auto; }
        .bubble { max-width: 78%; }
    </style>
</head>
<body class="bg-light">
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
        <div class="container-fluid">
            <a class="navbar-brand fw-bold" href="../index.php"><i class="fas fa-home-lg-alt"></i> HandyHome - Admin</a>
            <div class="ms-auto d-flex gap-2">
                <a href="dashboard.php" class="btn btn-outline-light btn-sm">Dashboard</a>
                <a href="../logout.php" class="btn btn-light btn-sm">Logout</a>
            </div>
        </div>
    </nav>

    <div class="container-fluid">
        <div class="row">
            <div class="col-lg-2 col-md-3 bg-white shadow-sm min-vh-100 py-4">
                <div class="list-group list-group-flush">
                    <a href="dashboard.php" class="list-group-item list-group-item-action"><i class="fas fa-tachometer-alt me-2"></i>Dashboard</a>
                    <a href="users.php" class="list-group-item list-group-item-action"><i class="fas fa-users me-2"></i>Users</a>
                    <a href="providers.php" class="list-group-item list-group-item-action"><i class="fas fa-user-tie me-2"></i>Providers</a>
                    <a href="categories.php" class="list-group-item list-group-item-action"><i class="fas fa-th-large me-2"></i>Categories</a>
                    <a href="services.php" class="list-group-item list-group-item-action"><i class="fas fa-briefcase me-2"></i>Services</a>
                    <a href="orders.php" class="list-group-item list-group-item-action"><i class="fas fa-shopping-bag me-2"></i>Orders</a>
                    <a href="support.php" class="list-group-item list-group-item-action active"><i class="fas fa-headset me-2"></i>Support Inbox</a>
                    <a href="reviews.php" class="list-group-item list-group-item-action"><i class="fas fa-star me-2"></i>Reviews</a>
                </div>
            </div>

            <div class="col-lg-10 col-md-9 py-4">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div>
                        <h2 class="fw-bold mb-1">Support Inbox</h2>
                        <p class="text-muted mb-0">Chat with customers and providers in real time.</p>
                    </div>
                    <div class="text-muted small">Signed in as <?php echo htmlspecialchars($admin['full_name']); ?></div>
                </div>

                <div class="card border-0 shadow-sm support-shell">
                    <div class="card-body p-0">
                        <div class="row g-0">
                            <div class="col-lg-4 border-end bg-white">
                                <div class="p-3 border-bottom">
                                    <h5 class="fw-semibold mb-1">Conversations</h5>
                                    <small class="text-muted">Customer and provider messages only</small>
                                </div>
                                <div id="threadList" class="thread-list list-group list-group-flush"></div>
                            </div>
                            <div class="col-lg-8 d-flex flex-column">
                                <div class="p-3 border-bottom bg-white" id="chatHeader">
                                    <h5 class="fw-semibold mb-0">Select a conversation</h5>
                                    <small class="text-muted">Messages will appear here</small>
                                </div>
                                <div id="chatMessages" class="chat-messages p-3 bg-light flex-grow-1">
                                    <div class="text-center text-muted py-5" id="chatPlaceholder">
                                        <i class="fas fa-comments fa-2x mb-3"></i>
                                        <div>Choose a conversation to begin.</div>
                                    </div>
                                </div>
                                <div class="p-3 bg-white border-top">
                                    <form id="replyForm" class="d-none">
                                        <input type="hidden" id="selectedUserId" value="<?php echo $selected_user_id; ?>">
                                        <div class="input-group input-group-lg">
                                            <textarea class="form-control" id="replyMessage" rows="2" placeholder="Type a reply..."></textarea>
                                            <button class="btn btn-dark" type="submit"><i class="fas fa-paper-plane me-2"></i>Send</button>
                                        </div>
                                    </form>
                                    <div class="text-muted small" id="replyHint">Pick a thread to reply.</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        const apiUrl = 'support-api.php';
        const adminId = <?php echo $admin_id; ?>;
        let selectedUserId = <?php echo $selected_user_id; ?>;
        let latestThreadSignature = '';

        function escapeHtml(value) {
            return String(value || '').replace(/[&<>"]+/g, function(char) {
                const map = {'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;'};
                return map[char] || char;
            });
        }

        function renderThreads(threads) {
            const threadList = document.getElementById('threadList');
            if(!threads.length) {
                threadList.innerHTML = '<div class="p-4 text-center text-muted"><i class="fas fa-inbox fa-2x mb-3"></i><div>No support threads yet.</div></div>';
                return;
            }

            threadList.innerHTML = threads.map(thread => {
                const active = Number(thread.counterpart_id) === Number(selectedUserId) ? 'active' : '';
                const unread = thread.unread_count > 0 ? `<span class="badge bg-danger rounded-pill">${thread.unread_count}</span>` : '';
                const roleBadge = thread.user_type === 'provider' ? 'bg-success' : 'bg-primary';
                const preview = thread.last_message ? thread.last_message.substring(0, 60) : 'No messages yet';
                return `
                    <button class="list-group-item list-group-item-action ${active}" data-user-id="${thread.counterpart_id}">
                        <div class="d-flex align-items-center gap-2">
                            <img src="${thread.profile_image ? '../' + thread.profile_image : '../images/default-avatar.jpg'}" class="rounded-circle" width="42" height="42" alt="User">
                            <div class="flex-grow-1 text-start">
                                <div class="d-flex justify-content-between align-items-center">
                                    <span class="fw-semibold">${escapeHtml(thread.full_name)}</span>
                                    ${unread}
                                </div>
                                <div class="d-flex gap-2 align-items-center">
                                    <span class="badge ${roleBadge}">${escapeHtml(thread.user_type)}</span>
                                    <small class="text-truncate d-block">${escapeHtml(preview)}</small>
                                </div>
                            </div>
                        </div>
                    </button>`;
            }).join('');

            threadList.querySelectorAll('[data-user-id]').forEach(button => {
                button.addEventListener('click', () => {
                    selectedUserId = Number(button.getAttribute('data-user-id'));
                    loadThread();
                    loadThreads(true);
                });
            });
        }

        function renderMessages(messages, userName, userRole, profileImage) {
            const chatMessages = document.getElementById('chatMessages');
            const chatHeader = document.getElementById('chatHeader');
            const replyForm = document.getElementById('replyForm');
            const replyHint = document.getElementById('replyHint');

            if(!selectedUserId) {
                chatMessages.innerHTML = '<div class="text-center text-muted py-5" id="chatPlaceholder"><i class="fas fa-comments fa-2x mb-3"></i><div>Choose a conversation to begin.</div></div>';
                chatHeader.innerHTML = '<h5 class="fw-semibold mb-0">Select a conversation</h5><small class="text-muted">Messages will appear here</small>';
                replyForm.classList.add('d-none');
                replyHint.textContent = 'Pick a thread to reply.';
                return;
            }

            chatHeader.innerHTML = `
                <div class="d-flex align-items-center gap-3">
                    <img src="${profileImage ? '../' + profileImage : '../images/default-avatar.jpg'}" class="rounded-circle" width="42" height="42" alt="User">
                    <div>
                        <h5 class="fw-semibold mb-0">${escapeHtml(userName)} <span class="badge ${userRole === 'provider' ? 'bg-success' : 'bg-primary'} ms-1">${escapeHtml(userRole)}</span></h5>
                        <small class="text-muted">Support chat</small>
                    </div>
                </div>`;

            if(!messages.length) {
                chatMessages.innerHTML = '<div class="text-center text-muted py-5" id="chatPlaceholder"><i class="fas fa-comment-dots fa-2x mb-3"></i><div>No messages yet. Send the first reply.</div></div>';
            } else {
                chatMessages.innerHTML = messages.map(message => {
                    const isAdmin = Number(message.sender_id) === adminId;
                    return `
                        <div class="d-flex ${isAdmin ? 'justify-content-end' : 'justify-content-start'} mb-3">
                            <div class="bubble p-3 rounded-3 ${isAdmin ? 'bg-dark text-white' : 'bg-white'} shadow-sm">
                                <div class="small mb-1 ${isAdmin ? 'text-white-50' : 'text-muted'}">${escapeHtml(message.sender_name)} · ${escapeHtml(message.sender_type)}</div>
                                <div>${escapeHtml(message.message).replace(/\n/g, '<br>')}</div>
                                <div class="small mt-2 ${isAdmin ? 'text-white-50' : 'text-muted'}">${escapeHtml(message.created_at)}</div>
                            </div>
                        </div>`;
                }).join('');
            }

            replyForm.classList.remove('d-none');
            replyHint.textContent = 'Replies are sent immediately and the thread list refreshes automatically.';
        }

        async function loadThreads(keepSelection = false) {
            const response = await fetch(`${apiUrl}?action=threads`, { headers: { 'Accept': 'application/json' } });
            const data = await response.json();
            if(!keepSelection && !selectedUserId && data.threads.length) {
                selectedUserId = Number(data.threads[0].counterpart_id);
            }
            renderThreads(data.threads);
            if(selectedUserId && (!keepSelection || latestThreadSignature !== data.signature)) {
                loadThread();
            }
            latestThreadSignature = data.signature;
        }

        async function loadThread() {
            if(!selectedUserId) {
                renderMessages([], '', 'customer', '');
                return;
            }

            const response = await fetch(`${apiUrl}?action=thread&user_id=${selectedUserId}`, { headers: { 'Accept': 'application/json' } });
            const data = await response.json();
            renderMessages(data.messages, data.user.full_name, data.user.user_type, data.user.profile_image);
        }

        document.getElementById('replyForm').addEventListener('submit', async (event) => {
            event.preventDefault();
            const messageInput = document.getElementById('replyMessage');
            const message = messageInput.value.trim();
            if(!message || !selectedUserId) return;

            const formData = new FormData();
            formData.append('action', 'send');
            formData.append('receiver_id', selectedUserId);
            formData.append('message', message);

            await fetch(apiUrl, {
                method: 'POST',
                body: formData,
                headers: { 'Accept': 'application/json' }
            });

            messageInput.value = '';
            await loadThread();
            await loadThreads(true);
        });

        loadThreads();
        setInterval(() => loadThreads(true), 5000);
        setInterval(() => { if(selectedUserId) loadThread(); }, 3000);
    </script>
</body>
</html>