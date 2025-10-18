<!DOCTYPE html>
<html lang="en" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login</title>
    <link rel="icon" type="image/png" href="images/edureg_logo.png">
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="css/login.css">
</head>
<body class="h-full font-['Poppins'] bg-gray-100" x-data="{ loaded: false }" x-init="setTimeout(() => loaded = true, 100)">
    <div class="min-h-full flex items-center justify-center p-4">
        <div x-show="loaded" x-transition:enter="slide-in-container" 
             class="w-full max-w-6xl bg-white rounded-2xl shadow-xl overflow-hidden flex flex-col lg:flex-row h-[600px]">
            
            <!-- Image side -->
            <div class="hidden lg:block lg:w-1/2 relative">
                <img src="https://images.unsplash.com/photo-1541178735493-479c1a27ed24?ixlib=rb-4.0.3&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8fA%3D%3D&auto=format&fit=crop&w=1000&q=80" 
                     alt="Students learning"
                     class="absolute inset-0 w-full h-full object-cover">
                <div class="absolute inset-0 image-overlay flex items-center">
                    <div class="p-12 text-white">
                        <div x-show="loaded" x-transition:enter="slide-in-left delay-100" class="flex items-center mb-8">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-12 w-12 text-white logo-wave" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 3v2m6-2v2M9 19v2m6-2v2M5 9H3m2 6H3m18-6h-2m2 6h-2M7 19h10a2 2 0 002-2V7a2 2 0 00-2-2H7a2 2 0 00-2 2v10a2 2 0 002 2zM9 9h6v6H9V9z" />
                            </svg>
                            <span class="ml-3 text-3xl font-bold">EduReg</span>
                        </div>
                        <h2 x-show="loaded" x-transition:enter="slide-in-left delay-200" class="text-4xl font-bold mb-6">Student Registration System</h2>
                        <p x-show="loaded" x-transition:enter="slide-in-left delay-300" class="text-blue-100 text-lg mb-8">Manage your academic journey in one place. Access courses and registration tools.</p>
                        <div x-show="loaded" x-transition:enter="slide-in-left delay-400" class="flex items-center">
                            <div class="w-12 h-1 bg-blue-300 mr-4"></div>
                            <span class="text-blue-200">Secure Login Portal</span>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Form side -->
            <div class="w-full lg:w-1/2 p-8 sm:p-12 flex flex-col justify-center" x-data="login()">
                <div x-show="loaded" x-transition:enter="slide-in-right delay-200" class="text-center mb-8">
                    <h1 class="text-3xl font-bold text-gray-800">Login Portal</h1>
                    <p class="text-gray-600 mt-2">Enter your credentials to access the portal</p>
                </div>

                <div x-show="errorMessage" x-transition class="mb-6 p-4 bg-red-50 text-red-700 rounded-lg text-sm border border-red-200">
                    <span x-text="errorMessage"></span>
                </div>
                
                <form class="space-y-6" @submit.prevent="login">
                    <div x-show="loaded" x-transition:enter="slide-in-right delay-300">
                        <label for="email" class="block text-sm font-medium text-gray-700 mb-1">Email</label>
                        <input type="email" id="email" name="email" required x-model="email"
                            class="block w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all"
                            placeholder="your.email@university.edu">
                    </div>
                    
                    <div x-show="loaded" x-transition:enter="slide-in-right delay-400">
                        <label for="password" class="block text-sm font-medium text-gray-700 mb-1">Password</label>
                        <div class="relative">
                            <input :type="showPassword ? 'text' : 'password'" id="password" name="password" required x-model="password"
                                class="block w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all pr-10">
                            <button type="button" @click="showPassword = !showPassword"
                                class="absolute inset-y-0 right-0 pr-3 flex items-center text-gray-500 hover:text-gray-700">
                                <i :class="showPassword ? 'fas fa-eye-slash' : 'fas fa-eye'" class="text-gray-400 hover:text-gray-600"></i>
                            </button>
                        </div>
                    </div>
                    
                    <div x-show="loaded" x-transition:enter="slide-in-right delay-500" class="flex items-center justify-between">
                        <div class="flex items-center">
                            <input id="remember-me" name="remember-me" type="checkbox" x-model="rememberMe"
                                   class="h-4 w-4 text-blue-600 focus:ring-blue-500 border-gray-300 rounded">
                            <label for="remember-me" class="ml-2 block text-sm text-gray-700">Remember this device</label>
                        </div>
                        
                        <a href="forgot_password.php" class="text-sm font-medium text-blue-600 hover:text-blue-500 transition-colors">Forgot password?</a>
                    </div>
                    
                    <div x-show="loaded" x-transition:enter="slide-in-right delay-600" class="pt-2">
                        <button type="submit"
                                class="w-full py-3 px-4 bg-blue-600 hover:bg-blue-700 text-white font-medium rounded-lg shadow-sm focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500 transition-all"
                                :disabled="isLoading">
                            <span x-show="!isLoading">Sign In to Portal</span>
                            <span x-show="isLoading">Signing In...</span>
                        </button>
                    </div>
                </form>
                
                <div x-show="loaded" x-transition:enter="slide-in-right delay-700" class="mt-8 pt-6 border-t border-gray-200">
                    <p class="text-sm text-gray-600 text-center">
                        New student? <a href="signup.php" class="font-medium text-blue-600 hover:text-blue-500 transition-colors">Create your account</a>
                    </p>
                    <p class="text-xs text-gray-500 text-center mt-4">
                        Need assistance? Contact <a href="mailto:edureg_support@gmail.com" class="text-blue-600 hover:text-blue-500 transition-colors">edureg_support@gmail.com</a>
                    </p>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js" defer></script>
    
    <script>
        document.addEventListener('alpine:init', () => {
            Alpine.data('login', function() {
                return {
                    email: '',
                    password: '',
                    rememberMe: false,
                    showPassword: false,
                    errorMessage: '',
                    isLoading: false,

                    async login() {
                        this.isLoading = true;
                        this.errorMessage = '';
                        
                        try {
                            const response = await fetch('functions/login.php', {
                                method: 'POST',
                                headers: {
                                    'Content-Type': 'application/json'
                                },
                                body: JSON.stringify({
                                    email: this.email,
                                    password: this.password,
                                    rememberMe: this.rememberMe
                                })
                            });

                            const responseClone = response.clone();
                            
                            try {
                                const data = await responseClone.json();
                                
                                if (!response.ok) {
                                    throw new Error(data.message || 'Login failed');
                                }

                                switch(data.role) {
                                    case 'student':
                                        window.location.href = 'student_dashboard.php';
                                        break;
                                    case 'instructor':
                                        window.location.href = 'instructor_dashboard.php';
                                        break;
                                    case 'administrator':
                                        window.location.href = 'admin_dashboard.php';
                                        break;
                                    default:
                                        throw new Error('Unknown user role');
                                }
                            } catch (jsonError) {
                                const text = await response.text();
                                throw new Error(text || 'Invalid server response');
                            }
                        } catch (error) {
                            this.errorMessage = 'Wrong email or password'; // Always show same message for security
                            console.error('Login error:', error);
                        } finally {
                            this.isLoading = false;
                        }
                    }
                };
            });
        });
    </script>
</body>
</html>