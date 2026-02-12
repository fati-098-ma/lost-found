<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/function.php'; 

if (!is_logged_in()) {
    header("Location: " . BASE_URL . "login");
    exit;
}

$user_id = (int)$_SESSION['user_id'];
$unread_count = get_unread_message_count($pdo, $user_id);

// Get conversation parameters
$item_id = (int)($_GET['item_id'] ?? 0);
$other_user_id = (int)($_GET['user_id'] ?? 0);

// Validate parameters
if ($item_id <= 0 || $other_user_id <= 0) {
    $_SESSION['error'] = 'Invalid conversation parameters';
    header("Location: " . BASE_URL . "messages");
    exit;
}

// Get item details
$stmt = $pdo->prepare("SELECT * FROM items WHERE id = ?");
$stmt->execute([$item_id]);
$item = $stmt->fetch();

if (!$item) {
    $_SESSION['error'] = 'Item not found';
    header("Location: " . BASE_URL . "messages");
    exit;
}

// Get other user details
$stmt = $pdo->prepare("SELECT id, username FROM users WHERE id = ?");
$stmt->execute([$other_user_id]);
$other_user = $stmt->fetch();

if (!$other_user) {
    $_SESSION['error'] = 'User not found';
    header("Location: " . BASE_URL . "messages");
    exit;
}

// Handle message submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
      if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $_SESSION['error'] = 'Security token validation failed';
        header("Location: " . BASE_URL . "conversation?item_id=$item_id&user_id=$other_user_id");
        exit();
    }
    $message_text = trim($_POST['message'] ?? '');
    
    if (!empty($message_text)) {
        try {
            $stmt = $pdo->prepare("INSERT INTO messages 
                (sender_id, receiver_id, item_id, content) 
                VALUES (?, ?, ?, ?)");
            $stmt->execute([
                $user_id,
                $other_user_id,
                $item_id,
                $message_text
            ]);
              // ADD EMAIL NOTIFICATION HERE (START)
            if ($stmt->rowCount()) {
                // Get receiver's email
                $stmt = $pdo->prepare("SELECT email FROM users WHERE id = ?");
                $stmt->execute([$other_user_id]);
                $receiver_email = $stmt->fetchColumn();
                
                if ($receiver_email) {
                    $to = $receiver_email;
                    $subject = "New Message About: ".$item['title'];
                    $message = "You have a new message from ".$_SESSION['username'].":\n\n"
                              .substr($message_text, 0, 100)."...\n\n"
                              ."View full conversation: ".BASE_URL."conversation?item_id=$item_id";
                    
                    // Set headers to prevent email being marked as spam
                    $headers = "From: no-reply@".parse_url(BASE_URL, PHP_URL_HOST)."\r\n";
                    $headers .= "Reply-To: no-reply@".parse_url(BASE_URL, PHP_URL_HOST)."\r\n";
                    $headers .= "X-Mailer: PHP/".phpversion();
                    
                    @mail($to, $subject, $message, $headers);
                }
            }
            // ADD EMAIL NOTIFICATION HERE (END)
                 // Redirect to refresh and show new message
            header("Location: " . BASE_URL . "conversation?item_id=$item_id&user_id=$other_user_id");
            exit();
        } catch (PDOException $e) {
            $_SESSION['error'] = 'Failed to send message: ' . $e->getMessage();
        }
    } else {
        $_SESSION['error'] = 'Message cannot be empty';
    }
}
            
          

// Get conversation messages
$stmt = $pdo->prepare("SELECT 
    m.*,
    u.username AS sender_name
    FROM messages m
    JOIN users u ON m.sender_id = u.id
    WHERE m.item_id = :item_id 
    AND (
        (m.sender_id = :user_id AND m.receiver_id = :other_user_id)
        OR (m.sender_id = :other_user_id AND m.receiver_id = :user_id)
    )
    ORDER BY m.created_at ASC");
$stmt->execute([
    ':item_id' => $item_id,
    ':user_id' => $user_id,
    ':other_user_id' => $other_user_id
]);
$messages = $stmt->fetchAll();

// Mark messages as read
$pdo->prepare("UPDATE messages SET is_read = 1 
              WHERE item_id = ? AND receiver_id = ?")
    ->execute([$item_id, $user_id]);

// Update unread count
$unread_count = get_unread_message_count($pdo, $user_id);

require_once __DIR__ . '/../includes/header.php';
?>

<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2>Conversation about: 
            <a href="<?= BASE_URL ?>item_details?id=<?= $item_id ?>">
                <?= safe_html($item['title']) ?>
            </a>
        </h2>
        <a href="<?= BASE_URL ?>messages" class="btn btn-outline-primary">
            <i class="fas fa-arrow-left me-1"></i> Back to Messages
        </a>
    </div>
    
    <div class="card mb-4">
        <div class="card-header">
            <div class="d-flex justify-content-between align-items-center">
                <h4 class="mb-0">
                    Conversation with <?= safe_html($other_user['username']) ?>
                </h4>
                <span class="text-muted">
                    <?= count($messages) ?> messages
                </span>
            </div>
        </div>
        
        <div class="card-body conversation-container">
            <?php if (empty($messages)): ?>
                <div class="alert alert-info">
                    Start a new conversation about this item
                </div>
            <?php else: ?>
                <?php foreach ($messages as $message): ?>
                    <div class="d-flex <?= $message['sender_id'] == $user_id ? 'justify-content-end' : 'justify-content-start' ?>">
                        <div class="message-bubble <?= $message['sender_id'] == $user_id ? 'message-out' : 'message-in' ?>">
                            <div class="d-flex justify-content-between">
                                <strong>
                                    <?= $message['sender_id'] == $user_id ? 'You' : safe_html($message['sender_name']) ?>
                                </strong>
                                <small class="text-muted">
                                    <?= format_date($message['created_at']) ?>
                                </small>
                            </div>
                            <p class="mb-0 mt-2"><?= nl2br(safe_html($message['content'])) ?></p>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
        
        <div class="card-footer">
            <form method="POST">
                 <?= csrf_field() ?>
                <div class="input-group">
                    <input type="text" class="form-control" 
                           name="message" placeholder="Type your message..." required>
                    <button class="btn btn-primary" type="submit">
                        <i class="fas fa-paper-plane me-1"></i> Send
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<style>
    .message-bubble {
        max-width: 75%;
        border-radius: 12px;
        padding: 10px 15px;
        margin-bottom: 10px;
            animation: fadeInUp 0.4s ease-out;

    }

    .message-in {
        background-color: #f0f0f0;
        border-bottom-left-radius: 4px;
    }

    .message-out {
        background-color: #0d4b9e;
        color: white;
        border-bottom-right-radius: 4px;
    }

    .conversation-container {
        display: flex;
        flex-direction: column;
        gap: 10px;
        padding: 15px;
        max-height: 500px;
        overflow-y: auto;
    }
    @keyframes fadeInUp {
    from {
        opacity: 0;
        transform: translateY(15px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}
</style>

<?php 
require_once __DIR__ . '/../includes/footer.php';

 ?>