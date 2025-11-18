<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo e(SITE_NAME); ?> - Connect with the world</title>
    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
</head>
<body class="bg-black text-white">
    <div class="flex min-h-screen">
        
        <!-- Left Side - Logo -->
        <div class="flex-1 hidden lg:flex items-center justify-center">
            <div class="text-blue-500 font-bold" style="font-size: 300px;">𝕁</div>
        </div>
        
        <!-- Right Side - Auth Forms -->
        <div class="flex-1 flex flex-col justify-center p-10">
            <div class="max-w-md w-full">
                <h1 class="text-6xl font-bold mb-12">Happening now</h1>
                
                <?php if (isset($error)): ?>
                    <div class="bg-red-900 bg-opacity-20 border border-red-500 text-red-500 p-3 rounded mb-5">
                        <?php echo e($error); ?>
                    </div>
                <?php endif; ?>
                
                <!-- Login Form -->
                <div id="loginForm" class="auth-form">
                    <h2 class="text-3xl font-bold mb-8">Sign in to JSocial</h2>
                    <form method="POST" action="">
                        <div class="mb-5">
                            <label class="block text-gray-400 mb-2">Email</label>
                            <input type="email" name="email" required 
                                   class="w-full px-4 py-3 bg-black border border-gray-700 rounded text-white focus:border-blue-500 focus:outline-none">
                        </div>
                        <div class="mb-5">
                            <label class="block text-gray-400 mb-2">Password</label>
                            <input type="password" name="password" required 
                                   class="w-full px-4 py-3 bg-black border border-gray-700 rounded text-white focus:border-blue-500 focus:outline-none">
                        </div>
                        <button type="submit" name="login" 
                                class="w-full bg-blue-500 hover:bg-blue-600 text-white font-bold py-3 rounded-full transition mb-3">
                            Sign in
                        </button>
                    </form>
                    
                    <div class="flex items-center my-5">
                        <div class="flex-1 h-px bg-gray-700"></div>
                        <span class="px-4 text-gray-500">or</span>
                        <div class="flex-1 h-px bg-gray-700"></div>
                    </div>
                    
                    <button onclick="showRegisterForm()" 
                            class="w-full border border-gray-600 hover:bg-blue-900 hover:bg-opacity-10 text-blue-500 font-bold py-3 rounded-full transition">
                        Create account
                    </button>
                </div>
                
                <!-- Register Form -->
                <div id="registerForm" class="auth-form hidden">
                    <h2 class="text-3xl font-bold mb-8">Create your account</h2>
                    <form method="POST" action="">
                        <div class="mb-5">
                            <label class="block text-gray-400 mb-2">Username</label>
                            <input type="text" name="username" required minlength="3"
                                   class="w-full px-4 py-3 bg-black border border-gray-700 rounded text-white focus:border-blue-500 focus:outline-none">
                        </div>
                        <div class="mb-5">
                            <label class="block text-gray-400 mb-2">Display Name</label>
                            <input type="text" name="display_name" required 
                                   class="w-full px-4 py-3 bg-black border border-gray-700 rounded text-white focus:border-blue-500 focus:outline-none">
                        </div>
                        <div class="mb-5">
                            <label class="block text-gray-400 mb-2">Email</label>
                            <input type="email" name="email" required 
                                   class="w-full px-4 py-3 bg-black border border-gray-700 rounded text-white focus:border-blue-500 focus:outline-none">
                        </div>
                        <div class="mb-5">
                            <label class="block text-gray-400 mb-2">Password (min 6 characters)</label>
                            <input type="password" name="password" required minlength="6"
                                   class="w-full px-4 py-3 bg-black border border-gray-700 rounded text-white focus:border-blue-500 focus:outline-none">
                        </div>
                        <button type="submit" name="register" 
                                class="w-full bg-blue-500 hover:bg-blue-600 text-white font-bold py-3 rounded-full transition mb-3">
                            Sign up
                        </button>
                    </form>
                    
                    <div class="text-center mt-5 text-gray-500">
                        Already have an account? 
                        <a href="#" onclick="showLoginForm(); return false;" class="text-blue-500 hover:underline">Sign in</a>
                    </div>
                </div>
                
            </div>
        </div>
    </div>

    <script>
        function showRegisterForm() {
            document.getElementById('loginForm').classList.add('hidden');
            document.getElementById('registerForm').classList.remove('hidden');
        }
        
        function showLoginForm() {
            document.getElementById('registerForm').classList.add('hidden');
            document.getElementById('loginForm').classList.remove('hidden');
        }
    </script>
</body>
</html>