<?php
// ajax_actions.php - Handle all AJAX requests
require_once 'config.php';

header('Content-Type: application/json');

// Check if user is logged in
if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'error' => 'Not authenticated']);
    exit();
}

$action = $_REQUEST['action'] ?? '';
$currentUserId = getCurrentUserId();

try {
    switch ($action) {
        case 'create_post':
            $content = trim($_POST['content'] ?? '');
            
            if (empty($content)) {
                echo json_encode(['success' => false, 'error' => 'Content is required']);
                exit();
            }
            
            $stmt = $pdo->prepare("INSERT INTO posts (user_id, content) VALUES (?, ?)");
            $stmt->execute([$currentUserId, $content]);
            
            echo json_encode(['success' => true, 'post_id' => $pdo->lastInsertId()]);
            break;
            
        case 'get_feed':
            // Get posts from followed users and own posts, plus reposts
            $stmt = $pdo->prepare("
                (SELECT 
                    p.id, p.content, p.created_at,
                    u.id as user_id, u.username, u.display_name, u.profile_image, u.is_verified,
                    (SELECT COUNT(*) FROM likes WHERE post_id = p.id) as like_count,
                    (SELECT COUNT(*) FROM comments WHERE post_id = p.id) as comment_count,
                    (SELECT COUNT(*) FROM reposts WHERE post_id = p.id) as repost_count,
                    (SELECT id FROM likes WHERE user_id = ? AND post_id = p.id) as is_liked,
                    (SELECT id FROM reposts WHERE user_id = ? AND post_id = p.id) as is_reposted,
                    NULL as reposter_name,
                    0 as is_repost
                FROM posts p
                JOIN users u ON p.user_id = u.id
                WHERE p.user_id = ? 
                   OR p.user_id IN (
                       SELECT following_id FROM followers 
                       WHERE follower_id = ? AND status = 'accepted'
                   ))
                UNION
                (SELECT 
                    p.id, p.content, r.created_at,
                    u.id as user_id, u.username, u.display_name, u.profile_image, u.is_verified,
                    (SELECT COUNT(*) FROM likes WHERE post_id = p.id) as like_count,
                    (SELECT COUNT(*) FROM comments WHERE post_id = p.id) as comment_count,
                    (SELECT COUNT(*) FROM reposts WHERE post_id = p.id) as repost_count,
                    (SELECT id FROM likes WHERE user_id = ? AND post_id = p.id) as is_liked,
                    (SELECT id FROM reposts WHERE user_id = ? AND post_id = p.id) as is_reposted,
                    ru.display_name as reposter_name,
                    1 as is_repost
                FROM reposts r
                JOIN posts p ON r.post_id = p.id
                JOIN users u ON p.user_id = u.id
                JOIN users ru ON r.user_id = ru.id
                WHERE r.user_id IN (
                    SELECT following_id FROM followers 
                    WHERE follower_id = ? AND status = 'accepted'
                )
                OR r.user_id = ?)
                ORDER BY created_at DESC
                LIMIT 50
            ");
            $stmt->execute([
                $currentUserId, $currentUserId, $currentUserId, $currentUserId,
                $currentUserId, $currentUserId, $currentUserId, $currentUserId
            ]);
            
            $posts = $stmt->fetchAll();
            
            foreach ($posts as &$post) {
                $post['time_ago'] = timeAgo($post['created_at']);
                $post['is_liked'] = !empty($post['is_liked']);
                $post['is_reposted'] = !empty($post['is_reposted']);
            }
            
            echo json_encode(['success' => true, 'posts' => $posts]);
            break;
            
        case 'get_user_posts':
            $username = $_GET['username'] ?? '';
            
            $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ?");
            $stmt->execute([$username]);
            $user = $stmt->fetch();
            
            if (!$user) {
                echo json_encode(['success' => false, 'error' => 'User not found']);
                exit();
            }
            
            $stmt = $pdo->prepare("
                SELECT 
                    p.id, p.content, p.created_at,
                    u.id as user_id, u.username, u.display_name, u.profile_image, u.is_verified,
                    (SELECT COUNT(*) FROM likes WHERE post_id = p.id) as like_count,
                    (SELECT COUNT(*) FROM comments WHERE post_id = p.id) as comment_count,
                    (SELECT COUNT(*) FROM reposts WHERE post_id = p.id) as repost_count,
                    (SELECT id FROM likes WHERE user_id = ? AND post_id = p.id) as is_liked,
                    (SELECT id FROM reposts WHERE user_id = ? AND post_id = p.id) as is_reposted
                FROM posts p
                JOIN users u ON p.user_id = u.id
                WHERE p.user_id = ?
                ORDER BY p.created_at DESC
                LIMIT 50
            ");
            $stmt->execute([$currentUserId, $currentUserId, $user['id']]);
            
            $posts = $stmt->fetchAll();
            
            foreach ($posts as &$post) {
                $post['time_ago'] = timeAgo($post['created_at']);
                $post['is_liked'] = !empty($post['is_liked']);
                $post['is_reposted'] = !empty($post['is_reposted']);
            }
            
            echo json_encode(['success' => true, 'posts' => $posts]);
            break;
            
        case 'toggle_like':
            $postId = intval($_POST['post_id'] ?? 0);
            
            // Check if already liked
            $stmt = $pdo->prepare("SELECT id FROM likes WHERE user_id = ? AND post_id = ?");
            $stmt->execute([$currentUserId, $postId]);
            $like = $stmt->fetch();
            
            if ($like) {
                // Unlike
                $stmt = $pdo->prepare("DELETE FROM likes WHERE id = ?");
                $stmt->execute([$like['id']]);
                $liked = false;
            } else {
                // Like
                $stmt = $pdo->prepare("INSERT INTO likes (user_id, post_id) VALUES (?, ?)");
                $stmt->execute([$currentUserId, $postId]);
                $liked = true;
            }
            
            // Get updated like count
            $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM likes WHERE post_id = ?");
            $stmt->execute([$postId]);
            $likeCount = $stmt->fetch()['count'];
            
            echo json_encode(['success' => true, 'liked' => $liked, 'like_count' => $likeCount]);
            break;
            
        case 'toggle_repost':
            $postId = intval($_POST['post_id'] ?? 0);
            
            // Check if already reposted
            $stmt = $pdo->prepare("SELECT id FROM reposts WHERE user_id = ? AND post_id = ?");
            $stmt->execute([$currentUserId, $postId]);
            $repost = $stmt->fetch();
            
            if ($repost) {
                // Remove repost
                $stmt = $pdo->prepare("DELETE FROM reposts WHERE id = ?");
                $stmt->execute([$repost['id']]);
                $reposted = false;
            } else {
                // Add repost
                $stmt = $pdo->prepare("INSERT INTO reposts (user_id, post_id) VALUES (?, ?)");
                $stmt->execute([$currentUserId, $postId]);
                $reposted = true;
            }
            
            // Get updated repost count
            $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM reposts WHERE post_id = ?");
            $stmt->execute([$postId]);
            $repostCount = $stmt->fetch()['count'];
            
            echo json_encode(['success' => true, 'reposted' => $reposted, 'repost_count' => $repostCount]);
            break;
            
        case 'add_comment':
            $postId = intval($_POST['post_id'] ?? 0);
            $content = trim($_POST['content'] ?? '');
            
            if (empty($content)) {
                echo json_encode(['success' => false, 'error' => 'Content is required']);
                exit();
            }
            
            $stmt = $pdo->prepare("INSERT INTO comments (post_id, user_id, content) VALUES (?, ?, ?)");
            $stmt->execute([$postId, $currentUserId, $content]);
            
            echo json_encode(['success' => true, 'comment_id' => $pdo->lastInsertId()]);
            break;
            
        case 'toggle_follow':
            $username = $_POST['username'] ?? '';
            
            // Get target user
            $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ?");
            $stmt->execute([$username]);
            $targetUser = $stmt->fetch();
            
            if (!$targetUser) {
                echo json_encode(['success' => false, 'error' => 'User not found']);
                exit();
            }
            
            // Check if already following or pending
            $stmt = $pdo->prepare("
                SELECT * FROM followers 
                WHERE follower_id = ? AND following_id = ?
            ");
            $stmt->execute([$currentUserId, $targetUser['id']]);
            $follow = $stmt->fetch();
            
            if ($follow) {
                // Unfollow or cancel request
                $stmt = $pdo->prepare("DELETE FROM followers WHERE id = ?");
                $stmt->execute([$follow['id']]);
                $action = 'unfollowed';
            } else {
                // Follow or send request
                $status = $targetUser['is_private'] ? 'pending' : 'accepted';
                $stmt = $pdo->prepare("
                    INSERT INTO followers (follower_id, following_id, status) 
                    VALUES (?, ?, ?)
                ");
                $stmt->execute([$currentUserId, $targetUser['id'], $status]);
                $action = $status === 'pending' ? 'requested' : 'followed';
            }
            
            echo json_encode(['success' => true, 'action' => $action]);
            break;
            
        case 'accept_follow_request':
            $followerId = intval($_POST['follower_id'] ?? 0);
            
            // Update status to accepted
            $stmt = $pdo->prepare("
                UPDATE followers 
                SET status = 'accepted' 
                WHERE follower_id = ? AND following_id = ? AND status = 'pending'
            ");
            $stmt->execute([$followerId, $currentUserId]);
            
            echo json_encode(['success' => true]);
            break;
            
        case 'reject_follow_request':
            $followerId = intval($_POST['follower_id'] ?? 0);
            
            // Delete the follow request
            $stmt = $pdo->prepare("
                DELETE FROM followers 
                WHERE follower_id = ? AND following_id = ? AND status = 'pending'
            ");
            $stmt->execute([$followerId, $currentUserId]);
            
            echo json_encode(['success' => true]);
            break;
            
        case 'get_suggestions':
            // Get users that current user is not following
            $stmt = $pdo->prepare("
                SELECT id, username, display_name, profile_image, is_verified
                FROM users
                WHERE id != ?
                AND id NOT IN (
                    SELECT following_id FROM followers 
                    WHERE follower_id = ?
                )
                ORDER BY RAND()
                LIMIT 3
            ");
            $stmt->execute([$currentUserId, $currentUserId]);
            
            $users = $stmt->fetchAll();
            
            echo json_encode(['success' => true, 'users' => $users]);
            break;
            
        case 'delete_post':
            $postId = intval($_POST['post_id'] ?? 0);
            
            // Check if post belongs to current user
            $stmt = $pdo->prepare("SELECT user_id FROM posts WHERE id = ?");
            $stmt->execute([$postId]);
            $post = $stmt->fetch();
            
            if (!$post) {
                echo json_encode(['success' => false, 'error' => 'Post not found']);
                exit();
            }
            
            if ($post['user_id'] != $currentUserId) {
                echo json_encode(['success' => false, 'error' => 'Unauthorized']);
                exit();
            }
            
            // Delete post (cascade will handle likes, comments, reposts)
            $stmt = $pdo->prepare("DELETE FROM posts WHERE id = ?");
            $stmt->execute([$postId]);
            
            echo json_encode(['success' => true]);
            break;
            
        case 'search_users':
            $query = $_GET['query'] ?? '';
            
            if (strlen($query) < 2) {
                echo json_encode(['success' => false, 'error' => 'Query too short']);
                exit();
            }
            
            $searchTerm = '%' . $query . '%';
            $stmt = $pdo->prepare("
                SELECT 
                    u.id, u.username, u.display_name, u.profile_image, u.bio, u.is_verified, u.is_private,
                    (SELECT COUNT(*) FROM followers WHERE following_id = u.id AND status = 'accepted') as followers_count,
                    (SELECT COUNT(*) FROM followers WHERE follower_id = u.id AND status = 'accepted') as following_count,
                    (SELECT status FROM followers WHERE follower_id = ? AND following_id = u.id) as follow_status
                FROM users u
                WHERE u.id != ?
                AND (u.username LIKE ? OR u.display_name LIKE ?)
                ORDER BY u.is_verified DESC, followers_count DESC
                LIMIT 20
            ");
            $stmt->execute([$currentUserId, $currentUserId, $searchTerm, $searchTerm]);
            
            $users = $stmt->fetchAll();
            
            foreach ($users as &$user) {
                $user['is_following'] = $user['follow_status'] === 'accepted';
                $user['is_pending'] = $user['follow_status'] === 'pending';
                unset($user['follow_status']);
            }
            
            echo json_encode(['success' => true, 'users' => $users]);
            break;
            
        case 'get_all_users':
            $stmt = $pdo->prepare("
                SELECT 
                    u.id, u.username, u.display_name, u.profile_image, u.bio, u.is_verified, u.is_private,
                    (SELECT COUNT(*) FROM followers WHERE following_id = u.id AND status = 'accepted') as followers_count,
                    (SELECT COUNT(*) FROM followers WHERE follower_id = u.id AND status = 'accepted') as following_count,
                    (SELECT status FROM followers WHERE follower_id = ? AND following_id = u.id) as follow_status
                FROM users u
                WHERE u.id != ?
                ORDER BY u.is_verified DESC, followers_count DESC
                LIMIT 50
            ");
            $stmt->execute([$currentUserId, $currentUserId]);
            
            $users = $stmt->fetchAll();
            
            foreach ($users as &$user) {
                $user['is_following'] = $user['follow_status'] === 'accepted';
                $user['is_pending'] = $user['follow_status'] === 'pending';
                unset($user['follow_status']);
            }
            
            echo json_encode(['success' => true, 'users' => $users]);
            break;
            
        case 'get_all_posts':
            // Get all posts for explore page
            $stmt = $pdo->prepare("
                SELECT 
                    p.id, p.content, p.created_at,
                    u.id as user_id, u.username, u.display_name, u.profile_image, u.is_verified,
                    (SELECT COUNT(*) FROM likes WHERE post_id = p.id) as like_count,
                    (SELECT COUNT(*) FROM comments WHERE post_id = p.id) as comment_count,
                    (SELECT COUNT(*) FROM reposts WHERE post_id = p.id) as repost_count,
                    (SELECT id FROM likes WHERE user_id = ? AND post_id = p.id) as is_liked,
                    (SELECT id FROM reposts WHERE user_id = ? AND post_id = p.id) as is_reposted
                FROM posts p
                JOIN users u ON p.user_id = u.id
                ORDER BY p.created_at DESC
                LIMIT 100
            ");
            $stmt->execute([$currentUserId, $currentUserId]);
            
            $posts = $stmt->fetchAll();
            
            foreach ($posts as &$post) {
                $post['time_ago'] = timeAgo($post['created_at']);
                $post['is_liked'] = !empty($post['is_liked']);
                $post['is_reposted'] = !empty($post['is_reposted']);
            }
            
            echo json_encode(['success' => true, 'posts' => $posts]);
            break;
            
        default:
            echo json_encode(['success' => false, 'error' => 'Invalid action']);
    }
    
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'error' => 'Database error: ' . $e->getMessage()]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
?>