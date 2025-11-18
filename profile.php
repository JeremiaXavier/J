<?php
// profile.php - User Profile Page
require_once 'config.php';

$currentUserId = getCurrentUserId();
$username = $_GET['user'] ?? '';

// Get profile user
$stmt = $pdo->prepare("SELECT * FROM users WHERE username = ?");
$stmt->execute([$username]);
$profileUser = $stmt->fetch();

if (!$profileUser) {
    echo '<div class="p-8 text-center text-gray-500">User not found</div>';
    exit();
}

$isOwnProfile = $currentUserId == $profileUser['id'];
$canView = canViewProfile($pdo, $currentUserId, $profileUser['id']);
$followCounts = getFollowCounts($pdo, $profileUser['id']);
$isFollowing = isFollowing($pdo, $currentUserId, $profileUser['id']);
$isPending = isFollowPending($pdo, $currentUserId, $profileUser['id']);
?>

<!-- Page Header -->
<div class="sticky top-0 bg-white bg-opacity-95 backdrop-blur-sm p-3 border-b border-gray-200 z-10">
    <div class="flex items-center gap-6">
        <a href="?page=home" class="hover:bg-gray-100 rounded-full p-1.5 transition">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
            </svg>
        </a>
        <div>
            <h1 class="text-lg font-bold leading-tight"><?php echo e($profileUser['display_name']); ?></h1>
            <div class="text-xs text-gray-500">
                <?php
                $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM posts WHERE user_id = ?");
                $stmt->execute([$profileUser['id']]);
                echo $stmt->fetch()['count'];
                ?> Posts
            </div>
        </div>
    </div>
</div>

<!-- Profile Header -->
<div class="relative">
    <img src="<?php echo e($profileUser['cover_image']); ?>" class="w-full h-32 md:h-48 object-cover bg-gray-200" alt="Cover">
    <div class="px-4 pb-3">
        <div class="flex justify-between items-start">
            <img src="<?php echo e($profileUser['profile_image']); ?>" 
                 class="w-20 h-20 md:w-28 md:h-28 rounded-full border-4 border-white -mt-10 md:-mt-14 bg-gray-200 object-cover" 
                 alt="Profile">
            
            <?php if ($isOwnProfile): ?>
                <a href="?page=edit_profile" class="mt-3 px-4 py-1.5 rounded-full font-bold border border-gray-300 hover:bg-gray-50 transition text-sm">
                    Edit profile
                </a>
            <?php else: ?>
                <button onclick="toggleFollow('<?php echo e($username); ?>', this)" 
                        class="follow-btn mt-3 px-4 py-1.5 rounded-full font-bold transition text-sm <?php echo $isFollowing ? 'bg-transparent border border-gray-300 hover:bg-red-50 hover:border-red-200 hover:text-red-600' : ($isPending ? 'bg-gray-200 text-gray-600 cursor-not-allowed' : 'bg-gray-900 text-white hover:bg-gray-800'); ?>">
                    <?php 
                    if ($isFollowing) {
                        echo 'Following';
                    } elseif ($isPending) {
                        echo 'Pending';
                    } else {
                        echo 'Follow';
                    }
                    ?>
                </button>
            <?php endif; ?>
        </div>
        
        <div class="mt-3">
            <div class="flex items-center gap-1">
                <h2 class="text-lg font-bold"><?php echo e($profileUser['display_name']); ?></h2>
                <?php if ($profileUser['is_verified']): ?>
                    <svg class="w-5 h-5 text-blue-500" fill="currentColor" viewBox="0 0 24 24">
                        <path d="M22.5 12.5c0-1.58-.875-2.95-2.148-3.6.154-.435.238-.905.238-1.4 0-2.21-1.71-3.998-3.818-3.998-.47 0-.92.084-1.336.25C14.818 2.415 13.51 1.5 12 1.5s-2.816.917-3.437 2.25c-.415-.165-.866-.25-1.336-.25-2.11 0-3.818 1.79-3.818 4 0 .494.083.964.237 1.4-1.272.65-2.147 2.018-2.147 3.6 0 1.495.782 2.798 1.942 3.486-.02.17-.032.34-.032.514 0 2.21 1.708 4 3.818 4 .47 0 .92-.086 1.335-.25.62 1.334 1.926 2.25 3.437 2.25 1.512 0 2.818-.916 3.437-2.25.415.163.865.248 1.336.248 2.11 0 3.818-1.79 3.818-4 0-.174-.012-.344-.033-.513 1.158-.687 1.943-1.99 1.943-3.484zm-6.616-3.334l-4.334 6.5c-.145.217-.382.334-.625.334-.143 0-.288-.04-.416-.126l-.115-.094-2.415-2.415c-.293-.293-.293-.768 0-1.06s.768-.294 1.06 0l1.77 1.767 3.825-5.74c.23-.345.696-.436 1.04-.207.346.23.44.696.21 1.04z"/>
                    </svg>
                <?php endif; ?>
                <?php if ($profileUser['is_private']): ?>
                    <svg class="w-4 h-4 text-gray-500" fill="currentColor" viewBox="0 0 24 24">
                        <path d="M12 2C9.243 2 7 4.243 7 7v3H6a2 2 0 00-2 2v8a2 2 0 002 2h12a2 2 0 002-2v-8a2 2 0 00-2-2h-1V7c0-2.757-2.243-5-5-5zM9 7c0-1.654 1.346-3 3-3s3 1.346 3 3v3H9V7z"/>
                    </svg>
                <?php endif; ?>
            </div>
            <div class="text-gray-500 text-sm">@<?php echo e($profileUser['username']); ?></div>
        </div>
        
        <?php if ($profileUser['bio']): ?>
            <div class="mt-2 text-sm"><?php echo e($profileUser['bio']); ?></div>
        <?php endif; ?>
        
        <div class="flex gap-4 mt-2 text-sm">
            <div>
                <span class="font-bold"><?php echo $followCounts['following']; ?></span>
                <span class="text-gray-500"> Following</span>
            </div>
            <div>
                <span class="font-bold"><?php echo $followCounts['followers']; ?></span>
                <span class="text-gray-500"> Followers</span>
            </div>
        </div>
        
        <?php if ($isPending): ?>
            <div class="mt-3 p-2.5 bg-gray-50 rounded-lg text-xs text-gray-600 border border-gray-200">
                <svg class="w-4 h-4 inline mr-1" fill="currentColor" viewBox="0 0 24 24">
                    <path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm1 15h-2v-2h2v2zm0-4h-2V7h2v6z"/>
                </svg>
                Follow request pending. This account is private.
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Profile Tabs -->
<div class="border-b border-gray-200 flex text-sm font-medium">
    <button class="flex-1 py-3 hover:bg-gray-50 transition border-b-2 border-blue-500 text-gray-900">
        Posts
    </button>
    <button class="flex-1 py-3 hover:bg-gray-50 transition border-b-2 border-transparent text-gray-500">
        Replies
    </button>
    <button class="flex-1 py-3 hover:bg-gray-50 transition border-b-2 border-transparent text-gray-500">
        Media
    </button>
    <button class="flex-1 py-3 hover:bg-gray-50 transition border-b-2 border-transparent text-gray-500">
        Likes
    </button>
