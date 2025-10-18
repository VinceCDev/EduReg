<!DOCTYPE html>
<html lang="en" class="h-full">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Reset Password</title>
  <link rel="icon" type="image/png" href="images/edureg_logo.png">
  <script src="https://cdn.tailwindcss.com"></script>
  <script src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js" defer></script>
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet" />
  <style>
    [x-cloak] { display: none !important; }
    .slide-in-container {
      animation: slideIn 0.5s ease-out forwards;
    }
    .slide-in-left {
      animation: slideInLeft 0.5s ease-out forwards;
    }
    .slide-in-right {
      animation: slideInRight 0.5s ease-out forwards;
    }
    @keyframes slideIn {
      from { opacity: 0; transform: translateY(20px); }
      to { opacity: 1; transform: translateY(0); }
    }
    @keyframes slideInLeft {
      from { opacity: 0; transform: translateX(-20px); }
      to { opacity: 1; transform: translateX(0); }
    }
    @keyframes slideInRight {
      from { opacity: 0; transform: translateX(20px); }
      to { opacity: 1; transform: translateX(0); }
    }
    .image-overlay {
      background: linear-gradient(135deg, rgba(30, 58, 138, 0.8) 0%, rgba(29, 78, 216, 0.8) 100%);
    }
    .logo-wave {
      animation: wave 2s infinite ease-in-out;
    }
    @keyframes wave {
      0%, 100% { transform: rotate(0deg); }
      25% { transform: rotate(5deg); }
      75% { transform: rotate(-5deg); }
    }
    .password-toggle {
      position: absolute;
      right: 10px;
      top: 50%;
      transform: translateY(-50%);
      cursor: pointer;
    }
  </style>
</head>
<body class="h-full font-['Poppins'] bg-gray-100" x-data="resetPassword">
  <div class="min-h-full flex items-center justify-center p-4">
    <div x-show="loaded" x-transition:enter="slide-in-container" class="w-full max-w-6xl bg-white rounded-2xl shadow-xl overflow-hidden flex flex-col lg:flex-row h-[600px]">
      
      <!-- Image Side -->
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
            <h2 class="text-4xl font-bold mb-6" x-show="loaded" x-transition:enter="slide-in-left delay-200">Student Registration System</h2>
            <p class="text-blue-100 text-lg mb-8" x-show="loaded" x-transition:enter="slide-in-left delay-300">Manage your academic journey in one place. Access courses, ,and registration tools.</p>
            <div class="flex items-center" x-show="loaded" x-transition:enter="slide-in-left delay-400">
              <div class="w-12 h-1 bg-blue-300 mr-4"></div>
              <span class="text-blue-200">Secure Student Portal</span>
            </div>
          </div>
        </div>
      </div>

      <!-- Right Side: Reset Password Form -->
      <div class="w-full lg:w-1/2 p-8 sm:p-12 flex flex-col justify-center">
        <div x-show="loaded" x-transition:enter="slide-in-right delay-200" class="text-center mb-8">
          <h1 class="text-3xl font-bold text-gray-800">Reset Your Password</h1>
          <p class="text-gray-600 mt-2">Create a new password for your account.</p>
        </div>

        <form class="space-y-6" @submit.prevent="submitForm">
          <!-- Success Message -->
          <div x-show="successMessage" x-transition class="p-4 mb-4 text-sm text-green-700 bg-green-100 rounded-lg">
            <p x-text="successMessage"></p>
          </div>
          
          <!-- Error Message -->
          <div x-show="errorMessage" x-transition class="p-4 mb-4 text-sm text-red-700 bg-red-100 rounded-lg">
            <p x-text="errorMessage"></p>
          </div>

          <!-- Hidden token field (would be populated from URL in a real implementation) -->
          <input type="hidden" x-model="token">

          <div x-show="loaded" x-transition:enter="slide-in-right delay-300" class="relative">
            <label for="newPassword" class="block text-sm font-medium text-gray-700 mb-1">New Password</label>
            <input :type="showNewPassword ? 'text' : 'password'" id="newPassword" x-model="newPassword" required
              class="block w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all pr-10"
              placeholder="Enter new password"
              :class="{'border-red-300': passwordError}">
            <span @click="showNewPassword = !showNewPassword" class="password-toggle">
              <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
              </svg>
            </span>
            <p x-show="passwordError" x-text="passwordError" class="mt-1 text-sm text-red-600"></p>
            <p class="mt-1 text-xs text-gray-500">
              Password must be at least 8 characters long and contain a mix of letters, numbers, and symbols.
            </p>
          </div>

          <div x-show="loaded" x-transition:enter="slide-in-right delay-400" class="relative">
            <label for="confirmPassword" class="block text-sm font-medium text-gray-700 mb-1">Confirm Password</label>
            <input :type="showConfirmPassword ? 'text' : 'password'" id="confirmPassword" x-model="confirmPassword" required
              class="block w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all pr-10"
              placeholder="Retype new password"
              :class="{'border-red-300': confirmPasswordError}">
            <span @click="showConfirmPassword = !showConfirmPassword" class="password-toggle">
              <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
              </svg>
            </span>
            <p x-show="confirmPasswordError" x-text="confirmPasswordError" class="mt-1 text-sm text-red-600"></p>
          </div>

          <div x-show="loaded" x-transition:enter="slide-in-right delay-600">
            <button type="submit"
              class="w-full py-3 px-4 bg-blue-600 hover:bg-blue-700 text-white font-medium rounded-lg shadow-sm focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500 transition-all"
              :disabled="isSubmitting"
              :class="{'opacity-75 cursor-not-allowed': isSubmitting}">
              <span x-show="!isSubmitting">Reset Password</span>
              <span x-show="isSubmitting">
                <svg class="animate-spin -ml-1 mr-2 h-4 w-4 text-white inline" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                  <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                  <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                </svg>
                Processing...
              </span>
            </button>
          </div>
        </form>

        <div x-show="loaded" x-transition:enter="slide-in-right delay-700" class="mt-8 pt-6 border-t border-gray-200">
          <p class="text-sm text-gray-600 text-center">
            Remember your password? 
            <a href="login.html" class="font-medium text-blue-600 hover:text-blue-500 transition-colors">Return to Login</a>
          </p>
          <p class="text-xs text-gray-500 text-center mt-4">
            Need help? Contact 
            <a href="mailto:edureg_support@gmail.com" class="text-blue-600 hover:text-blue-500 transition-colors">edureg_support@gmail.com</a>
          </p>
        </div>
      </div>
    </div>
  </div>

 <!-- Add this script to your HTML head -->
