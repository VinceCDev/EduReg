<?php
session_start();

// Check if user is logged in and has student role
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'student') {
    header('Location: login.php');
    exit;
}

// Get user data from session
$userEmail = $_SESSION['user']['email'];
$userName = $_SESSION['user']['name'] ?? 'Student';
$userRole = $_SESSION['user']['role'];
?>

<!DOCTYPE html>
<html lang="en" x-data="{
    darkMode: false, 
    sidebarOpen: false, 
    profileOpen: false, 
    notificationsOpen: false,
    openCourses: [],
    registeredCourses: [],
    selectedCourses: [],
    registrationFormOpen: false,
    studentProgram: '',
    loading: true,
    studentInfo: {}, 
    logoutModalOpen: false,
    error: null,
    notification: {
        show: false,
        type: 'info',
        message: ''
    },
    notificationTimeout: null,
    selectedSemester: '',
    selectedYear: '',
    searchQuery: '',
    filterOptions: {
        semesters: [],
        years: []
    },
    isSearching: false,
    
    debounce(func, wait) {
        let timeout;
        return function(...args) {
            const context = this;
            clearTimeout(timeout);
            timeout = setTimeout(() => func.apply(context, args), wait);
        };
    },

    async applyFilters() {
        try {
            // Build filter parameters
            const params = new URLSearchParams();
            if (this.selectedSemester) params.append('semester', this.selectedSemester);
            if (this.selectedYear) params.append('year', this.selectedYear);
            
            const response = await fetch(`functions/get_registered_courses.php?${params.toString()}`, {
                headers: { 'Accept': 'application/json' }
            });
            
            if (!response.ok) {
                throw new Error('Failed to fetch registered courses');
            }
            
            const data = await response.json();
            if (data.success) {
                this.registeredCourses = data.registeredCourses;
                // Extract unique semesters and years for filter options
                this.filterOptions.semesters = [...new Set(data.registeredCourses.map(c => c.semester))];
                this.filterOptions.years = [...new Set(data.registeredCourses.map(c => c.year))];
            }
        } catch (err) {
            console.error('Error applying filters:', err);
            this.showNotification('Failed to apply filters', 'error');
        }
    },
    
    async performSearch() {
        if (!this.searchQuery) {
            await this.applyFilters();
            return;
        }

        this.isSearching = true;
        try {
            const response = await fetch(`functions/get_registered_courses.php?search=${encodeURIComponent(this.searchQuery)}`, {
                headers: { 'Accept': 'application/json' }
            });
            
            if (!response.ok) {
                throw new Error('Failed to search courses');
            }
            
            const data = await response.json();
            if (data.success) {
                this.registeredCourses = data.registeredCourses;
            }
        } catch (err) {
            console.error('Error searching courses:', err);
            this.showNotification('Search failed', 'error');
        } finally {
            this.isSearching = false;
        }
    },

    async logout() {
        fetch('functions/logout.php', {
            method: 'POST',
            credentials: 'same-origin' // Important for session cookies
        })
        .then(response => response.json())
        .then(data => {
            if (data.success && data.redirect) {
                window.location.href = data.redirect;
            } else {
                throw new Error('Logout failed');
            }
        })
        .catch(error => {
            console.error('Logout error:', error);
            this.showNotification('Logout failed', 'error');
        });
    },
    async fetchStudentInfo() {
        fetch('functions/get_student_info.php')
            .then(response => {
                if (!response.ok) {
                    throw new Error('Network response was not ok');
                }
                return response.json();
            })
            .then(data => {
                if (data.error) {
                    throw new Error(data.error);
                }
                this.studentInfo = data;
                this.loading = false;
            })
            .catch(error => {
                this.error = error.message;
                this.loading = false;
                console.error('Error fetching student info:', error);
                this.showNotification('Failed to load student information', 'error');
            });
    },

    async fetchOpenCourses() {
        try {
            this.loading = true;
            this.error = null;

            // Fetch student program
            const studentRes = await fetch('functions/get_student_info.php', {
                method: 'GET',
                headers: { 'Accept': 'application/json' }
            });

            const studentText = await studentRes.text();
            console.log('Raw student response:', studentText);

            if (!studentRes.ok) {
                throw new Error(`Failed to fetch student data: ${studentRes.status} ${studentRes.statusText}`);
            }

            let studentData;
            try {
                studentData = JSON.parse(studentText);
            } catch (e) {
                throw new Error('Invalid JSON response from get_student_info.php: ' + studentText);
            }

            if (!studentData || !studentData.program) {
                throw new Error('Invalid student data received');
            }

            this.studentProgram = studentData.program;

            // Fetch matching open courses
            const coursesRes = await fetch(`functions/get_open_courses.php?program=${encodeURIComponent(this.studentProgram)}`, {
                headers: { 'Accept': 'application/json' }
            });

            const coursesText = await coursesRes.text();
            console.log('Raw courses response:', coursesText);

            if (!coursesRes.ok) {
                throw new Error(`Failed to fetch courses: ${coursesRes.status} ${coursesRes.statusText}`);
            }

            let coursesData;
            try {
                coursesData = JSON.parse(coursesText);
            } catch (e) {
                throw new Error('Invalid JSON response from get_open_courses.php: ' + coursesText);
            }

            if (!Array.isArray(coursesData)) {
                throw new Error('Invalid courses data received');
            }

            this.openCourses = coursesData;
            
            // Fetch registered courses
            await this.fetchRegisteredCourses();
            
        } catch (err) {
            console.error('Error:', err);
            this.error = err.message;
        } finally {
            this.loading = false;
        }
    },
    
    async fetchRegisteredCourses() {
        try {
            // Build filter parameters
            const params = new URLSearchParams();
            if (this.selectedSemester) params.append('semester', this.selectedSemester);
            if (this.selectedYear) params.append('year', this.selectedYear);
            
            const response = await fetch(`functions/get_registered_courses.php?${params.toString()}`, {
                headers: { 'Accept': 'application/json' }
            });
            
            if (!response.ok) {
                throw new Error('Failed to fetch registered courses');
            }
            
            const data = await response.json();
            if (data.success) {
                this.registeredCourses = data.registeredCourses;
                // Update filter options from server
                if (data.filterOptions) {
                    this.filterOptions = data.filterOptions;
                }
            }
        } catch (err) {
            console.error('Error fetching registered courses:', err);
            this.showNotification('Failed to load registered courses', 'error');
        }
    },
    
    toggleCourseSelection(courseId) {
        if (this.selectedCourses.includes(courseId)) {
            this.selectedCourses = this.selectedCourses.filter(id => id !== courseId);
        } else {
            this.selectedCourses.push(courseId);
        }
    },
    
    async submitRegistration() {
        try {
            // Validate selection
            if (this.selectedCourses.length === 0) {
                throw new Error('Please select at least one course');
            }

            const response = await fetch('functions/register_courses.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: JSON.stringify({
                    courseIds: this.selectedCourses,
                }),
                credentials: 'include'
            });
            
            if (!response.ok) {
                const errorData = await response.json();
                throw new Error(errorData.message || 'Registration failed');
            }
            
            const result = await response.json();
            
            this.showNotification('Registration successful', 'success');
            
            this.registrationFormOpen = false;
            this.selectedCourses = [];
            
            // Refresh both open and registered courses
            await this.fetchOpenCourses();
            await this.fetchRegisteredCourses();
            
        } catch (err) {
            console.error('Registration error:', err);
            this.showNotification('Registration Failed: ' + err.message, 'error');
        }
    },

    showNotification(message, type = 'info') {
        this.notification = {
            show: true,
            message: message,
            type: type
        };
        // Clear any existing timeout
        if (this.notificationTimeout) {
            clearTimeout(this.notificationTimeout);
        }
        // Set new timeout
        this.notificationTimeout = setTimeout(() => {
            this.notification.show = false;
        }, 5000);
    }
}" 
x-init="
    darkMode = JSON.parse(localStorage.getItem('darkMode')) || false; 
    $watch('darkMode', value => localStorage.setItem('darkMode', JSON.stringify(value)));
    
    // Initialize debounced search
    const debouncedSearch = debounce(() => performSearch(), 500);
    
    // Watch for search query changes
    $watch('searchQuery', () => {
        debouncedSearch();
    });
    
    // Watch for registered courses changes
    $watch('registeredCourses', (value) => {
        if (value && value.length > 0) {
            filterOptions.semesters = [...new Set(value.map(c => c.semester))];
            filterOptions.years = [...new Set(value.map(c => c.year))];
        }
    });
    
    // Fetch initial data
   fetchStudentInfo();
