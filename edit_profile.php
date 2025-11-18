<?php
// edit_profile.php - Edit Profile Page
require_once 'config.php'; // Ensure this file initializes $pdo and necessary functions (getCurrentUserId, getUserById, e for escaping)

// --- Helper Function (Assuming these are defined in config.php or a function file) ---
// function getCurrentUserId() { ... }
// function getUserById($pdo, $id) { ... }
// function e($str) { return htmlspecialchars($str, ENT_QUOTES, 'UTF-8'); } // HTML escaping function

$currentUserId = getCurrentUserId();
if (!$currentUserId) {
    // Redirect unauthenticated users
    header('Location: login.php');
    exit;
}
$currentUser = getUserById($pdo, $currentUserId);

$uploadDir = 'profile_images/';
// Create profile_images directory if it doesn't exist, and attempt to set permissions
if (!file_exists($uploadDir)) {
    if (!mkdir($uploadDir, 0755, true)) {
        // Log this error if directory creation fails
        error_log("Failed to create profile image directory: " . $uploadDir);
    }
}

$success = null;
$error = null;

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $display_name = trim($_POST['display_name'] ?? '');
    $bio = trim($_POST['bio'] ?? '');
    $is_private = isset($_POST['is_private']) ? 1 : 0;
    
    // Use current paths as defaults
    $profile_image = $currentUser['profile_image'];
    $cover_image = $currentUser['cover_image'];
    
    // --- 1. Handle Profile Image Upload (Base64) ---
    if (!empty($_POST['profile_image_data'])) {
        $imageData = $_POST['profile_image_data'];
        
        // Clean and decode the Base64 string
        $imageData = str_replace('data:image/png;base64,', '', $imageData);
        $imageData = str_replace(' ', '+', $imageData); // Essential for correct decoding
        $decodedImage = base64_decode($imageData);
        
        if ($decodedImage === false) {
             $error = "Error decoding profile image data.";
             error_log("Base64 decoding failed for user ID: " . $currentUserId);
        } else {
            $filename = 'profile_' . $currentUserId . '_' . time() . '.png';
            $filepath = $uploadDir . $filename;
            
            if (file_put_contents($filepath, $decodedImage)) {
                // Delete old profile image if it's not the default and file exists
                if ($profile_image && !strpos($profile_image, 'default-avatar.png') && file_exists($profile_image)) {
                    unlink($profile_image);
                }
                $profile_image = $filepath;
            } else {
                $error = "Failed to save profile image file. Check directory permissions (CHMOD 755).";
                error_log("File save failed for profile image at: " . $filepath . " for user ID: " . $currentUserId);
            }
        }
    }
    
    // --- 2. Handle Cover Image Upload (Base64) ---
    if (!empty($_POST['cover_image_data']) && $error === null) { // Only proceed if no profile image error
        $imageData = $_POST['cover_image_data'];
        
        // Clean and decode the Base64 string
        $imageData = str_replace('data:image/png;base64,', '', $imageData);
        $imageData = str_replace(' ', '+', $imageData);
        $decodedImage = base64_decode($imageData);
        
        if ($decodedImage === false) {
            $error = "Error decoding cover image data.";
        } else {
            $filename = 'cover_' . $currentUserId . '_' . time() . '.png';
            $filepath = $uploadDir . $filename;
            
            if (file_put_contents($filepath, $decodedImage)) {
                // Delete old cover image if it's not the default and file exists
                if ($cover_image && !strpos($cover_image, 'default-cover.jpg') && file_exists($cover_image)) {
                    unlink($cover_image);
                }
                $cover_image = $filepath;
            } else {
                $error = "Failed to save cover image file. Check directory permissions (CHMOD 755).";
                error_log("File save failed for cover image at: " . $filepath . " for user ID: " . $currentUserId);
            }
        }
    }

    // --- 3. Database Update ---
    if ($error === null) {
        try {
            $stmt = $pdo->prepare("
                UPDATE users 
                SET display_name = ?, bio = ?, is_private = ?, profile_image = ?, cover_image = ?
                WHERE id = ?
            ");
            $stmt->execute([$display_name, $bio, $is_private, $profile_image, $cover_image, $currentUserId]);
            
            $success = "Profile updated successfully!";
            // Re-fetch user data to update the form fields immediately
            $currentUser = getUserById($pdo, $currentUserId); 
        } catch (PDOException $e) {
            $error = "Failed to update profile: Database error.";
            error_log("PDO Error updating profile for user ID {$currentUserId}: " . $e->getMessage());
        }
    }
}
?>

