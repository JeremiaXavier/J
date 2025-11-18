<?php
// index.php - Main Application File
require_once 'config.php';

// Handle Login
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {
    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';

    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password_hash'])) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        redirect('index.php');
    } else {
        $error = "Invalid email or password";
    }
}

// Handle Registration
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['register'])) {
    $username = $_POST['username'] ?? '';
    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';
    $display_name = $_POST['display_name'] ?? '';

    if (strlen($username) < 3 || strlen($password) < 6) {
        $error = "Username must be at least 3 characters and password at least 6 characters";
    } else {
        try {
            $stmt = $pdo->prepare("
                INSERT INTO users (username, email, password_hash, display_name) 
                VALUES (?, ?, ?, ?)
            ");
            $stmt->execute([
                $username,
                $email,
                password_hash($password, PASSWORD_DEFAULT),
                $display_name
            ]);

            $_SESSION['user_id'] = $pdo->lastInsertId();
            $_SESSION['username'] = $username;
            redirect('index.php');
        } catch (PDOException $e) {
            if ($e->getCode() == 23000) {
                $error = "Username or email already exists";
            } else {
                $error = "Registration failed. Please try again.";
            }
        }
    }
}

// Handle Logout
if (isset($_GET['logout'])) {
    session_destroy();
    redirect('index.php');
}

// Check if user is logged in
if (!isLoggedIn()) {
    include 'login.php';
    exit();
}

// Get current user info
$currentUser = getUserById($pdo, getCurrentUserId());

// Determine which page to show
$page = $_GET['page'] ?? 'home';
$profileUsername = $_GET['user'] ?? null;

?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo e(SITE_NAME); ?> - Connect with the world</title>
    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body {
            font-size: 15px;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
        }

        .btn-icon {
            transition: all 0.2s;
            cursor: pointer;
        }

        .btn-icon:hover {
            background-color: rgba(29, 155, 240, 0.1);
        }

        .btn-icon.liked:hover {
            background-color: rgba(249, 24, 128, 0.1);
        }

        .btn-icon.reposted:hover {
            background-color: rgba(0, 186, 124, 0.1);
        }

        .verified-badge {
            display: inline-block;
            width: 18px;
            height: 18px;
        }

        .nav-link:hover .nav-icon {
            transform: scale(1.1);
        }

        .nav-icon {
            transition: transform 0.2s;
        }

        @media (max-width: 768px) {
            .desktop-sidebar {
                display: none;
            }

            .mobile-nav {
                display: flex;
            }

            .right-sidebar {
                display: none;
            }

            body {
                font-size: 14px;
            }
        }

        @media (min-width: 769px) {
            .mobile-nav {
                display: none;
            }
        }

        .search-input:focus {
            width: 100%;
        }

        .notification-badge {
            animation: pulse 2s cubic-bezier(0.4, 0, 0.6, 1) infinite;
        }

        @keyframes pulse {

            0%,
            100% {
                opacity: 1;
            }

            50% {
                opacity: .5;
            }
        }

        .gradient-bg {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }
    </style>
</head>

<body class="bg-gray-50 text-gray-900">
    <div class="max-w-7xl mx-auto">
        <div class="flex">

            <!-- Left Sidebar - Desktop -->
            <div
                class="desktop-sidebar w-20 lg:w-72 sticky top-0 h-screen border-r border-gray-200 bg-white py-4 px-2 lg:px-4">
                <div class="flex items-center gap-2 mb-8 px-2">
                    <div
                        class="w-10 h-10 rounded-xl flex items-center justify-center">
                        <span class="text-dark font-bold text-4xl">𝕁</span>
                    </div>
                    <span
                        class="hidden md:block text-2xl font-bold bg-gradient-to-r from-blue-500 to-purple-600 bg-clip-text text-transparent"></span>
                </div>

                <nav class="space-y-2 mb-8">
                    <a href="?page=home"
                        class="nav-link flex items-center gap-4 px-4 py-3 rounded-xl hover:bg-gray-100 transition <?php echo $page === 'home' ? 'bg-blue-50 text-blue-600 font-semibold' : 'text-gray-700'; ?>">
                        <i class="fas fa-home nav-icon text-xl w-6"></i>
                        <span class="hidden md:block">Home</span>
                    </a>

                    <a href="?page=explore"
                        class="nav-link flex items-center gap-4 px-4 py-3 rounded-xl hover:bg-gray-100 transition <?php echo $page === 'explore' ? 'bg-blue-50 text-blue-600 font-semibold' : 'text-gray-700'; ?>">
                        <i class="fas fa-compass nav-icon text-xl w-6"></i>
                        <span class="hidden md:block">Explore</span>
                    </a>

                    <a href="?page=notifications"
                        class="nav-link flex items-center gap-4 px-4 py-3 rounded-xl hover:bg-gray-100 transition relative <?php echo $page === 'notifications' ? 'bg-blue-50 text-blue-600 font-semibold' : 'text-gray-700'; ?>">
                        <i class="fas fa-bell nav-icon text-xl w-6"></i>
                        <span class="hidden md:block">Notifications</span>
                        <span class="notification-badge absolute top-2 left-8 w-2 h-2 bg-red-500 rounded-full"></span>
                    </a>

                    <a href="?page=messages"
                        class="nav-link flex items-center gap-4 px-4 py-3 rounded-xl hover:bg-gray-100 transition <?php echo $page === 'messages' ? 'bg-blue-50 text-blue-600 font-semibold' : 'text-gray-700'; ?>">
                        <i class="fas fa-envelope nav-icon text-xl w-6"></i>
                        <span class="hidden md:block">Messages</span>
                    </a>

                    <a href="?page=bookmarks"
                        class="nav-link flex items-center gap-4 px-4 py-3 rounded-xl hover:bg-gray-100 transition <?php echo $page === 'bookmarks' ? 'bg-blue-50 text-blue-600 font-semibold' : 'text-gray-700'; ?>">
                        <i class="fas fa-bookmark nav-icon text-xl w-6"></i>
                        <span class="hidden md:block">Bookmarks</span>
                    </a>

                    <a href="?page=profile&user=<?php echo e($currentUser['username']); ?>"
                        class="nav-link flex items-center gap-4 px-4 py-3 rounded-xl hover:bg-gray-100 transition <?php echo $page === 'profile' && $profileUsername === $currentUser['username'] ? 'bg-blue-50 text-blue-600 font-semibold' : 'text-gray-700'; ?>">
                        <i class="fas fa-user nav-icon text-xl w-6"></i>
                        <span class="hidden md:block">Profile</span>
                    </a>

                    <button onclick="openSearchModal()"
                        class="nav-link w-full flex items-center gap-4 px-4 py-3 rounded-xl hover:bg-gray-100 transition text-gray-700">
                        <i class="fas fa-search nav-icon text-xl w-6"></i>
                        <span class="hidden md:block">Search</span>
                    </button>
                    <button onclick="openPostModal()"
                        class="w-full gradient-bg text-white font-bold py-3 rounded-xl transition hover:shadow-lg transform hover:scale-105">
                        <span class="hidden md:block">Create Post</span>
                        <i class="md:hidden fas fa-plus"></i>
                    </button>
                </nav>



                <!-- User Menu -->
                <!-- <div
                    class="hidden md:block mt-auto pt-4 border-t border-gray-200 absolute bottom-4 left-0 right-0 px-4">
                    <a href="?page=profile&user=<?php echo e($currentUser['username']); ?>"
                        class="flex items-center gap-3 p-3 rounded-xl hover:bg-gray-100 transition">
                        <img src="<?php echo e($currentUser['profile_image']); ?>"
                            class="w-10 h-10 rounded-full object-cover border-2 border-blue-500" alt="Profile">
                        <div class="flex-1 min-w-0">
                            <div class="font-semibold text-sm truncate"><?php echo e($currentUser['display_name']); ?>
                            </div>
                            <div class="text-gray-500 text-xs truncate">@<?php echo e($currentUser['username']); ?>
                            </div>
                        </div>
                        <a href="?logout" class="text-gray-400 hover:text-red-500">
                            <i class="fas fa-sign-out-alt"></i>
                        </a>
                    </a>
                </div> -->
            </div>

            <!-- Main Content -->
            <div class="flex-1 border-r border-gray-200 bg-white min-h-screen max-w-2xl">
                <?php
                if ($page === 'home') {
                    include 'home.php';
                } elseif ($page === 'profile' && $profileUsername) {
                    include 'profile.php';
                } elseif ($page === 'edit_profile') {
                    include 'edit_profile.php';
                } elseif ($page === 'explore') {
                    include 'explore.php';
                } elseif ($page === 'notifications') {
                    echo '<div class="p-8 text-center text-gray-500"><i class="fas fa-bell text-4xl mb-3"></i><p>Notifications coming soon!</p></div>';
                } elseif ($page === 'messages') {
                    echo '<div class="p-8 text-center text-gray-500"><i class="fas fa-envelope text-4xl mb-3"></i><p>Messages coming soon!</p></div>';
                } elseif ($page === 'bookmarks') {
                    echo '<div class="p-8 text-center text-gray-500"><i class="fas fa-bookmark text-4xl mb-3"></i><p>Bookmarks coming soon!</p></div>';
                }
                ?>
            </div>

            <!-- Right Sidebar - Desktop -->
            <div class="right-sidebar hidden md:block w-80 py-4 px-4 bg-gray-50">
                <!-- Trending Section -->
                <div class="bg-white rounded-2xl overflow-hidden shadow-sm mb-4">
                    <div class="p-4 border-b border-gray-100">
                        <h2 class="text-lg font-bold flex items-center gap-2">
                            <i class="fas fa-fire text-orange-500"></i>
                            Trends for you
                        </h2>
                    </div>
                    <div id="trending-list" class="divide-y divide-gray-100">
                        <!-- Trending items will be loaded here -->
                    </div>
                </div>

                <!-- Who to Follow -->
                <div class="bg-white rounded-2xl overflow-hidden shadow-sm">
                    <div class="p-4 border-b border-gray-100">
                        <h2 class="text-lg font-bold flex items-center gap-2">
                            <i class="fas fa-user-plus text-blue-500"></i>
                            Who to follow
                        </h2>
                    </div>
                    <div id="suggestions-list"></div>
                    <a href="?page=explore" class="block p-3 text-blue-500 hover:bg-gray-50 text-sm font-medium">
                        Show more
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Mobile Bottom Navigation -->
    <div class="mobile-nav w-full fixed bottom-0 left-0 right-0 bg-white border-t border-gray-200 px-2 py-2 z-50 shadow-lg">
        <div class="flex justify-around items-center w-full mx-auto">
            <a href="?page=home" class="p-3 <?php echo $page === 'home' ? 'text-blue-500' : 'text-gray-600'; ?>">
                <i class="fas fa-home text-xl"></i>
            </a>
            <a href="?page=explore" class="p-3 <?php echo $page === 'explore' ? 'text-blue-500' : 'text-gray-600'; ?>">
                <i class="fas fa-compass text-xl"></i>
            </a>
            <button onclick="openPostModal()"
                class="bg-gradient-to-br from-blue-500 to-purple-600 text-white rounded-full p-4 -mt-6 shadow-lg">
                <i class="fas fa-plus text-lg"></i>
            </button>
            <a href="?page=notifications"
                class="p-3 relative <?php echo $page === 'notifications' ? 'text-blue-500' : 'text-gray-600'; ?>">
                <i class="fas fa-bell text-xl"></i>
                <span class="notification-badge absolute top-2 right-2 w-2 h-2 bg-red-500 rounded-full"></span>
            </a>
            <a href="?page=profile&user=<?php echo e($currentUser['username']); ?>"
                class="p-3 <?php echo $page === 'profile' ? 'text-blue-500' : 'text-gray-600'; ?>">
                <i class="fas fa-user text-xl"></i>
            </a>
        </div>
    </div>

    <!-- Search Modal -->
    <div id="searchModal"
        class="hidden fixed inset-0 bg-black bg-opacity-50 z-50 flex items-start justify-center pt-12 px-4">
        <div class="bg-white rounded-2xl w-full max-w-2xl border border-gray-200 shadow-2xl">
            <div class="p-4 border-b border-gray-200">
                <div class="flex items-center gap-3">
                    <button onclick="closeSearchModal()" class="text-gray-400 hover:text-gray-600">
                        <i class="fas fa-arrow-left"></i>
                    </button>
                    <div class="flex-1 relative">
                        <i class="fas fa-search absolute left-4 top-3.5 text-gray-400"></i>
                        <input type="text" id="searchInput" placeholder="Search users..."
                            class="w-full pl-12 pr-4 py-3 bg-gray-100 rounded-full outline-none focus:bg-gray-200 transition"
                            oninput="searchUsers(this.value)">
                    </div>
                </div>
            </div>
            <div id="searchResults" class="max-h-96 overflow-y-auto">
                <div class="p-8 text-center text-gray-500">
                    <i class="fas fa-search text-4xl mb-3"></i>
                    <p>Try searching for people, topics, or keywords</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Post Modal -->
    <div id="postModal"
        class="hidden fixed inset-0 bg-black bg-opacity-50 z-50 flex items-start justify-center pt-12 px-4">
        <div class="bg-white rounded-2xl w-full max-w-xl border border-gray-200 shadow-2xl">
            <div class="flex items-center justify-between p-4 border-b border-gray-200">
                <button onclick="closePostModal()" class="text-gray-400 hover:text-gray-600">
                    <i class="fas fa-times text-xl"></i>
                </button>
                <div class="font-bold text-lg">Create Post</div>
                <button onclick="createPost()"
                    class="bg-blue-500 hover:bg-blue-600 text-white font-bold py-2 px-6 rounded-full text-sm transition">
                    Post
                </button>
            </div>
            <div class="p-4">
                <div class="flex gap-3">
                    <img src="<?php echo e($currentUser['profile_image']); ?>"
                        class="w-12 h-12 rounded-full object-cover" alt="Avatar">
                    <div class="flex-1">
                        <textarea id="modalPostContent"
                            class="w-full bg-transparent border-none text-base resize-none outline-none min-h-32 placeholder-gray-500"
                            placeholder="What's happening?"></textarea>
                        <div class="flex items-center gap-2 mt-3 text-blue-500">
                            <button class="p-2 hover:bg-blue-50 rounded-full transition">
                                <i class="fas fa-image"></i>
                            </button>
                            <button class="p-2 hover:bg-blue-50 rounded-full transition">
                                <i class="fas fa-gif"></i>
                            </button>
                            <button class="p-2 hover:bg-blue-50 rounded-full transition">
                                <i class="fas fa-poll"></i>
                            </button>
                            <button class="p-2 hover:bg-blue-50 rounded-full transition">
                                <i class="fas fa-smile"></i>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="app.js"></script>
    <script>
        // Load trending topics
        function loadTrending() {
            const trendingList = document.getElementById('trending-list');
            if (!trendingList) return;

            const trends = [
                { topic: '#JSocial', posts: '2.5K' },
                { topic: '#WebDevelopment', posts: '1.8K' },
                { topic: '#Programming', posts: '3.2K' },
                { topic: '#SocialMedia', posts: '1.5K' }
            ];

            trendingList.innerHTML = trends.map((trend, index) => `
                <div class="p-3 hover:bg-gray-50 transition cursor-pointer">
                    <div class="text-xs text-gray-500">${index + 1} · Trending</div>
                    <div class="font-bold">${trend.topic}</div>
                    <div class="text-xs text-gray-500">${trend.posts} posts</div>
                </div>
            `).join('');
        }

        document.addEventListener('DOMContentLoaded', loadTrending);
    </script>
</body>

</html>