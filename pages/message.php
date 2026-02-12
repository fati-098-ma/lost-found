<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/function.php';

if (!is_logged_in()) {
    header("Location: " . BASE_URL . "login");
    exit;
}

$user_id = (int)$_SESSION['user_id'];
$unread_count = get_unread_message_count($pdo, $user_id);

// Get distinct conversations
$sql = "SELECT 
    DISTINCT i.id AS item_id, 
    i.title AS item_title,
    CASE 
        WHEN m.sender_id = :user_id THEN m.receiver_id
        ELSE m.sender_id
    END AS other_user_id,
    u.username AS other_username,
    MAX(m.created_at) AS last_message_time,
    SUM(CASE WHEN m.is_read = 0 AND m.receiver_id = :user_id THEN 1 ELSE 0 END) AS unread_count
    FROM messages m
    JOIN items i ON m.item_id = i.id
    JOIN users u ON (CASE 
        WHEN m.sender_id = :user_id THEN m.receiver_id
        ELSE m.sender_id
    END) = u.id
    WHERE :user_id IN (m.sender_id, m.receiver_id)
    GROUP BY i.id, other_user_id
    ORDER BY last_message_time DESC";

// Execute the query
$stmt = $pdo->prepare($sql);
$stmt->execute([':user_id' => $user_id]);
$conversations = $stmt->fetchAll();

require_once __DIR__ . '/../includes/header.php';

?>

<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2>Your Conversations</h2>
        <?php if (!empty($conversations)): ?>
            <span class="badge bg-primary">
                <?= count($conversations) ?> conversations
            </span>
        <?php endif; ?>
    </div>
    
    <?php if (empty($conversations)): ?>
        <div class="alert alert-info">
            You don't have any active conversations yet.
        </div>
    <?php else: ?>
        <div class="card">
            <div class="card-body">
                <div class="list-group">
                    <?php foreach ($conversations as $conversation): ?>
                        <?php
                        // Build proper link with BASE_URL
                        $link = BASE_URL . "conversation?item_id={$conversation['item_id']}&user_id={$conversation['other_user_id']}";
                        ?>
                        <a href="<?= $link ?>" 
                           class="list-group-item list-group-item-action d-flex justify-content-between align-items-center">
                            <div>
                                <h5 class="mb-1"><?= safe_html($conversation['item_title']) ?></h5>
                                <small class="text-muted">With <?= safe_html($conversation['other_username']) ?></small>
                            </div>
                            <div class="text-end">
                                <small class="text-muted"><?= format_date($conversation['last_message_time']) ?></small>
                                <?php if ($conversation['unread_count'] > 0): ?>
                                    <span class="badge bg-danger ms-2"><?= $conversation['unread_count'] ?></span>
                                <?php endif; ?>
                            </div>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php  require_once __DIR__ . '/../includes/footer.php';
?>