<div class="sticky top-0 bg-white bg-opacity-95 backdrop-blur-sm p-3 border-b border-gray-200 z-10">
    <div class="flex items-center justify-between">
        <div class="flex items-center gap-6">
            <a href="?page=profile&user=<?php echo e($currentUser['username']); ?>" class="hover:bg-gray-100 rounded-full p-1.5 transition">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </a>
            <h1 class="text-lg font-bold">Edit profile</h1>
        </div>
        <button type="button" onclick="saveProfile()" class="bg-gray-900 text-white font-bold px-4 py-1.5 rounded-full text-sm hover:bg-gray-800 transition">
            Save
        </button>
    </div>
</div>

<?php if ($success): ?>
    <div class="bg-green-50 border border-green-200 text-green-700 px-4 py-3 text-sm">
        <?php echo e($success); ?>
    </div>
<?php endif; ?>

<?php if ($error): ?>
    <div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 text-sm">
        <?php echo e($error); ?>
    </div>
<?php endif; ?>

<div class="relative">
    <img id="coverPreview" src="<?php echo e($currentUser['cover_image'] ?: 'default-cover.jpg'); ?>" class="w-full h-32 md:h-48 object-cover bg-gray-200" alt="Cover">
    <input type="file" id="coverInput" accept="image/*" class="hidden">
    <button type="button" onclick="document.getElementById('coverInput').click()" class="absolute top-1/2 left-1/2 transform -translate-x-1/2 -translate-y-1/2 bg-gray-900 bg-opacity-60 hover:bg-opacity-75 text-white rounded-full p-2 transition">
        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"/>
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z"/>
        </svg>
    </button>
</div>

<div class="px-4 -mt-12 md:-mt-14">
    <div class="relative inline-block">
        <img id="profilePreview" src="<?php echo e($currentUser['profile_image'] ?: 'default-avatar.png'); ?>" class="w-20 h-20 md:w-28 md:h-28 rounded-full border-4 border-white bg-gray-200 object-cover" alt="Profile">
        <input type="file" id="profileInput" accept="image/*" class="hidden">
        <button type="button" onclick="document.getElementById('profileInput').click()" class="absolute top-1/2 left-1/2 transform -translate-x-1/2 -translate-y-1/2 bg-gray-900 bg-opacity-60 hover:bg-opacity-75 text-white rounded-full p-2 transition">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"/>
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z"/>
            </svg>
        </button>
    </div>
</div>

