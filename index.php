<!DOCTYPE html>
<html lang="en" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>EduReg - Streamlined Education Registration</title>
    <link rel="icon" type="image/png" href="images/edureg_logo.png">
    <script src="https://cdn.tailwindcss.com"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <script>
        tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['Inter', 'sans-serif'],
                    },
                    colors: {
                        primary: {
                            50: '#f0f9ff',
                            100: '#e0f2fe',
                            200: '#bae6fd',
                            300: '#7dd3fc',
                            400: '#38bdf8',
                            500: '#0ea5e9',
                            600: '#0284c7',
                            700: '#0369a1',
                            800: '#075985',
                            900: '#0c4a6e',
                        },
                        dark: {
                            800: '#1e293b',
                            900: '#0f172a',
                        }
                    }
                }
            }
        }
    </script>
</head>
<body x-data="{ mobileMenuOpen: false, darkMode: false }" 
      :class="{ 'dark': darkMode }" 
      class="font-sans bg-gray-50 dark:bg-dark-900 transition-colors duration-200">
    
    <!-- Dark mode toggle button -->
    <button @click="darkMode = !darkMode" 
            class="fixed right-4 bottom-4 z-50 p-3 bg-white dark:bg-dark-800 rounded-full shadow-lg hover:shadow-xl transition-all">
        <svg x-show="!darkMode" xmlns="http://www.w3.org/2000/svg" class="h-6 w-6 text-gray-800" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z" />
        </svg>
        <svg x-show="darkMode" xmlns="http://www.w3.org/2000/svg" class="h-6 w-6 text-yellow-300" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z" />
        </svg>
    </button>

    <!-- Header/Navigation -->
    <header class="sticky top-0 z-50 bg-white dark:bg-dark-800 shadow-sm">
        <div class="container mx-auto px-4 py-4 flex justify-between items-center">
            <!-- Logo -->
            <a href="#" class="flex items-center space-x-2">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-8 w-8 text-primary-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
                </svg>
                <span class="text-xl font-bold text-gray-800 dark:text-white">Edu<span class="text-primary-600">Reg</span></span>
            </a>

            <!-- Desktop Navigation - All items on right -->
            <nav class="hidden md:flex items-center space-x-8">
                <a href="#home" class="text-gray-600 dark:text-gray-300 hover:text-primary-600 dark:hover:text-primary-400 font-medium transition">Home</a>
                <a href="#about" class="text-gray-600 dark:text-gray-300 hover:text-primary-600 dark:hover:text-primary-400 font-medium transition">About</a>
                <a href="#contact" class="text-gray-600 dark:text-gray-300 hover:text-primary-600 dark:hover:text-primary-400 font-medium transition">Contact</a>
                <a href="login.php" class="bg-primary-600 hover:bg-primary-700 text-white px-4 py-2 rounded-lg font-medium transition">
                    Login
                </a>
            </nav>

            <!-- Mobile menu button -->
            <button @click="mobileMenuOpen = !mobileMenuOpen" class="md:hidden text-gray-600 dark:text-gray-300 hover:text-primary-600">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                </svg>
            </button>
        </div>

        <!-- Mobile Navigation -->
        <div x-show="mobileMenuOpen" @click.away="mobileMenuOpen = false" 
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0 scale-95"
             x-transition:enter-end="opacity-100 scale-100"
             x-transition:leave="transition ease-in duration-150"
             x-transition:leave-start="opacity-100 scale-100"
             x-transition:leave-end="opacity-0 scale-95"
             class="md:hidden absolute top-full left-0 right-0 bg-white dark:bg-dark-800 shadow-lg rounded-b-lg py-2 px-4">
            <a href="#home" class="block py-2 text-gray-600 dark:text-gray-300 hover:text-primary-600 dark:hover:text-primary-400 font-medium transition">Home</a>
            <a href="#about" class="block py-2 text-gray-600 dark:text-gray-300 hover:text-primary-600 dark:hover:text-primary-400 font-medium transition">About</a>
            <a href="#contact" class="block py-2 text-gray-600 dark:text-gray-300 hover:text-primary-600 dark:hover:text-primary-400 font-medium transition">Contact</a>
            <a href="login.html" class="block w-full mt-2 bg-primary-600 hover:bg-primary-700 text-white px-4 py-2 rounded-lg font-medium text-center transition">
                Login
            </a>
        </div>
    </header>

    <!-- Hero Section with Background Image -->
    <section id="home" class="relative py-16 md:py-24">
        <!-- Background Image with Blue Overlay -->
        <div class="absolute inset-0 z-0">
            <img src="https://images.unsplash.com/photo-1523050854058-8df90110c9f1?ixlib=rb-1.2.1&auto=format&fit=crop&w=1600&q=80" 
                 alt="Students learning" 
                 class="w-full h-full object-cover">
            <div class="absolute inset-0 bg-primary-700 opacity-75"></div>
        </div>
        
        <div class="container mx-auto px-4 relative z-10 flex flex-col md:flex-row items-center justify-between">
           <div class="md:w-1/2 mb-10 md:mb-0 text-white md:pe-12 md:ps-12"> 
                <h1 class="text-4xl md:text-5xl font-bold leading-tight mb-4">
                    Streamline Your <span class="text-primary-200">Education Registration</span> Process
                </h1>
                <p class="text-lg text-primary-100 mb-8">
                    EduReg simplifies student enrollment, course registration, and academic management for institutions and learners alike.
                </p>
                <div class="flex flex-col sm:flex-row space-y-4 sm:space-y-0 sm:space-x-4">
                    <a href="#contact" class="bg-white hover:bg-gray-100 text-primary-600 px-6 py-3 rounded-lg font-medium text-center transition">
                        Get Started
                    </a>
                    <a href="#about" class="border border-white text-white hover:bg-white hover:bg-opacity-10 px-6 py-3 rounded-lg font-medium text-center transition">
                        Learn More
                    </a>
                </div>
            </div>
            <div class="md:w-1/2 flex justify-center md:pl-4">
                <img src="https://images.unsplash.com/photo-1522202176988-66273c2fd55f?ixlib=rb-1.2.1&auto=format&fit=crop&w=500&q=80" 
                    alt="Education platform" 
                    class="rounded-xl shadow-xl w-full max-w-md">
            </div>
        </div>
    </section>

    <!-- Features Section -->
    <section class="py-16 bg-white dark:bg-dark-800">
        <div class="container mx-auto px-4">
            <div class="text-center mb-16">
                <h2 class="text-3xl font-bold text-gray-800 dark:text-white mb-4">Key Features</h2>
                <p class="text-gray-600 dark:text-gray-300 max-w-2xl mx-auto">
                    Comprehensive solutions for educational institutions to manage their academic processes.
                </p>
            </div>
            
            <div class="grid md:grid-cols-3 gap-8">
                <!-- Feature 1 -->
                <div class="bg-gray-50 dark:bg-dark-900 p-6 rounded-xl hover:shadow-md transition">
                    <div class="w-12 h-12 bg-primary-100 dark:bg-primary-900 rounded-lg flex items-center justify-center mb-4">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6 text-primary-600 dark:text-primary-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" />
                        </svg>
                    </div>
                    <h3 class="text-xl font-semibold text-gray-800 dark:text-white mb-2">Student Registration</h3>
                    <p class="text-gray-600 dark:text-gray-300">
                        Effortless enrollment process for students with automated verification and document collection.
                    </p>
                </div>
                
                <!-- Feature 2 -->
                <div class="bg-gray-50 dark:bg-dark-900 p-6 rounded-xl hover:shadow-md transition">
                    <div class="w-12 h-12 bg-primary-100 dark:bg-primary-900 rounded-lg flex items-center justify-center mb-4">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6 text-primary-600 dark:text-primary-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                        </svg>
                    </div>
                    <h3 class="text-xl font-semibold text-gray-800 dark:text-white mb-2">Course Management</h3>
                    <p class="text-gray-600 dark:text-gray-300">
                        Comprehensive tools to create, schedule, and manage courses with real-time availability tracking.
                    </p>
                </div>
                
                <!-- Feature 3 -->
                <div class="bg-gray-50 dark:bg-dark-900 p-6 rounded-xl hover:shadow-md transition">
                    <div class="w-12 h-12 bg-primary-100 dark:bg-primary-900 rounded-lg flex items-center justify-center mb-4">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6 text-primary-600 dark:text-primary-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </div>
                    <h3 class="text-xl font-semibold text-gray-800 dark:text-white mb-2">Instructor Management</h3>
                    <p class="text-gray-600 dark:text-gray-300">
                        Secure and efficient system for recording, managing, and assigning instructor for student registration.
                    </p>
                </div>
            </div>
        </div>
    </section>

    <!-- About Section -->
    <section id="about" class="py-16 bg-gray-50 dark:bg-dark-900">
        <div class="container mx-auto px-4">
            <div class="flex flex-col md:flex-row items-center">
                <div class="md:w-1/2 mb-10 md:mb-0 md:pr-10">
                    <img src="https://images.unsplash.com/photo-1522202176988-66273c2fd55f?ixlib=rb-1.2.1&auto=format&fit=crop&w=500&q=80" 
                         alt="Team working" 
                         class="rounded-xl shadow-lg w-full">
                </div>
                <div class="md:w-1/2">
                    <h2 class="text-3xl font-bold text-gray-800 dark:text-white mb-6">About EduReg</h2>
                    <p class="text-gray-600 dark:text-gray-300 mb-4">
                        Founded in 2025, EduReg was created to address the challenges educational institutions face in managing student enrollments and course registrations. Our team of educators and technologists came together to build a solution that simplifies these processes while maintaining flexibility for diverse institutional needs.
                    </p>
                    <p class="text-gray-600 dark:text-gray-300 mb-6">
                        Today, we serve over many institutions, helping them streamline their operations and provide better experiences for their students.
                    </p>
                    <div class="flex flex-wrap gap-4">
                        <div class="bg-white dark:bg-dark-800 p-4 rounded-lg shadow-sm flex-1 min-w-[120px]">
                            <div class="text-2xl font-bold text-primary-600 dark:text-primary-400 mb-1">200+</div>
                            <div class="text-gray-600 dark:text-gray-300 text-sm">Institutions</div>
                        </div>
                        <div class="bg-white dark:bg-dark-800 p-4 rounded-lg shadow-sm flex-1 min-w-[120px]">
                            <div class="text-2xl font-bold text-primary-600 dark:text-primary-400 mb-1">1M+</div>
                            <div class="text-gray-600 dark:text-gray-300 text-sm">Students</div>
                        </div>
                        <div class="bg-white dark:bg-dark-800 p-4 rounded-lg shadow-sm flex-1 min-w-[120px]">
                            <div class="text-2xl font-bold text-primary-600 dark:text-primary-400 mb-1">24/7</div>
                            <div class="text-gray-600 dark:text-gray-300 text-sm">Support</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Contact Section -->
    <section id="contact" class="py-16 bg-white dark:bg-dark-800">
        <div class="container mx-auto px-4">
            <div class="text-center mb-12">
                <h2 class="text-3xl font-bold text-gray-800 dark:text-white mb-4">Contact Us</h2>
                <p class="text-gray-600 dark:text-gray-300 max-w-2xl mx-auto">
                    Reach out to us through any of these channels for more information or support.
                </p>
            </div>
            
            <div class="flex flex-col lg:flex-row gap-8">
                <!-- Contact Info Blocks -->
                <div class="lg:w-1/2 space-y-6">
                    <!-- Contact 1 -->
                    <div class="bg-gray-50 dark:bg-dark-900 rounded-xl p-6 flex items-start">
                        <div class="bg-primary-100 dark:bg-primary-900 p-3 rounded-lg mr-4">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6 text-primary-600 dark:text-primary-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z" />
                            </svg>
                        </div>
                        <div>
                            <h4 class="font-medium text-gray-800 dark:text-white">Phone Support</h4>
                            <p class="text-gray-600 dark:text-gray-300">09566888221</p>
                            <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">Monday-Friday, 9am-5pm EST</p>
                        </div>
                    </div>
                    
                    <!-- Contact 2 -->
                    <div class="bg-gray-50 dark:bg-dark-900 rounded-xl p-6 flex items-start">
                        <div class="bg-primary-100 dark:bg-primary-900 p-3 rounded-lg mr-4">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6 text-primary-600 dark:text-primary-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                            </svg>
                        </div>
                        <div>
                            <h4 class="font-medium text-gray-800 dark:text-white">Email Support</h4>
                            <p class="text-gray-600 dark:text-gray-300">edureg_support@gmail.com</p>
                            <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">Response within 24 hours</p>
                        </div>
                    </div>
                    
                    <!-- Contact 3 -->
                    <div class="bg-gray-50 dark:bg-dark-900 rounded-xl p-6 flex items-start">
                        <div class="bg-primary-100 dark:bg-primary-900 p-3 rounded-lg mr-4">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6 text-primary-600 dark:text-primary-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                            </svg>
                        </div>
                        <div>
                            <h4 class="font-medium text-gray-800 dark:text-white">Headquarters</h4>
                            <p class="text-gray-600 dark:text-gray-300">Brgy. Del Remedio</p>
                            <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">San Pablo City, Laguna</p>
                        </div>
                    </div>
                    
                    <!-- Contact 4 -->
                    <div class="bg-gray-50 dark:bg-dark-900 rounded-xl p-6 flex items-start">
                        <div class="bg-primary-100 dark:bg-primary-900 p-3 rounded-lg mr-4">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6 text-primary-600 dark:text-primary-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 5.636l-3.536 3.536m0 5.656l3.536 3.536M9.172 9.172L5.636 5.636m3.536 9.192l-3.536 3.536M21 12a9 9 0 11-18 0 9 9 0 0118 0zm-5 0a4 4 0 11-8 0 4 4 0 018 0z" />
                            </svg>
                        </div>
                        <div>
                            <h4 class="font-medium text-gray-800 dark:text-white">Technical Support</h4>
                            <p class="text-gray-600 dark:text-gray-300">edureg_support@gmail.com</p>
                            <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">24/7 emergency support</p>
                        </div>
                    </div>
                </div>
                
                <!-- Contact Form -->
                <div class="lg:w-1/2 bg-gray-50 dark:bg-dark-900 rounded-xl p-8">
                    <h3 class="text-2xl font-semibold text-gray-800 dark:text-white mb-6">Send Us a Message</h3>
                    <form id="contactForm" class="space-y-4" onsubmit="submitForm(event)">
                        <div>
                            <label for="name" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Name</label>
                            <input type="text" id="name" name="name" required class="w-full px-4 py-2 border border-gray-300 dark:border-gray-600 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-primary-500 dark:bg-dark-800 dark:text-white">
                        </div>
                        <div>
                            <label for="email" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Email</label>
                            <input type="email" id="email" name="email" required class="w-full px-4 py-2 border border-gray-300 dark:border-gray-600 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-primary-500 dark:bg-dark-800 dark:text-white">
                        </div>
                        <div>
                            <label for="subject" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Subject</label>
                            <input type="text" id="subject" name="subject" required class="w-full px-4 py-2 border border-gray-300 dark:border-gray-600 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-primary-500 dark:bg-dark-800 dark:text-white">
                        </div>
                        <div>
                            <label for="message" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Message</label>
                            <textarea id="message" name="message" rows="4" required class="w-full px-4 py-2 border border-gray-300 dark:border-gray-600 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-primary-500 dark:bg-dark-800 dark:text-white"></textarea>
                        </div>
                        <button type="submit" class="w-full bg-primary-600 hover:bg-primary-700 text-white px-6 py-3 rounded-lg font-medium transition">
                            Send Message
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="bg-gray-800 dark:bg-dark-900 text-white py-12">
        <div class="container mx-auto px-4">
            <div class="grid md:grid-cols-3 gap-8">
                <div>
                    <a href="#" class="flex items-center space-x-2 mb-4">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-8 w-8 text-primary-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
                        </svg>
                        <span class="text-xl font-bold">Edu<span class="text-primary-400">Reg</span></span>
                    </a>
                    <p class="text-gray-400">
                        Streamlining education registration processes for institutions worldwide.
                    </p>
                </div>
                
                <div>
                    <h4 class="text-lg font-semibold mb-4">Quick Links</h4>
                    <ul class="space-y-2">
                        <li><a href="#home" class="text-gray-400 hover:text-white transition">Home</a></li>
                        <li><a href="#about" class="text-gray-400 hover:text-white transition">About</a></li>
                        <li><a href="#contact" class="text-gray-400 hover:text-white transition">Contact</a></li>
                        <li><a href="/login" class="text-gray-400 hover:text-white transition">Login</a></li>
                    </ul>
                </div>
                
                <div>
                    <h4 class="text-lg font-semibold mb-4">Features</h4>
                    <ul class="space-y-2">
                        <li><a href="#" class="text-gray-400 hover:text-white transition">Student Registration</a></li>
                        <li><a href="#" class="text-gray-400 hover:text-white transition">Course Management</a></li>
                        <li><a href="#" class="text-gray-400 hover:text-white transition">Instructor Management</a></li>
                    </ul>
                </div>
            </div>
            
            <div class="border-t border-gray-700 mt-8 pt-8 text-center text-gray-400 text-sm">
                <p>© 2023 EduReg. All rights reserved.</p>
            </div>
        </div>
    </footer>

    <script>
        function submitForm(event) {
            event.preventDefault();
            const form = event.target;
            const formData = new FormData(form);
            const submitButton = form.querySelector('button[type="submit"]');
            
            // Show loading state
            submitButton.disabled = true;
            submitButton.innerHTML = 'Sending...';
            
            fetch('functions/send_email.php', {
                method: 'POST',
                body: formData
            })
            .then(response => {
                if (!response.ok) {
                    return response.text().then(text => { throw new Error(text) });
                }
                return response.text();
            })
            .then(message => {
                alert(message);
                form.reset();
            })
            .catch(error => {
                alert(error.message);
            })
            .finally(() => {
                submitButton.disabled = false;
                submitButton.innerHTML = 'Send Message';
            });
        }
    </script>
</body>
</html>