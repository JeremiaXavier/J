<?php
// config.php - Database Configuration and Helper Functions

// Start session
session_start();

// Database Configuration
define('DB_HOST', 'localhost');
define('DB_NAME', 'jsocial');
define('DB_USER', 'root');
define('DB_PASS', 'toor');

// Site Configuration
define('SITE_NAME', 'JSocial');
define('BASE_URL', 'http://localhost/Jsocial/');

// Database Connection using PDO
try {
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false
        ]
    );
} catch (PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}

// Helper Functions

/**
 * Check if user is logged in
 */
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

/**
 * Get current user ID
 */
function getCurrentUserId() {
    return $_SESSION['user_id'] ?? null;
}

/**
 * Redirect to a page
 */
function redirect($page) {
    header("Location: " . $page);
    exit();
}

/**
 * Sanitize output for HTML display
 */
function e($string) {
    return htmlspecialchars($string, ENT_QUOTES, 'UTF-8');
}

/**
 * Format time ago
 */
function timeAgo($timestamp) {
    $time = strtotime($timestamp);
    $diff = time() - $time;
    
    if ($diff < 60) {
        return $diff . 's';
    } elseif ($diff < 3600) {
        return floor($diff / 60) . 'm';
    } elseif ($diff < 86400) {
        return floor($diff / 3600) . 'h';
    } elseif ($diff < 604800) {
        return floor($diff / 86400) . 'd';
    } else {
        return date('M j', $time);
    }
}

/**
 * Get user by ID
 */
function getUserById($pdo, $userId) {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$userId]);
    return $stmt->fetch();
}

/**
 * Check if user follows another user
 */
function isFollowing($pdo, $followerId, $followingId) {
    $stmt = $pdo->prepare("
        SELECT status FROM followers 
        WHERE follower_id = ? AND following_id = ? 
        AND status = 'accepted'
    ");
    $stmt->execute([$followerId, $followingId]);
    return $stmt->fetch() !== false;
}

/**
 * Check if follow request is pending
 */
function isFollowPending($pdo, $followerId, $followingId) {
    $stmt = $pdo->prepare("
        SELECT status FROM followers 
        WHERE follower_id = ? AND following_id = ? 
        AND status = 'pending'
    ");
    $stmt->execute([$followerId, $followingId]);
    return $stmt->fetch() !== false;
}

/**
 * Check if user can view profile (for private accounts)
 */
function canViewProfile($pdo, $viewerId, $profileId) {
    // User can always view their own profile
    if ($viewerId == $profileId) {
        return true;
    }
    
    // Get profile user
    $user = getUserById($pdo, $profileId);
    
    // If profile is public, anyone can view
    if (!$user['is_private']) {
        return true;
    }
    
    // If profile is private, check if viewer is following
    return isFollowing($pdo, $viewerId, $profileId);
}

/**
 * Get follower/following counts
 */
function getFollowCounts($pdo, $userId) {
    // Get followers count
    $stmt = $pdo->prepare("
        SELECT COUNT(*) as count FROM followers 
        WHERE following_id = ? AND status = 'accepted'
    ");
    $stmt->execute([$userId]);
    $followers = $stmt->fetch()['count'];
    
    // Get following count
    $stmt = $pdo->prepare("
        SELECT COUNT(*) as count FROM followers 
        WHERE follower_id = ? AND status = 'accepted'
    ");
    $stmt->execute([$userId]);
    $following = $stmt->fetch()['count'];
    
    return [
        'followers' => $followers,
        'following' => $following
    ];
}

/**
 * Get post with user info and engagement metrics
 */
function getPostWithDetails($pdo, $postId, $currentUserId = null) {
    $stmt = $pdo->prepare("
        SELECT 
            p.*,
            u.username,
            u.display_name,
            u.profile_image,
            u.is_verified,
            (SELECT COUNT(*) FROM likes WHERE post_id = p.id) as like_count,
            (SELECT COUNT(*) FROM comments WHERE post_id = p.id) as comment_count,
            (SELECT COUNT(*) FROM reposts WHERE post_id = p.id) as repost_count
        FROM posts p
        JOIN users u ON p.user_id = u.id
        WHERE p.id = ?
    ");
    $stmt->execute([$postId]);
    $post = $stmt->fetch();
    
    if ($post && $currentUserId) {
        // Check if current user liked the post
        $stmt = $pdo->prepare("
            SELECT id FROM likes 
            WHERE user_id = ? AND post_id = ?
        ");
        $stmt->execute([$currentUserId, $postId]);
        $post['is_liked'] = $stmt->fetch() !== false;
        
        // Check if current user reposted
        $stmt = $pdo->prepare("
            SELECT id FROM reposts 
            WHERE user_id = ? AND post_id = ?
        ");
        $stmt->execute([$currentUserId, $postId]);
        $post['is_reposted'] = $stmt->fetch() !== false;
    }
    
    return $post;
}
?>