fetchOpenCourses();
" 
:class="{ 'dark': darkMode }">
<head>
    <!-- Your head content remains the same -->
    <!-- Consider installing Tailwind CSS properly instead of using CDN -->
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Courses</title>
    <link rel="icon" type="image/png" href="images/edureg_logo.png">
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js" defer></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/toastify-js/src/toastify.min.css">
    <script src="https://cdn.jsdelivr.net/npm/toastify-js"></script>
    <script>
        tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    colors: {
                        primary: {
                            600: '#2563eb',
                            700: '#1d4ed8',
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
    <style>
        [x-cloak] { display: none !important; }
        .sidebar-transition {
            transition: transform 0.3s ease-in-out;
        }
        .notification-dot {
            position: absolute;
            top: -0.25rem;
            right: -0.25rem;
            width: 0.75rem;
            height: 0.75rem;
            background-color: #ef4444;
            border-radius: 50%;
        }
        .notification-toast {
            position: fixed;
            top: 1rem;
            right: 1rem;
            z-index: 50;
            transition: all 0.3s ease;
        }
        .slide-enter-active, .slide-leave-active {
            transition: all 0.3s ease;
        }
        .slide-enter-from, .slide-leave-to {
            opacity: 0;
            transform: translateX(100%);
        }
        .dropdown-enter-active, .dropdown-leave-active {
            transition: all 0.2s ease;
        }
        .dropdown-enter-from, .dropdown-leave-to {
            opacity: 0;
            transform: translateY(-10px);
        }
    </style>
</head>
<body class="bg-gray-100 dark:bg-dark-900 text-gray-800 dark:text-gray-200 min-h-screen">
    <!-- Notification Toast -->
    <div x-show="notification.show" 
        x-transition:enter="transition ease-out duration-300"
        x-transition:enter-start="opacity-0 translate-x-full"
        x-transition:enter-end="opacity-100 translate-x-0"
        x-transition:leave="transition ease-in duration-200"
        x-transition:leave-start="opacity-100 translate-x-0"
        x-transition:leave-end="opacity-0 translate-x-full"
        @click="notification.show = false"
        class="fixed top-4 right-4 z-50 cursor-pointer max-w-sm w-full"
        x-cloak>
        <div x-bind:class="{
            'bg-green-100 border-green-500 text-green-700 dark:bg-green-900 dark:border-green-700 dark:text-green-100': notification.type === 'success',
            'bg-red-100 border-red-500 text-red-700 dark:bg-red-900 dark:border-red-700 dark:text-red-100': notification.type === 'error',
            'bg-blue-100 border-blue-500 text-blue-700 dark:bg-blue-900 dark:border-blue-700 dark:text-blue-100': notification.type === 'info'
        }" class="border-l-4 p-4 rounded shadow-lg">
            <div class="flex items-start">
                <div class="flex-shrink-0">
                    <i x-bind:class="{
                        'fas fa-check-circle text-green-500 dark:text-green-300': notification.type === 'success',
                        'fas fa-exclamation-circle text-red-500 dark:text-red-300': notification.type === 'error',
                        'fas fa-info-circle text-blue-500 dark:text-blue-300': notification.type === 'info'
                    }" class="text-lg mr-3 mt-0.5"></i>
                </div>
                <div class="ml-3 w-0 flex-1 pt-0.5">
                    <p x-text="notification.message" class="text-sm font-medium"></p>
                </div>
                <div class="ml-4 flex-shrink-0 flex">
                    <button @click.stop="notification.show = false" class="rounded-md inline-flex text-gray-400 hover:text-gray-500 focus:outline-none">
                        <span class="sr-only">Close</span>
                        <i class="fas fa-times"></i>
                    </button>
                </div>
            </div>
        </div>
    </div>
    <!-- Mobile sidebar backdrop -->
    <div x-show="sidebarOpen" @click="sidebarOpen = false" 
         class="fixed inset-0 bg-black bg-opacity-50 z-20 lg:hidden" x-cloak></div>

    <!-- Sidebar -->
    <aside class="fixed inset-y-0 left-0 z-30 w-64 bg-white dark:bg-dark-800 shadow-lg sidebar-transition transform lg:translate-x-0"
           :class="{ '-translate-x-full': !sidebarOpen }" x-cloak>
        <div class="flex items-center justify-between h-16 px-4 border-b border-gray-200 dark:border-gray-700">
            <div class="flex items-center">
                <i class="fas fa-graduation-cap text-primary-600 dark:text-primary-400 text-2xl mr-2"></i>
                <span class="text-xl font-semibold dark:text-white">EduReg</span>
            </div>
            <button @click="sidebarOpen = false" class="lg:hidden text-gray-500 hover:text-gray-700 dark:hover:text-gray-300">
                <i class="fas fa-times"></i>
            </button>
        </div>
        
        <div class="px-4 py-6">
            <!-- Student Profile Summary -->
            <div class="flex items-center mb-6">
                <template x-if="studentInfo.gender">
                    <img :src="studentInfo.gender === 'Female' 
                    ? 'https://randomuser.me/api/portraits/women/32.jpg' 
                    : 'https://randomuser.me/api/portraits/men/32.jpg'" 
                    alt="Student" class="w-12 h-12 rounded-full border-2 border-primary-500">
                </template>
                <div class="ml-3">
                    <h3 class="font-medium dark:text-white" x-text="studentInfo.fullName || 'N/A'"></h3>
                    <p class="text-sm text-gray-500 dark:text-gray-400" x-text="studentInfo.program || 'N/A'">Computer Science</p>
                </div>
            </div>
            
            <!-- Navigation -->
            <nav class="space-y-1">
                <a href="student_dashboard.php" class="flex items-center px-3 py-2 text-sm font-medium rounded-lg text-gray-600 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-gray-700">
                    <i class="fas fa-tachometer-alt mr-3"></i>
                    Dashboard
                </a>
                <a href="student_course.php" class="flex items-center px-3 py-2 text-sm font-medium rounded-lg bg-primary-50 text-primary-700 dark:bg-gray-700 dark:text-white">
                    <i class="fas fa-book mr-3 text-primary-600 dark:text-primary-400"></i>
                    Courses
                </a>
                <a href="student_schedule.php" class="flex items-center px-3 py-2 text-sm font-medium rounded-lg text-gray-600 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-gray-700">
                    <i class="fas fa-calendar-alt mr-3"></i>
                    Schedule
                </a>
                <a href="student_registration.php" class="flex items-center px-3 py-2 text-sm font-medium rounded-lg text-gray-600 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-gray-700">
                    <i class="fas fa-file-alt mr-3"></i>
                    Registration
                </a>
            </nav>
        </div>
    </aside>

    <!-- Main Content -->
    <div class="lg:ml-64">
        <!-- Header -->
        <header class="bg-white dark:bg-dark-800 shadow-sm">
            <div class="flex items-center justify-between h-16 px-4">
                <!-- Hamburger menu (mobile) -->
                <button @click="sidebarOpen = true" class="lg:hidden text-gray-500 hover:text-gray-700 dark:hover:text-gray-300">
                    <i class="fas fa-bars"></i>
                </button>
                
                <!-- Search bar -->
                <div class="hidden md:flex items-center ml-4 flex-1 max-w-md">
                    <div class="relative w-full">
                        <input type="text" x-model="searchQuery" 
                            placeholder="Search courses..." 
                            class="w-full pl-10 pr-4 py-2 rounded-lg border border-gray-300 dark:border-gray-600 bg-gray-50 dark:bg-gray-700 focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                        <i class="fas fa-search absolute left-3 top-3 text-gray-400"></i>
                        <span x-show="isSearching" class="absolute right-3 top-3">
                            <i class="fas fa-spinner fa-spin text-primary-500"></i>
                        </span>
                    </div>
                </div>
                
                <!-- Right side icons -->
                <div class="flex items-center space-x-4">
                    <!-- Dark mode toggle -->
                    <button @click="darkMode = !darkMode" class="p-2 text-gray-500 hover:text-gray-700 dark:hover:text-gray-300">
                        <i x-show="!darkMode" class="fas fa-moon"></i>
                        <i x-show="darkMode" class="fas fa-sun"></i>
                    </button>

                    <!-- Profile dropdown -->
                    <div class="relative ml-2">
                         <button @click="profileOpen = !profileOpen" class="flex items-center space-x-2 focus:outline-none">
                            <template x-if="studentInfo.gender">
                                <img :src="studentInfo.gender === 'Female' 
                                ? 'https://randomuser.me/api/portraits/women/32.jpg' 
                                : 'https://randomuser.me/api/portraits/men/32.jpg'" 
                                alt="User" class="w-8 h-8 rounded-full border-2 border-primary-500">
                            </template>
                            <span class="hidden md:inline font-medium dark:text-white" x-text="studentInfo.firstName || 'N/A'"></span>
                        </button>
                        
                        <!-- Profile dropdown menu -->
                        <div x-show="profileOpen" @click.away="profileOpen = false" 
                             class="absolute right-0 mt-2 w-48 bg-white dark:bg-dark-800 rounded-md shadow-lg py-1 z-10" x-cloak>
                            <a href="student_profile.php" class="block px-4 py-2 text-sm text-gray-700 dark:text-gray-200 hover:bg-gray-100 dark:hover:bg-gray-700">Your Profile</a>
                            <a href="forgot_password.php" class="block px-4 py-2 text-sm text-gray-700 dark:text-gray-200 hover:bg-gray-100 dark:hover:bg-gray-700">Forgot Password</a>
                            <div class="border-t border-gray-200 dark:border-gray-700 my-1"></div>
                            <a href="#" @click.prevent="logoutModalOpen = true" class="block px-4 py-2 text-sm text-gray-700 dark:text-gray-200 hover:bg-gray-100 dark:hover:bg-gray-700">Sign out</a>
                        </div>
                    </div>
                </div>
            </div>
        </header>

        <!-- Registration Controls (placed right after header) -->
        <div class="px-4 md:px-6 pt-4">
            <div class="bg-white dark:bg-dark-800 rounded-lg shadow-md p-6 space-y-6">
                <!-- Enrollment Notice -->
                <div class="text-center">
                    <h2 class="text-2xl font-bold text-primary-600 dark:text-primary-400 mb-2">
                        Enrollment is now open!
                    </h2>
                    <p class="text-gray-600 dark:text-gray-300">
                        Register now to secure your slot for the upcoming semester.
                    </p>
                </div>

                <!-- Register Button (Centered) -->
                <div class="flex justify-center">
                    <button 
                        x-show="openCourses.length > 0 && !registrationFormOpen" 
                        @click="registrationFormOpen = true"
                        class="bg-primary-600 hover:bg-primary-700 text-white font-semibold py-2 px-6 rounded-lg shadow transition duration-200 flex items-center"
                    >
                        <i class="fas fa-plus mr-2"></i> Register
                    </button>
                </div>

                <!-- Loading State -->
                <template x-if="loading">
                    <div class="flex justify-center items-center py-6">
                        <div class="animate-spin rounded-full h-10 w-10 border-t-4 border-b-4 border-primary-500"></div>
                    </div>
                </template>

                <!-- Error State -->
                <template x-if="error">
                    <div class="bg-red-100 dark:bg-red-900/20 text-red-700 dark:text-red-300 p-4 rounded-lg text-center">
                        <i class="fas fa-exclamation-circle mr-2"></i>
                        <span x-text="error"></span>
                        <button @click="fetchOpenCourses()" class="ml-2 text-primary-600 dark:text-primary-400 font-medium hover:underline">
                            Retry
                        </button>
                    </div>
                </template>
            </div>
        </div>

        <!-- Registration Form -->
        <div x-show="registrationFormOpen" x-transition class="fixed inset-0 z-50 overflow-y-auto">
            <div class="flex items-center justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
                <!-- Background overlay -->
                <div class="fixed inset-0 transition-opacity" aria-hidden="true" @click="registrationFormOpen = false; selectedCourses = []">
                    <div class="absolute inset-0 bg-gray-500 dark:bg-gray-900 opacity-75"></div>
                </div>

                <!-- Modal container -->
                <div class="inline-block align-bottom bg-white dark:bg-gray-800 rounded-lg text-center overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-2xl sm:w-full">
                    <div class="bg-white dark:bg-gray-800 px-4 pt-5 pb-4 sm:p-6 sm:pb-4">
                        <div class="flex justify-between items-start">
                            <div>
                                <h3 class="text-xl font-semibold leading-6 text-gray-900 dark:text-white">
                                    Available Courses for <span x-text="studentProgram" class="text-primary-600 dark:text-primary-400"></span>
                                </h3>
                                <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                                    Select the courses you want to register for this semester
                                </p>
                            </div>
                            <button @click="registrationFormOpen = false; selectedCourses = []" 
                                    class="text-gray-400 hover:text-gray-500 dark:hover:text-gray-300 focus:outline-none">
                                <span class="sr-only">Close</span>
                                <i class="fas fa-times text-lg"></i>
                            </button>
                        </div>
                        
                        <!-- Course list -->
                        <div class="mt-6 space-y-4 max-h-[60vh] overflow-y-auto pr-2 -mr-2">
                            <template x-for="course in openCourses" :key="course._id">
                                <div class="relative flex items-start p-4 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700/50 transition-colors border border-transparent hover:border-gray-200 dark:hover:border-gray-600">
                                    <div class="flex items-center h-5 mt-0.5">
                                        <input 
                                            :id="'course-' + course._id" 
                                            :value="course._id" 
                                            type="checkbox" 
                                            class="focus:ring-primary-500 h-4 w-4 text-primary-600 border-gray-300 dark:border-gray-600 rounded"
                                            @change="toggleCourseSelection(course._id)"
                                            :checked="selectedCourses.includes(course._id)"
                                        >
                                    </div>
                                    <div class="ml-3 flex-1 min-w-0">
                                        <label :for="'course-' + course._id" class="flex flex-col sm:flex-row sm:items-baseline justify-between">
                                            <span class="text-sm font-medium text-gray-900 dark:text-white">
                                                <span x-text="course.code" class="font-mono"></span> - <span x-text="course.name"></span>
                                                <span class="text-xs text-gray-500 dark:text-gray-400 ml-2">(<span x-text="course.units"></span> units)</span>
                                            </span>
                                            <span x-text="course.semester + ' ' + course.year" 
                                                class="text-xs text-gray-500 dark:text-gray-400 mt-1 sm:mt-0 sm:ml-2"></span>
                                        </label>
                                        
                                        <div class="mt-2 text-xs text-gray-600 dark:text-gray-300 space-y-1">
                                            <div class="flex items-center">
                                                <i class="fas fa-user-tie mr-2 w-4 text-center text-primary-500 dark:text-primary-400"></i>
                                                <span x-text="course.instructor || 'Instructor TBA'"></span>
                                            </div>
                                            <template x-if="course.schedules && course.schedules.length > 0">
                                                <div class="flex items-center">
                                                    <i class="fas fa-clock mr-2 w-4 text-center text-primary-500 dark:text-primary-400"></i>
                                                    <span x-text="course.schedules[0].day + ' ' + course.schedules[0].time"></span>
                                                </div>
                                            </template>
                                            <template x-if="course.location">
                                                <div class="flex items-center">
                                                    <i class="fas fa-map-marker-alt mr-2 w-4 text-center text-primary-500 dark:text-primary-400"></i>
                                                    <span x-text="course.location"></span>
                                                </div>
                                            </template>
                                        </div>
                                    </div>
                                </div>
                            </template>
                            
                            <template x-if="openCourses.length === 0">
                                <div class="text-center py-8">
                                    <i class="fas fa-book-open text-3xl text-gray-300 dark:text-gray-600 mb-2"></i>
                                    <p class="text-gray-500 dark:text-gray-400">No available courses found for your program</p>
                                </div>
                            </template>
                        </div>
                    </div>
                    
                    <!-- Footer buttons -->
                    <div class="bg-gray-50 dark:bg-gray-700/30 px-4 py-3 sm:px-6 sm:flex sm:flex-row-reverse rounded-b-lg">
                        <button 
                            @click="submitRegistration()" 
                            :disabled="selectedCourses.length === 0"
                            class="w-full inline-flex justify-center rounded-md border border-transparent shadow-sm px-4 py-2 bg-primary-600 text-base font-medium text-white hover:bg-primary-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-primary-500 sm:ml-3 sm:w-auto sm:text-sm disabled:opacity-50 disabled:cursor-not-allowed"
                        >
                            <span x-text="selectedCourses.length > 0 ? 'Register (' + selectedCourses.length + ') Courses' : 'Register Selected Courses'"></span>
                        </button>
                        <button 
                            @click="registrationFormOpen = false; selectedCourses = []" 
                            class="mt-3 w-full inline-flex justify-center rounded-md border border-gray-300 dark:border-gray-600 shadow-sm px-4 py-2 bg-white dark:bg-gray-600 text-base font-medium text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-600 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-gray-500 sm:mt-0 sm:ml-3 sm:w-auto sm:text-sm"
                        >
                            Cancel
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Main Content Area -->
        <main class="p-4 md:p-6">
            <div class="bg-white dark:bg-dark-800 rounded-lg shadow-sm p-4">
                <div class="flex flex-col md:flex-row md:items-center md:justify-between mb-6">
                    <h2 class="text-xl font-semibold dark:text-white">Course Registration</h2>
                    
                    <!-- Registration Button -->
                    <div class="flex items-center space-x-3 mt-3 md:mt-0">
                        <div class="relative">
                            <select x-model="selectedYear" @change="applyFilters()"
                                    class="block appearance-none w-full bg-gray-50 dark:bg-gray-700 border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-200 py-2 px-4 pr-8 rounded leading-tight focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                                <option value="">All Years</option>
                                <template x-for="year in filterOptions.years" :key="year">
                                    <option x-text="year" :value="year"></option>
                                </template>
                            </select>
                            <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center px-2 text-gray-700 dark:text-gray-300">
                                <i class="fas fa-chevron-down"></i>
                            </div>
                        </div>

                        <div class="relative">
                            <select x-model="selectedSemester" @change="applyFilters()"
                                    class="block appearance-none w-full bg-gray-50 dark:bg-gray-700 border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-200 py-2 px-4 pr-8 rounded leading-tight focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                                <option value="">All Semesters</option>
                                <template x-for="semester in filterOptions.semesters" :key="semester">
                                    <option x-text="semester" :value="semester"></option>
                                </template>
                            </select>
                            <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center px-2 text-gray-700 dark:text-gray-300">
                                <i class="fas fa-chevron-down"></i>
                            </div>
                        </div>
                    </div>
                                    </div>
                <!-- Courses Table -->
                <div class="overflow-x-auto">
                     <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                <thead class="bg-gray-50 dark:bg-gray-700">
                    <tr>
                        <th scope="col" class="px-6 py-3 text-center text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Course Code</th>
                        <th scope="col" class="px-6 py-3 text-center text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Course Title</th>
                        <th scope="col" class="px-6 py-3 text-center text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Credits</th>
                        <th scope="col" class="px-6 py-3 text-center text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Schedule</th>
                        <th scope="col" class="px-6 py-3 text-center text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Instructor</th>
                        <th scope="col" class="px-6 py-3 text-center text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Status</th>
                    </tr>
                </thead>
                <tbody class="bg-white dark:bg-dark-800 divide-y divide-gray-200 dark:divide-gray-700">
                    <template x-if="!loading && !error">
                        <template x-for="course in registeredCourses" :key="index">
                            <tr>
                                <td class="px-6 py-4 whitespace-nowrap text-center">
                                    <div class="font-medium dark:text-white" x-text="course.code"></div>
                                </td>
                                <td class="px-6 py-4 text-center">
                                    <div class="text-gray-900 dark:text-gray-200" x-text="course.name"></div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-center">
                                    <div class="text-gray-900 dark:text-gray-200" x-text="course.units"></div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-center">
                                    <template x-if="course.schedules && course.schedules.length > 0">
                                        <div class="text-gray-900 dark:text-gray-200" x-text="course.schedules[0].day + ' ' + course.schedules[0].time"></div>
                                    </template>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-center">
                                    <template x-if="course.instructor">
                                        <div>
                                            <div class="font-medium dark:text-white" x-text="course.instructor.fullName"></div>
                                            <div class="text-xs text-gray-500 dark:text-gray-400" x-text="course.instructor.department"></div>
                                        </div>
                                    </template>
                                    <template x-if="!course.instructor">
                                        <div class="text-gray-500 dark:text-gray-400">Not Assigned</div>
                                    </template>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap v text-center">
                                    <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-blue-100 text-blue-800 dark:bg-blue-900 dark:text-blue-200">
                                        Registered
                                    </span>
                                </td>
                            </tr>
                        </template>
                    </template>
                </tbody>
            </table>
                </div>
                
                <!-- Empty State -->
                <template x-if="!loading && !error && openCourses.length === 0">
                    <div class="text-center py-12">
                        <i class="fas fa-book-open text-4xl text-gray-400 dark:text-gray-500 mb-4"></i>
                        <h3 class="text-lg font-medium dark:text-white">No courses available for registration</h3>
                        <p class="text-gray-500 dark:text-gray-400 mt-1">There are currently no open courses matching your program.</p>
                    </div>
                </template>
                
                <!-- Pagination -->
                <div class="flex items-center justify-between mt-6">
                    <div class="text-sm text-gray-500 dark:text-gray-400">
                        Showing <span class="font-medium">1</span> to <span class="font-medium" x-text="openCourses.length"></span> of <span class="font-medium" x-text="openCourses.length"></span> courses
                    </div>
                    <div class="flex space-x-2">
                        <button class="px-3 py-1 rounded border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-600">
                            Previous
                        </button>
                        <button class="px-3 py-1 rounded border border-primary-600 bg-primary-600 text-white hover:bg-primary-700">
                            1
                        </button>
                        <button class="px-3 py-1 rounded border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-600">
                            Next
                        </button>
                    </div>
                </div>

                <div x-show="logoutModalOpen" 
                         class="fixed inset-0 z-50 overflow-y-auto" 
                         x-cloak>
                        <div class="flex items-center justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
                            <!-- Background overlay -->
                            <div class="fixed inset-0 transition-opacity" aria-hidden="true">
                                <div class="absolute inset-0 bg-gray-500 dark:bg-gray-900 opacity-75" @click="logoutModalOpen = false"></div>
                            </div>
                            
                            <!-- Modal panel -->
                            <div class="inline-block align-bottom bg-white dark:bg-dark-800 rounded-lg text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full" 
                                 role="dialog" 
                                 aria-modal="true" 
                                 aria-labelledby="modal-headline">
                                <div class="bg-white dark:bg-dark-800 px-4 pt-5 pb-4 sm:p-6 sm:pb-4">
                                    <div class="sm:flex sm:items-start">
                                        <div class="mx-auto flex-shrink-0 flex items-center justify-center h-12 w-12 rounded-full bg-red-100 dark:bg-red-900 sm:mx-0 sm:h-10 sm:w-10">
                                            <i class="fas fa-sign-out-alt text-red-600 dark:text-red-400"></i>
                                        </div>
                                        <div class="mt-3 text-center sm:mt-0 sm:ml-4 sm:text-left">
                                            <h3 class="text-lg leading-6 font-medium text-gray-900 dark:text-white" id="modal-headline">
                                                Confirm Logout
                                            </h3>
                                            <div class="mt-2">
                                                <p class="text-sm text-gray-500 dark:text-gray-400">
                                                    Are you sure you want to logout? You'll need to sign in again to access your account.
                                                </p>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="bg-gray-50 dark:bg-gray-700 px-4 py-3 sm:px-6 sm:flex sm:flex-row-reverse">
                                    <button type="button" @click="logout()" class="w-full inline-flex justify-center rounded-md border border-transparent shadow-sm px-4 py-2 bg-red-600 text-base font-medium text-white hover:bg-red-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-red-500 sm:ml-3 sm:w-auto sm:text-sm">
                                        Logout
                                    </button>
                                    <button type="button" @click="logoutModalOpen = false" class="mt-3 w-full inline-flex justify-center rounded-md border border-gray-300 dark:border-gray-600 shadow-sm px-4 py-2 bg-white dark:bg-gray-600 text-base font-medium text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-500 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-primary-500 sm:mt-0 sm:ml-3 sm:w-auto sm:text-sm">
                                        Cancel
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
            </div>
        </main>
    </div>
</body>
</html>