<script>
    document.addEventListener('alpine:init', () => {
        Alpine.data('resetPassword', () => ({
            loaded: false,
            token: '',
            newPassword: '',
            confirmPassword: '',
            showNewPassword: false,
            showConfirmPassword: false,
            passwordError: '',
            confirmPasswordError: '',
            errorMessage: '',
            successMessage: '',
            isSubmitting: false,

            init() {
                // Get token from URL
                const urlParams = new URLSearchParams(window.location.search);
                this.token = urlParams.get('token');
                
                if (!this.token) {
                    this.errorMessage = 'Invalid password reset link. Please request a new one.';
                }

                setTimeout(() => {
                    this.loaded = true;
                }, 100);
            },

            validatePassword() {
                this.passwordError = '';
                this.confirmPasswordError = '';
                let isValid = true;
                
                if (!this.newPassword.trim()) {
                    this.passwordError = 'Password is required';
                    isValid = false;
                } else if (this.newPassword.length < 8) {
                    this.passwordError = 'Password must be at least 8 characters';
                    isValid = false;
                }
                
                if (!this.confirmPassword.trim()) {
                    this.confirmPasswordError = 'Please confirm your password';
                    isValid = false;
                } else if (this.newPassword !== this.confirmPassword) {
                    this.confirmPasswordError = 'Passwords do not match';
                    isValid = false;
                }
                
                return isValid;
            },

            async submitForm() {
                this.errorMessage = '';
                this.successMessage = '';
                
                if (!this.validatePassword()) {
                    return;
                }

                if (!this.token) {
                    this.errorMessage = 'Invalid reset token';
                    return;
                }

                this.isSubmitting = true;

                try {
                    const response = await fetch('functions/reset_password_processor.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                        },
                        body: JSON.stringify({
                            token: this.token,
                            newPassword: this.newPassword,
                            confirmPassword: this.confirmPassword
                        })
                    });

                    const data = await response.json();

                    if (!response.ok) {
                        throw new Error(data.message || 'Failed to reset password');
                    }

                    this.successMessage = data.message || 'Password reset successful! Redirecting to login...';
                    setTimeout(() => window.location.href = 'login.php', 3000);
                } catch (error) {
                    console.error('Error:', error);
                    this.errorMessage = error.message || 'An error occurred while resetting your password';
                } finally {
                    this.isSubmitting = false;
                }
            }
        }));
    });
</script>
</body>
</html>