<form id="editProfileForm" method="POST" class="p-4 space-y-4 mb-16 md:mb-0">
    <div>
        <label class="block text-sm font-medium text-gray-700 mb-1">Name</label>
        <input type="text" name="display_name" value="<?php echo e($currentUser['display_name']); ?>" 
               class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:border-blue-500 focus:ring-1 focus:ring-blue-500 outline-none text-sm" 
               maxlength="50" required>
    </div>

    <div>
        <label class="block text-sm font-medium text-gray-700 mb-1">Bio</label>
        <textarea name="bio" rows="3" maxlength="160"
                  class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:border-blue-500 focus:ring-1 focus:ring-blue-500 outline-none text-sm resize-none"
                  placeholder="Tell us about yourself"><?php echo e($currentUser['bio'] ?? ''); ?></textarea>
        <div class="text-xs text-gray-500 mt-1 text-right">
            <span id="bioCount"><?php echo strlen($currentUser['bio'] ?? ''); ?></span>/160
        </div>
    </div>

    <div>
        <label class="block text-sm font-medium text-gray-700 mb-1">Username</label>
        <input type="text" value="@<?php echo e($currentUser['username']); ?>" 
               class="w-full px-3 py-2 border border-gray-300 rounded-lg bg-gray-50 text-sm text-gray-500" 
               disabled>
        <p class="text-xs text-gray-500 mt-1">Username cannot be changed</p>
    </div>

    <div>
        <label class="block text-sm font-medium text-gray-700 mb-1">Email</label>
        <input type="email" value="<?php echo e($currentUser['email']); ?>" 
               class="w-full px-3 py-2 border border-gray-300 rounded-lg bg-gray-50 text-sm text-gray-500" 
               disabled>
        <p class="text-xs text-gray-500 mt-1">Email cannot be changed</p>
    </div>

    <div class="pt-4 border-t border-gray-200">
        <h3 class="text-base font-bold mb-3">Privacy Settings</h3>
        
        <label class="flex items-center justify-between py-3 cursor-pointer">
            <div>
                <div class="font-medium text-sm">Private Account</div>
                <div class="text-xs text-gray-500 mt-0.5">When your account is private, only followers you approve can see your posts</div>
            </div>
            <input type="checkbox" name="is_private" <?php echo $currentUser['is_private'] ? 'checked' : ''; ?> 
                   class="w-12 h-6 appearance-none bg-gray-300 rounded-full relative cursor-pointer transition-colors checked:bg-blue-500"
                   style="outline: none;">
        </label>
    </div>

    <?php if ($currentUser['is_verified']): ?>
        <div class="pt-4 border-t border-gray-200">
            <div class="flex items-center gap-2 text-sm">
                <svg class="w-5 h-5 text-blue-500" fill="currentColor" viewBox="0 0 24 24">
                    <path d="M22.5 12.5c0-1.58-.875-2.95-2.148-3.6.154-.435.238-.905.238-1.4 0-2.21-1.71-3.998-3.818-3.998-.47 0-.92.084-1.336.25C14.818 2.415 13.51 1.5 12 1.5s-2.816.917-3.437 2.25c-.415-.165-.866-.25-1.336-.25-2.11 0-3.818 1.79-3.818 4 0 .494.083.964.237 1.4-1.272.65-2.147 2.018-2.147 3.6 0 1.495.782 2.798 1.942 3.486-.02.17-.032.34-.032.514 0 2.21 1.708 4 3.818 4 .47 0 .92-.086 1.335-.25.62 1.334 1.926 2.25 3.437 2.25 1.512 0 2.818-.916 3.437-2.25.415.163.865.248 1.336.248 2.11 0 3.818-1.79 3.818-4 0-.174-.012-.344-.033-.513 1.158-.687 1.943-1.99 1.943-3.484zm-6.616-3.334l-4.334 6.5c-.145.217-.382.334-.625.334-.143 0-.288-.04-.416-.126l-.115-.094-2.415-2.415c-.293-.293-.293-.768 0-1.06s.768-.294 1.06 0l1.77 1.767 3.825-5.74c.23-.345.696-.436 1.04-.207.346.23.44.696.21 1.04z"/>
                </svg>
                <span class="font-medium">Your account is verified</span>
            </div>
        </div>
    <?php endif; ?>

    <input type="hidden" name="profile_image_data" id="profileImageData">
    <input type="hidden" name="cover_image_data" id="coverImageData">
    <input type="hidden" name="update_profile" value="1">
</form>

<div id="cropModal" class="hidden fixed inset-0 bg-black bg-opacity-75 z-50 flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl w-full max-w-lg">
        <div class="flex items-center justify-between p-4 border-b border-gray-200">
            <h3 class="text-lg font-bold">Crop Image</h3>
            <button onclick="closeCropModal()" class="hover:bg-gray-100 rounded-full p-1.5 transition">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>
        <div class="p-4">
            <div class="relative bg-gray-100 rounded-lg overflow-hidden" style="height: 400px;">
                <canvas id="cropCanvas" class="absolute inset-0"></canvas>
            </div>
        </div>
        <div class="flex gap-3 p-4 border-t border-gray-200">
            <button onclick="closeCropModal()" class="flex-1 px-4 py-2 border border-gray-300 rounded-full font-bold text-sm hover:bg-gray-50 transition">
                Cancel
            </button>
            <button onclick="applyCrop()" class="flex-1 px-4 py-2 bg-blue-500 text-white rounded-full font-bold text-sm hover:bg-blue-600 transition">
                Apply
            </button>
        </div>
    </div>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/cropperjs/1.5.13/cropper.min.js"></script>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/cropperjs/1.5.13/cropper.min.css">

<script>
// JavaScript remains largely the same as it correctly handles cropping and setting hidden input values
let cropper = null;
let currentImageType = null;

// Bio character counter
const bioTextarea = document.querySelector('textarea[name="bio"]');
const bioCount = document.getElementById('bioCount');

if (bioTextarea && bioCount) {
    bioTextarea.addEventListener('input', function() {
        bioCount.textContent = this.value.length;
    });
}

