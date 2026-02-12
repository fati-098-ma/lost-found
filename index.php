
<?php
// index.php
require_once __DIR__ . '/includes/config.php';

// Get requested URL
$request = $_GET['url'] ?? '';

// Simple routing
switch ($request) {
    case 'dashboard':
        require ROOT_PATH . '/pages/dashboard.php';
        break;
    case 'browse':
        require ROOT_PATH . '/pages/browse.php';
        break;
    case 'report':
        require ROOT_PATH . '/pages/report.php';
        break;
    case 'profile':
        require ROOT_PATH . '/pages/profile.php';
        break;
    case 'login':
        require ROOT_PATH . '/pages/auth/login.php';
        break;
    case 'register':
        require ROOT_PATH . '/pages/auth/register.php';
        break;
    case 'logout':
        require ROOT_PATH . '/system/logout.php';
        break;
    case 'item_details':
        require ROOT_PATH . '/pages/item_details.php';
        break;
    case 'conversation':
        require ROOT_PATH . '/pages/conversation.php';
        break;
    case 'message':
        require ROOT_PATH . '/pages/message.php';
        break;
    case 'lost_items':
        require ROOT_PATH . '/pages/lost_items.php';
        break;
    case 'found_items':
        require ROOT_PATH . '/pages/found_items.php';
        break;
  

        default:
    // Show homepage - this comment is safe inside PHP tags
    if (!is_logged_in()) {
        header("Location: " . BASE_URL . "login");
        exit;
    }
    
    require_once __DIR__ . '/includes/header.php';
    ?>
    <div class="jumbotron text-center">
        <h1 class="display-4">Student Lost & Found Portal</h1>
        <p class="lead">Report lost items or found items on campus</p>
        <hr class="my-4">
        <p>Connect with fellow students to recover your lost belongings</p>
        <div class="mt-4">
            <a href="<?= BASE_URL ?>lost_items" class="btn btn-danger btn-lg mr-3">View Lost Items</a>
            <a href="<?= BASE_URL ?>found_items" class="btn btn-success btn-lg">View Found Items</a>
        </div>
    </div>
        <div class="row mt-5">
            <div class="col-md-4">
                <div class="card">
                    <div class="card-body">
                        <h5 class="card-title">Report Lost Item</h5>
                        <p class="card-text">Lost something on campus? Report it here to increase your chances of finding it.</p>
                        <a href="<?= BASE_URL ?>report?type=lost" class="btn btn-outline-danger">Report Lost Item</a>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card">
                    <div class="card-body">
                        <h5 class="card-title">Report Found Item</h5>
                        <p class="card-text">Found something that doesn't belong to you? Help return it to its owner.</p>
                        <a href="<?= BASE_URL ?>report?type=found" class="btn btn-outline-success">Report Found Item</a>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card">
                    <div class="card-body">
                        <h5 class="card-title">Recent Items</h5>
                        <ul class="list-group">
                            <?php
                             $stmt = $pdo->query("SELECT id, title, type FROM items ORDER BY created_at DESC LIMIT 3");
                            $recent_items = $stmt->fetchAll();
                          
                            
                            foreach ($recent_items as $item): ?>
                                <li class="list-group-item">
                                    <a href="<?= BASE_URL ?>item_details?id=<?= $item['id'] ?>">
                                        <?= safe_html($item['title']) ?>
                                    </a>
                                    <span class="badge bg-<?= $item['type'] == 'lost' ? 'danger' : 'success' ?> float-end">
                                        <?= ucfirst($item['type']) ?>
                                    </span>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
        <?php
        require_once __DIR__ . '/includes/footer.php'; 

        break;
}