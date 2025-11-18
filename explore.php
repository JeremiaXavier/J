<?php
// explore.php - Explore & Search Page
require_once 'config.php';

$currentUserId = getCurrentUserId();
?>

<!-- Page Header -->
<div class="sticky top-0 bg-white bg-opacity-95 backdrop-blur-sm border-b border-gray-200 z-10">
    <div class="p-3">
        <h1 class="text-xl font-bold mb-3">Explore</h1>
        <div class="relative">
            <i class="fas fa-search absolute left-4 top-3.5 text-gray-400"></i>
            <input type="text" id="exploreSearchInput" placeholder="Search users, topics, or keywords..." 
                   class="w-full pl-12 pr-4 py-3 bg-gray-100 rounded-full outline-none focus:bg-gray-200 transition text-sm"
                   oninput="exploreSearch(this.value)">
        </div>
    </div>
</div>

<!-- Tabs -->
<div class="flex border-b border-gray-200 text-sm font-medium">
    <button onclick="switchTab('foryou')" id="tab-foryou" class="flex-1 py-4 hover:bg-gray-50 transition border-b-2 border-blue-500 text-gray-900">
        For you
    </button>
    <button onclick="switchTab('users')" id="tab-users" class="flex-1 py-4 hover:bg-gray-50 transition border-b-2 border-transparent text-gray-500">
        Users
    </button>
    <button onclick="switchTab('trending')" id="tab-trending" class="flex-1 py-4 hover:bg-gray-50 transition border-b-2 border-transparent text-gray-500">
        Trending
    </button>
</div>

<!-- Content Area -->
<div id="exploreContent">
    <!-- For You Tab -->
    <div id="content-foryou" class="tab-content">
        <div id="forYouPosts">
            <div class="text-center py-8 text-gray-500">
                <div class="animate-spin inline-block w-6 h-6 border-3 border-blue-500 border-t-transparent rounded-full"></div>
                <p class="mt-2 text-sm">Loading posts...</p>
            </div>
        </div>
    </div>
    
    <!-- Users Tab -->
    <div id="content-users" class="tab-content hidden">
        <div id="exploreUsers">
            <div class="text-center py-16 text-gray-500">
                <i class="fas fa-users text-5xl mb-3"></i>
                <p class="text-base font-bold">Discover new people</p>
                <p class="mt-1 text-sm">Use the search bar to find users</p>
            </div>
        </div>
    </div>
    
    <!-- Trending Tab -->
    <div id="content-trending" class="tab-content hidden">
        <div id="trendingContent">
            <div class="divide-y divide-gray-200">
                <div class="p-4 hover:bg-gray-50 transition cursor-pointer">
                    <div class="text-xs text-gray-500 mb-1">1 · Trending</div>
                    <div class="font-bold text-base">#JSocial</div>
                    <div class="text-xs text-gray-500 mt-1">2.5K posts</div>
                </div>
                <div class="p-4 hover:bg-gray-50 transition cursor-pointer">
                    <div class="text-xs text-gray-500 mb-1">2 · Trending</div>
                    <div class="font-bold text-base">#WebDevelopment</div>
                    <div class="text-xs text-gray-500 mt-1">1.8K posts</div>
                </div>
                <div class="p-4 hover:bg-gray-50 transition cursor-pointer">
                    <div class="text-xs text-gray-500 mb-1">3 · Trending</div>
                    <div class="font-bold text-base">#Programming</div>
                    <div class="text-xs text-gray-500 mt-1">3.2K posts</div>
                </div>
                <div class="p-4 hover:bg-gray-50 transition cursor-pointer">
                    <div class="text-xs text-gray-500 mb-1">4 · Technology</div>
                    <div class="font-bold text-base">#PHP</div>
                    <div class="text-xs text-gray-500 mt-1">956 posts</div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
let currentTab = 'foryou';

document.addEventListener('DOMContentLoaded', function() {
    loadForYouPosts();
});

function switchTab(tab) {
    currentTab = tab;
    
    // Update tab buttons
    document.querySelectorAll('[id^="tab-"]').forEach(btn => {
        btn.classList.remove('border-blue-500', 'text-gray-900');
        btn.classList.add('border-transparent', 'text-gray-500');
    });
    document.getElementById('tab-' + tab).classList.remove('border-transparent', 'text-gray-500');
    document.getElementById('tab-' + tab).classList.add('border-blue-500', 'text-gray-900');
    
    // Update content
    document.querySelectorAll('.tab-content').forEach(content => {
        content.classList.add('hidden');
    });
    document.getElementById('content-' + tab).classList.remove('hidden');
    
    // Load content if needed
    if (tab === 'users') {
        loadAllUsers();
    }
}

