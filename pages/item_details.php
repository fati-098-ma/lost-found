<?php
// 1. Include config first
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/function.php';

// 2. Check authentication
if (!is_logged_in()) {
    header("Location: " . BASE_URL . "login");
    exit;
}

// 3. Get user ID
$user_id = (int)$_SESSION['user_id'];

// 4. Get item ID
if (!isset($_GET['id'])) {
    $_SESSION['error'] = 'Item ID not specified';
    header("Location: " . BASE_URL . "dashboard");
    exit;
}
$item_id = (int)$_GET['id'];

// Handle status update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
      if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        die("CSRF token validation failed");
    }

    $new_status = $_POST['status'] ?? 'open';
    
    // Verify ownership
    $stmt = $pdo->prepare("SELECT user_id FROM items WHERE id = ?");
    $stmt->execute([$item_id]);
    $item_owner = (int)$stmt->fetchColumn();
    
    if ($item_owner === $user_id) {
        try {
            $stmt = $pdo->prepare("UPDATE items SET status = ? WHERE id = ?");
            $stmt->execute([$new_status, $item_id]);
            
            $_SESSION['success'] = 'Status updated successfully!';
            // Redirect to show updated status
            header("Location: " . BASE_URL . "item_details?id=$item_id");
            exit();
        } catch (PDOException $e) {
            $_SESSION['error'] = 'Error updating status: ' . $e->getMessage();
        }
    } else {
        $_SESSION['error'] = 'You are not authorized to update this item';
    }
}

// Handle message submission

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['message'])) {
     if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        die("CSRF token validation failed");
    }
    $message = trim($_POST['message'] ?? '');
    
    if (!empty($message)) {
        // Get item owner
        $stmt = $pdo->prepare("SELECT user_id FROM items WHERE id = ?");
        $stmt->execute([$item_id]);
        $receiver_id = (int)$stmt->fetchColumn();
        
        if ($receiver_id === $user_id) {
            $_SESSION['error'] = "You can't message yourself";
        } else {
            try {
                $stmt = $pdo->prepare("INSERT INTO messages (item_id, sender_id, receiver_id, content) VALUES (?, ?, ?, ?)");
                $stmt->execute([$item_id, $user_id, $receiver_id, $message]);
                
                $_SESSION['success'] = "Message sent successfully!";
                // Redirect to show new message
                header("Location: " . BASE_URL . "item_details?id=$item_id");
                exit();
            } catch (PDOException $e) {
                $_SESSION['error'] = 'Error sending message: ' . $e->getMessage();
            }
        }
    } else {
        $_SESSION['error'] = 'Message cannot be empty';
    }
}

