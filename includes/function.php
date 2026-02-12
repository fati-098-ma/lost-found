<?php
/**
 * Escape HTML output safely
 */
function safe_html($text) {
    return htmlspecialchars($text ?? '', ENT_QUOTES, 'UTF-8');
}

/**
 * Check if user is logged in
 */
function is_logged_in() {
    return isset($_SESSION['user_id']);
}

/**
 * Redirect to specified URL
 */
function redirect($url) {
    header("Location: $url");
    exit();
}

/**
 * Get unread message count
 */
function get_unread_message_count(PDO $pdo, int $user_id): int {
    try {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM messages WHERE receiver_id = :user_id AND is_read = 0");
        $stmt->bindParam(':user_id', $user_id, PDO::PARAM_INT);
        $stmt->execute();
        return (int)$stmt->fetchColumn();
    } catch (PDOException $e) {
        error_log("Error getting message count: " . $e->getMessage());
        return 0;
    }
}

/**
 * helper function
 */
function is_conversation_participant($item_id, $user_id, $pdo) {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM messages 
                          WHERE item_id = ? 
                          AND (sender_id = ? OR receiver_id = ?)");
    $stmt->execute([$item_id, $user_id, $user_id]);
    return $stmt->fetchColumn() > 0;
}

/**
 * Format date consistently
 */
function format_date(?string $date): string {
    if (empty($date) || $date === '0000-00-00 00:00:00' || $date === null) {
        return 'N/A';
    }
    return date('M j, Y g:i a', strtotime($date));
}
function csrf_field() {
    return '<input type="hidden" name="csrf_token" value="'. $_SESSION['csrf_token'] .'">';
}