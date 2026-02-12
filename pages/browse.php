<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/function.php';

if (!is_logged_in()) {
    header("Location: " . BASE_URL . "login");
    exit;
}

$user_id = (int)$_SESSION['user_id'];
$unread_count = get_unread_message_count($pdo, $user_id);

// Get categories
$categories = [
     'Electronics',
    'Accessories', 
    'Documents',
    'Clothing' ,
    'Bags',
    'Other'
];
$stmt = $pdo->query("SELECT id, name FROM categories");
$categories = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Handle search parameters - FIXED: Use GET instead of undefined variables
$search_query = $_GET['search'] ?? '';
$category_filter = $_GET['category'] ?? '';
$item_type_filter = $_GET['type'] ?? '';

// Build the search query
$sql = "SELECT i.*, c.name AS category_name, u.username 
        FROM items i 
        LEFT JOIN categories c ON i.category_id = c.id
        JOIN users u ON i.user_id = u.id
        WHERE 1=1";
$params = [];

if (!empty($search_query)) {
    $sql .= " AND (i.title LIKE :search OR i.description LIKE :search)";
    $params[':search'] = "%$search_query%";
}

if (!empty($category_filter)) {
    $sql .= " AND c.name = :category";
    $params[':category'] = $category_filter;
}

if (!empty($item_type_filter)) {
    $sql .= " AND i.type = :item_type";
    $params[':item_type'] = $item_type_filter;
}

$sql .= " ORDER BY i.created_at DESC";

// Execute the query
if (!empty($params)) {
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $items = $stmt->fetchAll();
} else {
    // If no filters, get all items
    $stmt = $pdo->query("SELECT i.*, c.name AS category_name, u.username 
                         FROM items i 
                         LEFT JOIN categories c ON i.category_id = c.id
                         JOIN users u ON i.user_id = u.id
                         ORDER BY i.created_at DESC");
    $items = $stmt->fetchAll();
}

require_once __DIR__ . '/../includes/header.php';
?>

<div class="container py-4">
    <h2 class="mb-4">Browse Items</h2>
    
    <!-- Search and Filter Form - FIXED: action to current page -->
    <div class="card mb-4">
        <div class="card-body">
            <form method="GET" action="<?= BASE_URL ?>browse">
                <div class="row g-3">
                    <div class="col-md-4">
                        <label for="search" class="form-label">Search Items</label>
                        <input type="text" class="form-control" id="search" name="search" 
                               value="<?= safe_html($search_query) ?>" 
                               placeholder="Enter keywords...">
                    </div>
                    
                    <div class="col-md-3">
                        <label for="category" class="form-label">Category</label>
                        <select class="form-select" id="category" name="category">
                            <option value="">All Categories</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?= safe_html($cat['name']) ?>" 
                                    <?= $category_filter === $cat['name'] ? 'selected' : '' ?>>
                                    <?= safe_html($cat['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="col-md-3">
                        <label for="type" class="form-label">Item Type</label>
                        <select class="form-select" id="type" name="type">
                            <option value="">All Types</option>
                            <option value="lost" <?= $item_type_filter === 'lost' ? 'selected' : '' ?>>Lost Items</option>
                            <option value="found" <?= $item_type_filter === 'found' ? 'selected' : '' ?>>Found Items</option>
                        </select>
                    </div>
                    
                    <div class="col-md-2 d-flex align-items-end">
                        <button type="submit" class="btn btn-primary w-100">Search</button>
                    </div>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Search Results -->
    <?php if (empty($items)): ?>
        <div class="alert alert-info">No items found matching your search criteria.</div>
    <?php else: ?>
        <div class="row">
            <?php foreach ($items as $item): ?>
                <div class="col-md-6 mb-4">
                    <div class="card h-100">
                        <?php if ($item['image_path']): ?>
                            <img src="<?= BASE_URL . safe_html($item['image_path']) ?>" 
                                 class="card-img-top" 
                                 alt="<?= safe_html($item['title']) ?>" 
                                 style="height: 200px; object-fit: cover;">
                        <?php endif; ?>
                        <div class="card-body">
                            <h5 class="card-title"><?= safe_html($item['title']) ?></h5>
                            <p class="card-text"><?= safe_html($item['description']) ?></p>
                            <div class="d-flex justify-content-between">
                                <span class="badge bg-<?= $item['type'] === 'lost' ? 'danger' : 'success' ?>">
                                    <?= ucfirst($item['type']) ?>
                                </span>
                                <span class="text-muted"><?= format_date($item['created_at']) ?></span>
                            </div>
                            <div class="mt-2">
                                <span class="badge bg-secondary"><?= safe_html($item['category_name']) ?></span>
                                <span class="text-muted ms-2">by <?= safe_html($item['username']) ?></span>
                            </div>
                        </div>
                        <div class="card-footer">
                            <a href="<?= BASE_URL ?>item_details?id=<?= $item['id'] ?>" class="btn btn-sm btn-outline-primary">
                                View Details
                            </a>
                            <?php if (isset($_SESSION['user_id']) && $item['user_id'] != $_SESSION['user_id']): ?>
                                <a href="<?= BASE_URL ?>conversation?item_id=<?= $item['id'] ?>&user_id=<?= $item['user_id'] ?>" 
                                   class="btn btn-sm btn-outline-success">
                                    <i class="fas fa-envelope"></i> Message Owner
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?php 
require_once __DIR__ . '/../includes/footer.php'; 
?>