</div>

<!-- Posts -->
<div id="profilePosts" class="mb-16 md:mb-0">
    <?php if (!$canView && $profileUser['is_private'] && !$isOwnProfile): ?>
        <div class="text-center py-16 text-gray-500">
            <div class="text-5xl mb-3">🔒</div>
            <p class="text-base font-bold">This account is private</p>
            <p class="mt-1 text-sm">Follow to see their posts</p>
        </div>
    <?php else: ?>
        <div class="text-center py-8 text-gray-500">
            <div class="animate-spin inline-block w-6 h-6 border-3 border-blue-500 border-t-transparent rounded-full"></div>
            <p class="mt-2 text-sm">Loading posts...</p>
        </div>
    <?php endif; ?>
</div>

<script>
<?php if ($canView || $isOwnProfile): ?>
document.addEventListener('DOMContentLoaded', function() {
    loadProfilePosts('<?php echo e($username); ?>');
});

function loadProfilePosts(username) {
    fetch(`ajax_actions.php?action=get_user_posts&username=${username}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                displayProfilePosts(data.posts);
            }
        })
        .catch(error => console.error('Error loading posts:', error));
}

function displayProfilePosts(posts) {
    const container = document.getElementById('profilePosts');
    
    if (posts.length === 0) {
        container.innerHTML = `
            <div class="text-center py-16 text-gray-500">
                <div class="text-5xl mb-3">📝</div>
                <p class="text-base font-bold">No posts yet</p>
            </div>
        `;
        return;
    }
    
    container.innerHTML = posts.map(post => createPostHTML(post)).join('');
}

function createPostHTML(post) {
    const verifiedBadge = post.is_verified == 1 ? `
        <svg class="w-4 h-4 text-blue-500 inline-block" fill="currentColor" viewBox="0 0 24 24">
            <path d="M22.5 12.5c0-1.58-.875-2.95-2.148-3.6.154-.435.238-.905.238-1.4 0-2.21-1.71-3.998-3.818-3.998-.47 0-.92.084-1.336.25C14.818 2.415 13.51 1.5 12 1.5s-2.816.917-3.437 2.25c-.415-.165-.866-.25-1.336-.25-2.11 0-3.818 1.79-3.818 4 0 .494.083.964.237 1.4-1.272.65-2.147 2.018-2.147 3.6 0 1.495.782 2.798 1.942 3.486-.02.17-.032.34-.032.514 0 2.21 1.708 4 3.818 4 .47 0 .92-.086 1.335-.25.62 1.334 1.926 2.25 3.437 2.25 1.512 0 2.818-.916 3.437-2.25.415.163.865.248 1.336.248 2.11 0 3.818-1.79 3.818-4 0-.174-.012-.344-.033-.513 1.158-.687 1.943-1.99 1.943-3.484zm-6.616-3.334l-4.334 6.5c-.145.217-.382.334-.625.334-.143 0-.288-.04-.416-.126l-.115-.094-2.415-2.415c-.293-.293-.293-.768 0-1.06s.768-.294 1.06 0l1.77 1.767 3.825-5.74c.23-.345.696-.436 1.04-.207.346.23.44.696.21 1.04z"/>
        </svg>
    ` : '';
    
    return `
        <div class="p-3 border-b border-gray-200 hover:bg-gray-50 transition">
            <div class="flex gap-2">
                <img src="${post.profile_image}" class="w-10 h-10 rounded-full object-cover bg-gray-200" alt="${post.display_name}">
                <div class="flex-1 min-w-0">
                    <div class="flex items-center gap-1 mb-0.5">
                        <span class="font-bold text-sm">${post.display_name}</span>
                        ${verifiedBadge}
                        <span class="text-gray-500 text-sm">@${post.username}</span>
                        <span class="text-gray-500 text-sm">·</span>
                        <span class="text-gray-500 text-xs">${post.time_ago}</span>
                    </div>
                    <div class="text-gray-900 text-sm mb-2 whitespace-pre-wrap break-words">${post.content}</div>
                    
                    <div class="flex justify-between max-w-md text-gray-500 text-xs">
                        <button class="flex items-center gap-1.5 hover:text-blue-500 transition group">
                            <div class="btn-icon rounded-full p-2 group-hover:bg-blue-50">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/>
                                </svg>
                            </div>
                            <span>${post.comment_count || ''}</span>
                        </button>
                        
                        <button onclick="toggleRepost(${post.id}, this)" class="flex items-center gap-1.5 hover:text-green-500 transition group ${post.is_reposted ? 'text-green-500' : ''}">
                            <div class="btn-icon reposted rounded-full p-2 group-hover:bg-green-50">
                                <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24">
                                    <path d="M4.5 3.88l4.432 4.14-1.364 1.46L5.5 7.55V16c0 1.1.896 2 2 2H13v2H7.5c-2.209 0-4-1.79-4-4V7.55L1.432 9.48.068 8.02 4.5 3.88zM16.5 6H11V4h5.5c2.209 0 4 1.79 4 4v8.45l2.068-1.93 1.364 1.46-4.432 4.14-4.432-4.14 1.364-1.46 2.068 1.93V8c0-1.1-.896-2-2-2z"/>
                                </svg>
                            </div>
                            <span>${post.repost_count || ''}</span>
                        </button>
                        
                        <button onclick="toggleLike(${post.id}, this)" class="flex items-center gap-1.5 hover:text-pink-500 transition group ${post.is_liked ? 'text-pink-500' : ''}">
                            <div class="btn-icon liked rounded-full p-2 group-hover:bg-pink-50">
                                <svg class="w-4 h-4" fill="${post.is_liked ? 'currentColor' : 'none'}" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"/>
                                </svg>
                            </div>
                            <span>${post.like_count || ''}</span>
                        </button>
                        
                        <button class="flex items-center gap-1.5 hover:text-blue-500 transition group">
                            <div class="btn-icon rounded-full p-2 group-hover:bg-blue-50">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8.684 13.342C8.886 12.938 9 12.482 9 12c0-.482-.114-.938-.316-1.342m0 2.684a3 3 0 110-2.684m0 2.684l6.632 3.316m-6.632-6l6.632-3.316m0 0a3 3 0 105.367-2.684 3 3 0 00-5.367 2.684zm0 9.316a3 3 0 105.368 2.684 3 3 0 00-5.368-2.684z"/>
                                </svg>
                            </div>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    `;
}

function toggleLike(postId, button) {
    fetch('ajax_actions.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: `action=toggle_like&post_id=${postId}`
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            const countSpan = button.querySelector('span');
            countSpan.textContent = data.like_count || '';
            
            if (data.liked) {
                button.classList.add('text-pink-500');
                button.querySelector('svg').setAttribute('fill', 'currentColor');
            } else {
                button.classList.remove('text-pink-500');
                button.querySelector('svg').setAttribute('fill', 'none');
            }
        }
    });
}

function toggleRepost(postId, button) {
    fetch('ajax_actions.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: `action=toggle_repost&post_id=${postId}`
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            const countSpan = button.querySelector('span');
            countSpan.textContent = data.repost_count || '';
            
            if (data.reposted) {
                button.classList.add('text-green-500');
            } else {
                button.classList.remove('text-green-500');
            }
            
            loadProfilePosts('<?php echo e($username); ?>');
        }
    });
}

function toggleFollow(username, button) {
    fetch('ajax_actions.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: `action=toggle_follow&username=${username}`
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            location.reload();
        }
    });
}
<?php endif; ?>
</script>