// Profile image upload
document.getElementById('profileInput').addEventListener('change', function(e) {
    const file = e.target.files[0];
    if (file) {
        if (file.size > 5 * 1024 * 1024) {
            alert('File size must be less than 5MB');
            return;
        }
        currentImageType = 'profile';
        openCropModal(file, 1); // Aspect ratio 1:1 for profile
    }
});

// Cover image upload
document.getElementById('coverInput').addEventListener('change', function(e) {
    const file = e.target.files[0];
    if (file) {
        if (file.size > 5 * 1024 * 1024) {
            alert('File size must be less than 5MB');
            return;
        }
        currentImageType = 'cover';
        openCropModal(file, 3); // Aspect ratio 3:1 (or whatever ratio X uses for cover)
    }
});

function openCropModal(file, aspectRatio) {
    const modal = document.getElementById('cropModal');
    const canvas = document.getElementById('cropCanvas');
    const reader = new FileReader();
    
    reader.onload = function(e) {
        const img = new Image();
        img.onload = function() {
            // Set canvas size dynamically based on image
            canvas.width = img.width; 
            canvas.height = img.height; 
            const ctx = canvas.getContext('2d');
            ctx.drawImage(img, 0, 0);
            
            if (cropper) {
                cropper.destroy();
            }
            
            // Cropper initialization (Keep this stable)
            cropper = new Cropper(canvas, {
                aspectRatio: aspectRatio,
                viewMode: 1, // Ensures cropper is confined to canvas
                dragMode: 'move',
                autoCropArea: 1,
                // ... other options
            });
            
            modal.classList.remove('hidden');
        };
        img.src = e.target.result;
    };
    
    reader.readAsDataURL(file);
}

function closeCropModal() {
    const modal = document.getElementById('cropModal');
    modal.classList.add('hidden');
    if (cropper) {
        cropper.destroy();
        cropper = null;
    }
    // Clear the file inputs so re-selecting the same file works
    document.getElementById('profileInput').value = ''; 
    document.getElementById('coverInput').value = '';
}

function applyCrop() {
    if (!cropper) return;
    
    const canvas = cropper.getCroppedCanvas({
        // Optimized size for quality/performance
        maxWidth: currentImageType === 'profile' ? 400 : 1500, 
        maxHeight: currentImageType === 'profile' ? 400 : 500,
        fillColor: '#fff',
        imageSmoothingEnabled: true,
        imageSmoothingQuality: 'high',
    });
    
    // Convert to Base64 PNG string
    const croppedImage = canvas.toDataURL('image/png');
    
    if (currentImageType === 'profile') {
        document.getElementById('profilePreview').src = croppedImage;
        document.getElementById('profileImageData').value = croppedImage; // CRITICAL: Sets hidden input
    } else {
        document.getElementById('coverPreview').src = croppedImage;
        document.getElementById('coverImageData').value = croppedImage; // CRITICAL: Sets hidden input
    }
    
    closeCropModal();
}

function saveProfile() {
    // This submits the form, sending the Base64 data to PHP
    document.getElementById('editProfileForm').submit();
}

// Toggle switch styling (Kept as is)
document.querySelectorAll('input[type="checkbox"]').forEach(checkbox => {
    checkbox.addEventListener('change', function() {
        if (this.checked) {
            this.classList.add('bg-blue-500');
            this.classList.remove('bg-gray-300');
        } else {
            this.classList.remove('bg-blue-500');
            this.classList.add('bg-gray-300');
        }
    });
    // Initialize the toggle state on load
    if (checkbox.checked) {
        checkbox.classList.add('bg-blue-500');
        checkbox.classList.remove('bg-gray-300');
    }
});
</script>

<style>
/* ... CSS styles for the toggle switch and cropper remain the same ... */
input[type="checkbox"]:checked::before {
    content: '';
    position: absolute;
    width: 20px;
    height: 20px;
    background: white;
    border-radius: 50%;
    top: 2px;
    right: 2px;
    transition: all 0.2s;
}

input[type="checkbox"]::before {
    content: '';
    position: absolute;
    width: 20px;
    height: 20px;
    background: white;
    border-radius: 50%;
    top: 2px;
    left: 2px;
    transition: all 0.2s;
}

.cropper-view-box,
.cropper-face {
    border-radius: 50%;
}

.cropper-view-box {
    outline: 0;
}
</style>