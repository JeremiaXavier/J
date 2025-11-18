// app.js - Main JavaScript file for JSocial

// Modal Functions
function openPostModal() {
    document.getElementById('postModal').classList.remove('hidden');
    document.getElementById('postModal').classList.add('flex');
    document.getElementById('modalPostContent').focus();
}

function closePostModal() {
    document.getElementById('postModal').classList.add('hidden');
    document.getElementById('postModal').classList.remove('flex');
    document.getElementById('modalPostContent').value = '';
}

// Search Modal Functions
function openSearchModal() {
    const modal = document.getElementById('searchModal');
    if (modal) {
        modal.classList.remove('hidden');
        modal.classList.add('flex');
        document.getElementById('searchInput').focus();
    }
}

function closeSearchModal() {
    const modal = document.getElementById('searchModal');
    if (modal) {
        modal.classList.add('hidden');
        modal.classList.remove('flex');
        document.getElementById('searchInput').value = '';
        document.getElementById('searchResults').innerHTML = `
            <div class="p-8 text-center text-gray-500">
                <i class="fas fa-search text-4xl mb-3"></i>
                <p>Try searching for people, topics, or keywords</p>
            </div>
        `;
    }
}

// Search Users
function searchUsers(query) {
    const resultsContainer = document.getElementById('searchResults');
    
    if (!query || query.trim().length < 2) {
        resultsContainer.innerHTML = `
            <div class="p-8 text-center text-gray-500">
                <i class="fas fa-search text-4xl mb-3"></i>
                <p>Try searching for people, topics, or keywords</p>
            </div>
        `;
        return;
    }
    
    resultsContainer.innerHTML = `
        <div class="p-8 text-center text-gray-500">
            <div class="animate-spin inline-block w-6 h-6 border-3 border-blue-500 border-t-transparent rounded-full"></div>
            <p class="mt-2 text-sm">Searching...</p>
        </div>
    `;
    
    fetch(`ajax_actions.php?action=search_users&query=${encodeURIComponent(query)}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                displaySearchResults(data.users);
            } else {
                resultsContainer.innerHTML = `
                    <div class="p-8 text-center text-gray-500">
                        <i class="fas fa-exclamation-circle text-4xl mb-3"></i>
                        <p>No results found</p>
                    </div>
                `;
            }
        })
        .catch(error => {
            console.error('Error searching:', error);
            resultsContainer.innerHTML = `
                <div class="p-8 text-center text-red-500">
                    <i class="fas fa-times-circle text-4xl mb-3"></i>
                    <p>Error searching. Please try again.</p>
                </div>
            `;
        });
}

function displaySearchResults(users) {
    const container = document.getElementById('searchResults');
    
    if (users.length === 0) {
        container.innerHTML = `
            <div class="p-8 text-center text-gray-500">
                <i class="fas fa-user-slash text-4xl mb-3"></i>
                <p>No users found</p>
            </div>
        `;
        return;
    }
    
    container.innerHTML = users.map(user => `
        <div class="p-4 border-b border-gray-200 hover:bg-gray-50 transition">
            <div class="flex items-start gap-3">
                <a href="?page=profile&user=${user.username}" onclick="closeSearchModal()">
                    <img src="${user.profile_image}" class="w-12 h-12 rounded-full bg-gray-200 object-cover">
                </a>
                <div class="flex-1 min-w-0">
                    <div class="flex items-center gap-1 mb-0.5">
                        <a href="?page=profile&user=${user.username}" onclick="closeSearchModal()" class="font-bold hover:underline">${user.display_name}</a>
                        ${user.is_verified ? '<i class="fas fa-check-circle text-blue-500 text-sm"></i>' : ''}
                        ${user.is_private ? '<i class="fas fa-lock text-gray-400 text-xs"></i>' : ''}
                    </div>
                    <div class="text-gray-500 text-sm mb-1">@${user.username}</div>
                    ${user.bio ? `<div class="text-sm text-gray-700 line-clamp-2">${user.bio}</div>` : ''}
                </div>
                <button onclick="followUserFromSearch('${user.username}', this, ${user.is_following}, ${user.is_pending})" 
                        class="follow-btn px-4 py-1.5 rounded-full font-bold transition text-sm ${
                            user.is_following ? 'bg-transparent border border-gray-300 hover:bg-red-50' :
                            user.is_pending ? 'bg-gray-200 text-gray-600 cursor-not-allowed' :
                            'bg-gray-900 text-white hover:bg-gray-800'
                        }">
                    ${user.is_following ? 'Following' : user.is_pending ? 'Pending' : 'Follow'}
                </button>
            </div>
        </div>
    `).join('');
}

function followUserFromSearch(username, button, isFollowing, isPending) {
    if (isPending) return;
    
    fetch('ajax_actions.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: `action=toggle_follow&username=${encodeURIComponent(username)}`
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Re-search to update results
            const searchInput = document.getElementById('searchInput');
            if (searchInput.value) {
                searchUsers(searchInput.value);
            }
        }
    })
    .catch(error => console.error('Error toggling follow:', error));
}

// Close modal on outside click
document.addEventListener('click', function(e) {
    const modal = document.getElementById('postModal');
    if (e.target === modal) {
        closePostModal();
    }
});

// Close modal on Escape key
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        closePostModal();
    }
});

// Follow/Unfollow User
function followUser(username, button) {
    fetch('ajax_actions.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: `action=toggle_follow&username=${encodeURIComponent(username)}`
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            if (data.action === 'followed') {
                button.textContent = 'Following';
                button.classList.remove('bg-white', 'text-black', 'hover:bg-gray-200');
                button.classList.add('bg-transparent', 'border', 'border-gray-600', 'hover:bg-red-900', 'hover:bg-opacity-20');
            } else if (data.action === 'requested') {
                button.textContent = 'Pending';
                button.classList.add('bg-gray-700', 'cursor-not-allowed');
                button.disabled = true;
            } else {
                button.textContent = 'Follow';
                button.classList.add('bg-white', 'text-black', 'hover:bg-gray-200');
                button.classList.remove('bg-transparent', 'border', 'border-gray-600', 'hover:bg-red-900', 'hover:bg-opacity-20');
            }
        }
    })
    .catch(error => {
        console.error('Error toggling follow:', error);
        alert('An error occurred. Please try again.');
    });
}

// Auto-resize textarea
document.addEventListener('DOMContentLoaded', function() {
    const textareas = document.querySelectorAll('.post-textarea');
    textareas.forEach(textarea => {
        textarea.addEventListener('input', function() {
            this.style.height = 'auto';
            this.style.height = (this.scrollHeight) + 'px';
        });
    });
});

// Character counter for posts (optional enhancement)
function updateCharCounter(textarea, counterId) {
    const counter = document.getElementById(counterId);
    const maxLength = 280;
    const remaining = maxLength - textarea.value.length;
    
    if (counter) {
        counter.textContent = remaining;
        
        if (remaining < 0) {
            counter.classList.add('text-red-500');
        } else if (remaining < 20) {
            counter.classList.add('text-yellow-500');
            counter.classList.remove('text-red-500');
        } else {
            counter.classList.remove('text-red-500', 'text-yellow-500');
        }
    }
}

// Debounce function for search/autocomplete (if needed)
function debounce(func, wait) {
    let timeout;
    return function executedFunction(...args) {
        const later = () => {
            clearTimeout(timeout);
            func(...args);
        };
        clearTimeout(timeout);
        timeout = setTimeout(later, wait);
    };
}

// Format numbers (1000 -> 1K, 1000000 -> 1M)
function formatNumber(num) {
    if (num >= 1000000) {
        return (num / 1000000).toFixed(1) + 'M';
    }
    if (num >= 1000) {
        return (num / 1000).toFixed(1) + 'K';
    }
    return num.toString();
}

// Show notification (optional enhancement)
function showNotification(message, type = 'info') {
    const notification = document.createElement('div');
    notification.className = `fixed top-5 right-5 px-6 py-3 rounded-lg shadow-lg z-50 ${
        type === 'success' ? 'bg-green-600' : 
        type === 'error' ? 'bg-red-600' : 
        'bg-blue-600'
    } text-white`;
    notification.textContent = message;
    
    document.body.appendChild(notification);
    
    setTimeout(() => {
        notification.remove();
    }, 3000);
}

// Handle image uploads (optional enhancement)
function handleImageUpload(input, previewId) {
    const file = input.files[0];
    if (file) {
        const reader = new FileReader();
        reader.onload = function(e) {
            const preview = document.getElementById(previewId);
            if (preview) {
                preview.src = e.target.result;
                preview.classList.remove('hidden');
            }
        };
        reader.readAsDataURL(file);
    }
}

// Infinite scroll (optional enhancement)
let isLoadingMore = false;
let currentPage = 1;

function setupInfiniteScroll(containerId, loadMoreCallback) {
    const container = document.getElementById(containerId);
    if (!container) return;
    
    window.addEventListener('scroll', function() {
        if (isLoadingMore) return;
        
        const scrollPosition = window.innerHeight + window.scrollY;
        const threshold = document.body.offsetHeight - 500;
        
        if (scrollPosition >= threshold) {
            isLoadingMore = true;
            currentPage++;
            loadMoreCallback(currentPage).then(() => {
                isLoadingMore = false;
            });
        }
    });
}

// Handle errors gracefully
function handleAjaxError(error, userMessage = 'An error occurred. Please try again.') {
    console.error('AJAX Error:', error);
    showNotification(userMessage, 'error');
}

// Confirm action (for destructive actions)
function confirmAction(message) {
    return confirm(message);
}

// Copy to clipboard
function copyToClipboard(text) {
    navigator.clipboard.writeText(text).then(() => {
        showNotification('Copied to clipboard!', 'success');
    }).catch(err => {
        console.error('Failed to copy:', err);
    });
}

// Share functionality (if Web Share API is supported)
function sharePost(postId, text) {
    const url = `${window.location.origin}${window.location.pathname}?post=${postId}`;
    
    if (navigator.share) {
        navigator.share({
            title: 'JSocial Post',
            text: text,
            url: url
        }).catch(err => console.log('Error sharing:', err));
    } else {
        copyToClipboard(url);
    }
}

// Initialize tooltips (if using a tooltip library)
function initTooltips() {
    // Implementation depends on tooltip library
}

// Handle form validation
function validatePostContent(content) {
    const trimmed = content.trim();
    
    if (trimmed.length === 0) {
        showNotification('Post cannot be empty', 'error');
        return false;
    }
    
    if (trimmed.length > 280) {
        showNotification('Post is too long (max 280 characters)', 'error');
        return false;
    }
    
    return true;
}

// Sanitize user input (basic XSS prevention on client side)
function sanitizeInput(input) {
    const div = document.createElement('div');
    div.textContent = input;
    return div.innerHTML;
}

// Check if user is online (optional)
window.addEventListener('online', () => {
    showNotification('You are back online!', 'success');
});

window.addEventListener('offline', () => {
    showNotification('You are offline', 'error');
});

// Handle visibility change (pause/resume activities)
document.addEventListener('visibilitychange', function() {
    if (document.hidden) {
        // Pause auto-refresh or animations
    } else {
        // Resume activities
    }
});

// Service Worker registration (for PWA - optional)
if ('serviceWorker' in navigator) {
    // navigator.serviceWorker.register('/sw.js')
    //     .then(reg => console.log('Service Worker registered'))
    //     .catch(err => console.log('Service Worker registration failed'));
}

console.log('JSocial app.js loaded successfully!');