// 5. Get item details
$stmt = $pdo->prepare("SELECT i.*, u.username, u.email 
                      FROM items i
                      JOIN users u ON i.user_id = u.id
                      WHERE i.id = ?");
$stmt->execute([$item_id]);
$item = $stmt->fetch();

if (!$item) {
    $_SESSION['error'] = 'Item not found';
    header("Location: " . BASE_URL . "dashboard");
    exit;
}

// 6. Authorization check
//not in use 

// 7. Get related messages

$messages = [];
if ($item['user_id'] === $user_id) {
    // Item owner can see all messages
    $stmt = $pdo->prepare("SELECT 
        m.id, m.sender_id, m.receiver_id, m.item_id, m.content, 
        m.created_at, m.is_read, u.username AS sender_name
        FROM messages m
        JOIN users u ON m.sender_id = u.id
        WHERE m.item_id = ?
        ORDER BY m.created_at ASC");
    $stmt->execute([$item_id]);
}
else {
    // Regular user can only see their conversation with the owner
    $stmt = $pdo->prepare("SELECT 
        m.id, m.sender_id, m.receiver_id, m.item_id, m.content, 
        m.created_at, m.is_read, u.username AS sender_name
        FROM messages m
        JOIN users u ON m.sender_id = u.id
        WHERE m.item_id = :item_id 
        AND (
            (m.sender_id = :user_id AND m.receiver_id = :owner_id)
            OR (m.sender_id = :owner_id AND m.receiver_id = :user_id)
        )
        ORDER BY m.created_at ASC");
    $stmt->execute([
        ':item_id' => $item_id,
        ':user_id' => $user_id,
        ':owner_id' => $item['user_id']
    ]);
}
$messages = $stmt->fetchAll();
// 8. Mark messages as read if owner
if ($item['user_id'] === $user_id) {
    $pdo->prepare("UPDATE messages SET is_read = 1 WHERE item_id = ? AND receiver_id = ?")
        ->execute([$item_id, $user_id]);
}

// 9. Get unread count for header
$unread_count = get_unread_message_count($pdo, $user_id);

// 10. Include header
require_once __DIR__ . '/../includes/header.php';

?>

<!-- Item Details Section -->
<div class="container py-4">
    <div class="card mb-4">
        <div class="card-header bg-primary text-white">
            <h2><?= safe_html($item['title']) ?></h2>
        </div>
        <div class="card-body">
            <?php if ($item['image_path']): ?>
                <div class="text-center mb-4">
                    <img src="<?= BASE_URL . safe_html($item['image_path']) ?>" 
                         alt="<?= safe_html($item['title']) ?>" 
                         class="img-fluid rounded" style="max-height: 400px;">
                </div>
            <?php endif; ?>
            
            <p class="card-text"><?= nl2br(safe_html($item['description'])) ?></p>
            
            <div class="row mt-4">
                <div class="col-md-6">
                    <ul class="list-group">
                        <li class="list-group-item">
                            <strong>Type:</strong> 
                            <span class="badge bg-<?= $item['type'] === 'lost' ? 'danger' : 'success' ?>">
                                <?= safe_html(ucfirst($item['type'])) ?>
                            </span>
                        </li>
                        <li class="list-group-item">
                            <strong>Category:</strong> <?= safe_html($item['category']) ?>
                        </li>
                        <li class="list-group-item">
                            <strong>Location:</strong> <?= safe_html($item['location']) ?>
                        </li>
                    </ul>
                </div>
                <div class="col-md-6">
                    <ul class="list-group">
                        <li class="list-group-item">
                            <strong>Status:</strong> 
                            <span class="badge bg-<?= 
                                $item['status'] === 'open' ? 'warning' : 
                                ($item['status'] === 'claimed' ? 'info' : 'success')
                            ?>">
                                <?= safe_html(ucfirst($item['status'])) ?>
                            </span>
                        </li>
                        <li class="list-group-item">
                            <strong>Reported by:</strong> <?= safe_html($item['username']) ?>
                        </li>
                        <li class="list-group-item">
                            <strong>Date Reported:</strong> <?= format_date($item['created_at']) ?>
                        </li>
                    </ul>
                    
                    <!-- STATUS UPDATE FORM -->
                    <?php if ($item['user_id'] === $user_id): ?>
                        <form method="POST" class="mb-3 mt-3">

                             <?= csrf_field() ?>
                            <div class="mb-3">
                                <label for="status" class="form-label">Update Status</label>
                                <select class="form-select" id="status" name="status">
                                    <option value="open" <?= $item['status'] === 'open' ? 'selected' : '' ?>>Open</option>
                                    <option value="claimed" <?= $item['status'] === 'claimed' ? 'selected' : '' ?>>Claimed</option>
                                    <option value="returned" <?= $item['status'] === 'returned' ? 'selected' : '' ?>>Returned</option>
                                </select>
                            </div>
                            <button type="submit" name="update_status" class="btn btn-primary">Update</button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Message Owner Button -->
    <?php if ($item['user_id'] !== $user_id): ?>
        <div class="mt-3">
            <a href="<?= BASE_URL ?>conversation?item_id=<?= $item['id'] ?>&user_id=<?= $item['user_id'] ?>" 
               class="btn btn-primary">
                <i class="fas fa-envelope me-1"></i> Message Owner
            </a>
        </div>
    <?php endif; ?>

    <!-- Messages Section -->
    <?php
    // Check if the current user is a participant in the conversation
    $is_participant = ($item['user_id'] === $user_id);
    if (!$is_participant) {
        foreach ($messages as $msg) {
            if ($msg['sender_id'] == $user_id || $msg['receiver_id'] == $user_id) {
                $is_participant = true;
                break;
            }
        }
    }
    ?>
    
    <?php if ($is_participant && !empty($messages)): ?>
        <div class="card mt-4">
            <div class="card-header bg-light">
                <h3>Messages</h3>
            </div>
            <div class="card-body conversation-container">
               <?php foreach ($messages as $msg): ?>
    <div class="d-flex <?= $msg['sender_id'] == $user_id ? 'justify-content-end' : 'justify-content-start' ?>">
        <div class="message-bubble <?= $msg['sender_id'] == $user_id ? 'message-out' : 'message-in' ?>">
            <div class="d-flex justify-content-between">
                <strong>
                    <?= $msg['sender_id'] == $user_id ? 'You' : safe_html($msg['sender_name']) ?>
                </strong>
                <small class="text-muted ms-2">
                    <?= format_date($msg['created_at']) ?>
                </small>
            </div>
            <p class="mb-0 mt-2"><?= nl2br(safe_html($msg['content'])) ?></p>
        </div>
    </div>
<?php endforeach; ?>
                          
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
    <?php endif; ?>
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

    .main-item-image {
    cursor: pointer;
    transition: transform 0.3s ease;
}

.main-item-image.zoomed {
    transform: scale(1.8);
    z-index: 100;
    position: relative;
    box-shadow: 0 0 20px rgba(0,0,0,0.3);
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

<!-- Add to item_details.php -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    const mainImage = document.querySelector('.main-item-image');
    if (mainImage) {
        mainImage.addEventListener('click', function() {
            this.classList.toggle('zoomed');
        });
    }
});
</script>


<?php  require_once __DIR__ . '/../includes/footer.php';
?>