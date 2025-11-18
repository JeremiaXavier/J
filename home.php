<?php
// home.php - Home Feed Page
require_once 'config.php';

$currentUserId = getCurrentUserId();
?>

<!-- Page Header -->
<div class="sticky top-0 bg-white bg-opacity-95 backdrop-blur-sm p-3 border-b border-gray-200 z-10">
    <h1 class="hidden md:block text-lg font-bold">Home</h1>
    <div class="block md:hidden w-10 h-10 rounded-xl flex items-center justify-center">
        <span class="text-dark font-bold text-4xl">𝕁</span>
    </div>
</div>

<!-- New Post Form - Desktop -->
<div class="p-3 border-b border-gray-200 hidden md:block">
    <div class="flex gap-3">
        <img src="<?php echo e($currentUser['profile_image']); ?>"
            class="w-10 h-10 rounded-full object-cover bg-gray-200" alt="Avatar">
        <div class="flex-1">
            <textarea id="postContent"
                class="w-full bg-transparent border-none text-base resize-none outline-none min-h-20 placeholder-gray-500"
                placeholder="What's happening?"></textarea>
            <div class="flex justify-end mt-2">
                <button onclick="createPost()"
                    class="bg-blue-500 hover:bg-blue-600 text-white font-bold py-1.5 px-4 rounded-full text-sm transition">
                    Post
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Feed -->
<div id="feedContainer">
    <div class="text-center py-8 text-gray-500">
        <div class="animate-spin inline-block w-6 h-6 border-3 border-blue-500 border-t-transparent rounded-full"></div>
        <p class="mt-2 text-sm">Loading feed...</p>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        loadFeed();
        loadSuggestions();
    });

    function loadFeed() {
        fetch('ajax_actions.php?action=get_feed')
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    displayFeed(data.posts);
                }
            })
            .catch(error => console.error('Error loading feed:', error));
    }

    function displayFeed(posts) {
        const container = document.getElementById('feedContainer');

        if (posts.length === 0) {
            container.innerHTML = `
            <div class="text-center py-16 text-gray-500">
                <div class="text-5xl mb-3">📝</div>
                <p class="text-base font-bold">No posts yet</p>
                <p class="mt-1 text-sm">Follow users or create your first post!</p>
            </div>
        `;
            return;
        }

        container.innerHTML = posts.map(post => createPostHTML(post)).join('');
    }

    function createPostHTML(post) {
        const currentUserId = <?php echo $currentUserId; ?>;
        const isOwnPost = post.user_id == currentUserId;

        const verifiedBadge = post.is_verified == 1 ? `
        <svg class="verified-badge text-blue-500 inline-block" fill="currentColor" viewBox="0 0 24 24">
            <path d="M22.5 12.5c0-1.58-.875-2.95-2.148-3.6.154-.435.238-.905.238-1.4 0-2.21-1.71-3.998-3.818-3.998-.47 0-.92.084-1.336.25C14.818 2.415 13.51 1.5 12 1.5s-2.816.917-3.437 2.25c-.415-.165-.866-.25-1.336-.25-2.11 0-3.818 1.79-3.818 4 0 .494.083.964.237 1.4-1.272.65-2.147 2.018-2.147 3.6 0 1.495.782 2.798 1.942 3.486-.02.17-.032.34-.032.514 0 2.21 1.708 4 3.818 4 .47 0 .92-.086 1.335-.25.62 1.334 1.926 2.25 3.437 2.25 1.512 0 2.818-.916 3.437-2.25.415.163.865.248 1.336.248 2.11 0 3.818-1.79 3.818-4 0-.174-.012-.344-.033-.513 1.158-.687 1.943-1.99 1.943-3.484zm-6.616-3.334l-4.334 6.5c-.145.217-.382.334-.625.334-.143 0-.288-.04-.416-.126l-.115-.094-2.415-2.415c-.293-.293-.293-.768 0-1.06s.768-.294 1.06 0l1.77 1.767 3.825-5.74c.23-.345.696-.436 1.04-.207.346.23.44.696.21 1.04z"/>
        </svg>
    ` : '';

        const postMenu = isOwnPost ? `
        <div class="relative">
            <button onclick="event.stopPropagation(); togglePostMenu(${post.id})" class="hover:bg-blue-50 hover:text-blue-500 rounded-full p-1.5 transition">
                <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24">
                    <path d="M12 8c1.1 0 2-.9 2-2s-.9-2-2-2-2 .9-2 2 .9 2 2 2zm0 2c-1.1 0-2 .9-2 2s.9 2 2 2 2-.9 2-2-.9-2-2-2zm0 6c-1.1 0-2 .9-2 2s.9 2 2 2 2-.9 2-2-.9-2-2-2z"/>
                </svg>
            </button>
            <div id="postMenu${post.id}" class="hidden absolute right-0 top-8 bg-white rounded-lg shadow-lg border border-gray-200 py-2 min-w-48 z-20">
                <button onclick="event.stopPropagation(); deletePost(${post.id})" class="w-full text-left px-4 py-2 hover:bg-gray-100 text-red-600 font-bold text-sm flex items-center gap-2">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                    </svg>
                    Delete
                </button>
            </div>
        </div>
    ` : '';

        const repostIndicator = post.is_repost ? `
        <div class="flex items-center text-gray-500 text-xs mb-1 pl-12">
            <svg class="w-3.5 h-3.5 mr-1.5" fill="currentColor" viewBox="0 0 24 24">
                <path d="M4.5 3.88l4.432 4.14-1.364 1.46L5.5 7.55V16c0 1.1.896 2 2 2H13v2H7.5c-2.209 0-4-1.79-4-4V7.55L1.432 9.48.068 8.02 4.5 3.88zM16.5 6H11V4h5.5c2.209 0 4 1.79 4 4v8.45l2.068-1.93 1.364 1.46-4.432 4.14-4.432-4.14 1.364-1.46 2.068 1.93V8c0-1.1-.896-2-2-2z"/>
            </svg>
            ${post.reposter_name} Reposted
        </div>
    ` : '';

        return `
        <div class="p-3 border-b border-gray-200 hover:bg-gray-50 transition cursor-pointer">
            ${repostIndicator}
            <div class="flex gap-2">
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
                        <button onclick="event.stopPropagation(); toggleComment(${post.id})" class="flex items-center gap-1.5 hover:text-blue-500 transition group">
                            <div class="btn-icon rounded-full p-2 group-hover:bg-blue-50">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/>
                                </svg>
                            </div>
                            <span>${post.comment_count || ''}</span>
                        </button>
                        
                        <button onclick="event.stopPropagation(); toggleRepost(${post.id}, this)" class="flex items-center gap-1.5 hover:text-green-500 transition group ${post.is_reposted ? 'text-green-500' : ''}">
                            <div class="btn-icon reposted rounded-full p-2 group-hover:bg-green-50">
                                <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24">
                                    <path d="M4.5 3.88l4.432 4.14-1.364 1.46L5.5 7.55V16c0 1.1.896 2 2 2H13v2H7.5c-2.209 0-4-1.79-4-4V7.55L1.432 9.48.068 8.02 4.5 3.88zM16.5 6H11V4h5.5c2.209 0 4 1.79 4 4v8.45l2.068-1.93 1.364 1.46-4.432 4.14-4.432-4.14 1.364-1.46 2.068 1.93V8c0-1.1-.896-2-2-2z"/>
                                </svg>
                            </div>
                            <span>${post.repost_count || ''}</span>
                        </button>
                        
                        <button onclick="event.stopPropagation(); toggleLike(${post.id}, this)" class="flex items-center gap-1.5 hover:text-pink-500 transition group ${post.is_liked ? 'text-pink-500' : ''}">
                            <div class="btn-icon liked rounded-full p-2 group-hover:bg-pink-50">
                                <svg class="w-4 h-4" fill="${post.is_liked ? 'currentColor' : 'none'}" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"/>
                                </svg>
                            </div>
                            <span>${post.like_count || ''}</span>
                        </button>
                        
                        <button onclick="event.stopPropagation()" class="flex items-center gap-1.5 hover:text-blue-500 transition group">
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

    function createPost() {
        const content = document.getElementById('postContent')?.value.trim() || document.getElementById('modalPostContent').value.trim();

        if (!content) {
            alert('Please write something!');
            return;
        }

        fetch('ajax_actions.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: `action=create_post&content=${encodeURIComponent(content)}`
        })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    if (document.getElementById('postContent')) document.getElementById('postContent').value = '';
                    document.getElementById('modalPostContent').value = '';
                    closePostModal();
                    loadFeed();
                }
            })
            .catch(error => console.error('Error creating post:', error));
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

                    loadFeed();
                }
            })
            .catch(error => console.error('Error toggling repost:', error));
    }

    function toggleComment(postId) {
        const comment = prompt('Write a comment:');
        if (comment && comment.trim()) {
            fetch('ajax_actions.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: `action=add_comment&post_id=${postId}&content=${encodeURIComponent(comment)}`
            })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        loadFeed();
                    }
                })
                .catch(error => console.error('Error adding comment:', error));
        }
    }

    function loadSuggestions() {
        fetch('ajax_actions.php?action=get_suggestions')
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    displaySuggestions(data.users);
                }
            })
            .catch(error => console.error('Error loading suggestions:', error));
    }

    function displaySuggestions(users) {
        const container = document.getElementById('suggestions-list');
        if (!container) return;

        if (users.length === 0) {
            container.innerHTML = '<div class="p-3 text-gray-500 text-xs">No suggestions</div>';
            return;
        }

        container.innerHTML = users.map(user => `
        <div class="p-3 hover:bg-gray-100 transition">
            <div class="flex items-start gap-2">
                <img src="${user.profile_image}" class="w-10 h-10 rounded-full bg-gray-200">
                <div class="flex-1 min-w-0">
                    <div class="font-bold text-sm truncate">${user.display_name}</div>
                    <div class="text-gray-500 text-xs truncate">@${user.username}</div>
                </div>
                <button onclick="followUser('${user.username}', this)" class="bg-gray-900 text-white font-bold px-3 py-1 rounded-full text-xs hover:bg-gray-800 transition">
                    Follow
                </button>
            </div>
        </div>
    `).join('');
    }

    // Toggle post menu
    function togglePostMenu(postId) {
        const menu = document.getElementById('postMenu' + postId);
        const allMenus = document.querySelectorAll('[id^="postMenu"]');

        allMenus.forEach(m => {
            if (m.id !== 'postMenu' + postId) {
                m.classList.add('hidden');
            }
        });

        menu.classList.toggle('hidden');
    }

    // Close menus when clicking outside
    document.addEventListener('click', function (e) {
        if (!e.target.closest('[id^="postMenu"]') && !e.target.closest('button')) {
            document.querySelectorAll('[id^="postMenu"]').forEach(menu => {
                menu.classList.add('hidden');
            });
        }
    });

    // Delete post
    function deletePost(postId) {
        if (!confirm('Are you sure you want to delete this post? This action cannot be undone.')) {
            return;
        }

        fetch('ajax_actions.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: `action=delete_post&post_id=${postId}`
        })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    loadFeed();
                } else {
                    alert(data.error || 'Failed to delete post');
                }
            })
            .catch(error => {
                console.error('Error deleting post:', error);
                alert('An error occurred while deleting the post');
            });
    }
</script>