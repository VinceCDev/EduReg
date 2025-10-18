<!DOCTYPE html>
<html lang="en" class="h-full">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Forgot Password</title>
  <link rel="icon" type="image/png" href="images/edureg_logo.png">
  <script src="https://cdn.tailwindcss.com"></script>
  <script src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js" defer></script>
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet" />
<link rel="stylesheet" href="css/forgot_password.css">
</head>
<body class="h-full font-['Poppins'] bg-gray-100" x-data="forgotPassword">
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
            <p class="text-blue-100 text-lg mb-8" x-show="loaded" x-transition:enter="slide-in-left delay-300">Manage your academic journey in one place. Access courses and registration tools.</p>
            <div class="flex items-center" x-show="loaded" x-transition:enter="slide-in-left delay-400">
              <div class="w-12 h-1 bg-blue-300 mr-4"></div>
              <span class="text-blue-200">Secure Student Portal</span>
            </div>
          </div>
        </div>
      </div>

      <!-- Right Side: Forgot Password Form -->
      <div class="w-full lg:w-1/2 p-8 sm:p-12 flex flex-col justify-center">
        <div x-show="loaded" x-transition:enter="slide-in-right delay-200" class="text-center mb-8">
          <h1 class="text-3xl font-bold text-gray-800">Forgot Your Password?</h1>
          <p class="text-gray-600 mt-2">Enter your registered email to reset your password.</p>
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

          <div x-show="loaded" x-transition:enter="slide-in-right delay-300">
            <label for="email" class="block text-sm font-medium text-gray-700 mb-1">Email Address</label>
            <input type="email" id="email" x-model="email" required
              class="block w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all"
              placeholder="you@example.com"
              :class="{'border-red-300': emailError}">
            <p x-show="emailError" x-text="emailError" class="mt-1 text-sm text-red-600"></p>
          </div>

          <div x-show="loaded" x-transition:enter="slide-in-right delay-600">
            <button type="submit"
              class="w-full py-3 px-4 bg-blue-600 hover:bg-blue-700 text-white font-medium rounded-lg shadow-sm focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500 transition-all"
              :disabled="isSubmitting"
              :class="{'opacity-75 cursor-not-allowed': isSubmitting}">
              <span x-show="!isSubmitting">Send Password Reset Link</span>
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
            <a href="login.php" class="font-medium text-blue-600 hover:text-blue-500 transition-colors">Return to Login</a>
          </p>
          <p class="text-xs text-gray-500 text-center mt-4">
            Need help? Contact 
            <a href="mailto:edureg_support@gmail.com" class="text-blue-600 hover:text-blue-500 transition-colors">edureg_support@gmail.com</a>
          </p>
        </div>
      </div>
    </div>
  </div>

  <script>
    document.addEventListener('alpine:init', () => {
      Alpine.data('forgotPassword', () => ({
        loaded: false,
        email: '',
        emailError: '',
        errorMessage: '',
        successMessage: '',
        isSubmitting: false,

        init() {
          // Initialize component
          this.$nextTick(() => {
            setTimeout(() => {
              this.loaded = true;
            }, 100);
          });
        },

        validateEmail() {
          const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
          this.emailError = '';
          
          if (!this.email.trim()) {
            this.emailError = 'Email is required';
            return false;
          }
          
          if (!emailRegex.test(this.email)) {
            this.emailError = 'Please enter a valid email address';
            return false;
          }
          
          return true;
        },

        async submitForm() {
          // Clear previous messages
          this.errorMessage = '';
          this.successMessage = '';
          
          // Validate form
          if (!this.validateEmail()) {
            return;
          }

          this.isSubmitting = true;

          try {
            const response = await fetch('functions/forgot_password_processor.php', {
              method: 'POST',
              headers: {
                'Content-Type': 'application/json',
              },
              body: JSON.stringify({
                email: this.email
              })
            });

            const data = await response.json();

            if (!response.ok) {
              throw new Error(data.message || 'Failed to process your request');
            }

            if (data.success) {
              this.successMessage = data.message || 'Password reset link has been sent to your email.';
              this.email = '';
            } else {
              this.errorMessage = data.message || 'Failed to send password reset link.';
            }
          } catch (error) {
            console.error('Error:', error);
            this.errorMessage = error.message || 'An error occurred while processing your request.';
          } finally {
            this.isSubmitting = false;
          }
        }
      }));
    });
  </script>
</body>
</html>