function loadForYouPosts() {
    fetch('ajax_actions.php?action=get_all_posts')
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                displayForYouPosts(data.posts);
            }
        })
        .catch(error => console.error('Error loading posts:', error));
}

function displayForYouPosts(posts) {
    const container = document.getElementById('forYouPosts');
    
    if (posts.length === 0) {
        container.innerHTML = `
            <div class="text-center py-16 text-gray-500">
                <i class="fas fa-inbox text-5xl mb-3"></i>
                <p class="text-base font-bold">No posts yet</p>
                <p class="mt-1 text-sm">Be the first to post!</p>
            </div>
        `;
        return;
    }
    
    container.innerHTML = posts.map(post => createPostHTML(post)).join('');
}

function loadAllUsers() {
    fetch('ajax_actions.php?action=get_all_users')
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                displayUsers(data.users, 'exploreUsers');
            }
        })
        .catch(error => console.error('Error loading users:', error));
}

function exploreSearch(query) {
    if (!query || query.trim().length < 2) {
        if (currentTab === 'users') {
            loadAllUsers();
        }
        return;
    }
    
    fetch(`ajax_actions.php?action=search_users&query=${encodeURIComponent(query)}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                if (currentTab === 'users' || currentTab === 'foryou') {
                    displayUsers(data.users, 'exploreUsers');
                }
            }
        })
        .catch(error => console.error('Error searching:', error));
}

function displayUsers(users, containerId) {
    const container = document.getElementById(containerId);
    
    if (users.length === 0) {
        container.innerHTML = `
            <div class="text-center py-16 text-gray-500">
                <i class="fas fa-user-slash text-5xl mb-3"></i>
                <p class="text-base font-bold">No users found</p>
                <p class="mt-1 text-sm">Try a different search</p>
            </div>
        `;
        return;
    }
    
    container.innerHTML = users.map(user => `
        <div class="p-4 border-b border-gray-200 hover:bg-gray-50 transition">
            <div class="flex items-start gap-3">
                <a href="?page=profile&user=${user.username}">
                    <img src="${user.profile_image}" class="w-12 h-12 rounded-full bg-gray-200 object-cover">
                </a>
                <div class="flex-1 min-w-0">
                    <div class="flex items-center gap-1 mb-0.5">
                        <a href="?page=profile&user=${user.username}" class="font-bold text-base hover:underline">${user.display_name}</a>
                        ${user.is_verified ? '<i class="fas fa-check-circle text-blue-500 text-sm"></i>' : ''}
                        ${user.is_private ? '<i class="fas fa-lock text-gray-400 text-xs"></i>' : ''}
                    </div>
                    <div class="text-gray-500 text-sm mb-2">@${user.username}</div>
                    ${user.bio ? `<div class="text-sm text-gray-700 mb-2">${user.bio}</div>` : ''}
                    <div class="flex gap-3 text-xs text-gray-500">
                        <span><strong class="text-gray-900">${user.followers_count || 0}</strong> Followers</span>
                        <span><strong class="text-gray-900">${user.following_count || 0}</strong> Following</span>
                    </div>
                </div>
                <button onclick="followUserFromExplore('${user.username}', this, ${user.is_following}, ${user.is_pending})" 
                        class="follow-btn px-4 py-1.5 rounded-full font-bold transition text-sm ${
                            user.is_following ? 'bg-transparent border border-gray-300 hover:bg-red-50 hover:border-red-200 hover:text-red-600' :
                            user.is_pending ? 'bg-gray-200 text-gray-600 cursor-not-allowed' :
                            'bg-gray-900 text-white hover:bg-gray-800'
                        }">
                    ${user.is_following ? 'Following' : user.is_pending ? 'Pending' : 'Follow'}
                </button>
            </div>
        </div>
    `).join('');
}

function createPostHTML(post) {
    const currentUserId = <?php echo $currentUserId; ?>;
    const isOwnPost = post.user_id == currentUserId;
    
    const verifiedBadge = post.is_verified == 1 ? '<i class="fas fa-check-circle text-blue-500 text-sm"></i>' : '';
    
    const postMenu = isOwnPost ? `
        <div class="relative">
            <button onclick="event.stopPropagation(); togglePostMenu(${post.id})" class="hover:bg-blue-50 hover:text-blue-500 rounded-full p-1.5 transition">
                <i class="fas fa-ellipsis-h"></i>
            </button>
            <div id="postMenu${post.id}" class="hidden absolute right-0 top-8 bg-white rounded-lg shadow-lg border border-gray-200 py-2 min-w-48 z-20">
                <button onclick="event.stopPropagation(); deletePost(${post.id})" class="w-full text-left px-4 py-2 hover:bg-gray-100 text-red-600 font-bold text-sm flex items-center gap-2">
                    <i class="fas fa-trash"></i>
                    Delete
                </button>
            </div>
        </div>
    ` : '';
    
    return `
        <div class="p-4 border-b border-gray-200 hover:bg-gray-50 transition cursor-pointer">
            <div class="flex gap-3">
                <img src="${post.profile_image}" class="w-10 h-10 rounded-full object-cover bg-gray-200" alt="${post.display_name}">
                <div class="flex-1 min-w-0">
                    <div class="flex items-center justify-between mb-0.5">
                        <div class="flex items-center gap-1 min-w-0">
                            <a href="?page=profile&user=${post.username}" class="font-bold hover:underline text-sm truncate">${post.display_name}</a>
                            ${verifiedBadge}
                            <span class="text-gray-500 text-sm truncate">@${post.username}</span>
                            <span class="text-gray-500 text-sm">·</span>
                            <span class="text-gray-500 text-xs">${post.time_ago}</span>
                        </div>
                        ${postMenu}
                    </div>
                    <div class="text-gray-900 text-sm mb-2 whitespace-pre-wrap break-words">${post.content}</div>
                    
                    <div class="flex justify-between max-w-md text-gray-500 text-xs">
                        <button class="flex items-center gap-1.5 hover:text-blue-500 transition group">
                            <div class="btn-icon rounded-full p-2 group-hover:bg-blue-50">
                                <i class="far fa-comment"></i>
                            </div>
                            <span>${post.comment_count || ''}</span>
                        </button>
                        
                        <button onclick="event.stopPropagation(); toggleRepost(${post.id}, this)" class="flex items-center gap-1.5 hover:text-green-500 transition group ${post.is_reposted ? 'text-green-500' : ''}">
                            <div class="btn-icon reposted rounded-full p-2 group-hover:bg-green-50">
                                <i class="fas fa-retweet"></i>
                            </div>
                            <span>${post.repost_count || ''}</span>
                        </button>
                        
                        <button onclick="event.stopPropagation(); toggleLike(${post.id}, this)" class="flex items-center gap-1.5 hover:text-pink-500 transition group ${post.is_liked ? 'text-pink-500' : ''}">
                            <div class="btn-icon liked rounded-full p-2 group-hover:bg-pink-50">
                                <i class="${post.is_liked ? 'fas' : 'far'} fa-heart"></i>
                            </div>
                            <span>${post.like_count || ''}</span>
                        </button>
                        
                        <button class="flex items-center gap-1.5 hover:text-blue-500 transition group">
                            <div class="btn-icon rounded-full p-2 group-hover:bg-blue-50">
                                <i class="fas fa-share"></i>
                            </div>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    `;
}

function followUserFromExplore(username, button, isFollowing, isPending) {
    if (isPending) return;
    
    fetch('ajax_actions.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: `action=toggle_follow&username=${encodeURIComponent(username)}`
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            if (currentTab === 'users') {
                loadAllUsers();
            }
        }
    })
    .catch(error => console.error('Error toggling follow:', error));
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
            const icon = button.querySelector('i');
            const countSpan = button.querySelector('span');
            countSpan.textContent = data.like_count || '';
            
            if (data.liked) {
                button.classList.add('text-pink-500');
                icon.classList.remove('far');
                icon.classList.add('fas');
            } else {
                button.classList.remove('text-pink-500');
                icon.classList.remove('fas');
                icon.classList.add('far');
            }
        }
    })
    .catch(error => console.error('Error toggling like:', error));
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
        }
    })
    .catch(error => console.error('Error toggling repost:', error));
}
</script>