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
    // State properties
    darkMode: false,
    sidebarOpen: false,
    profileOpen: false,
    notificationsOpen: false,
    editModalOpen: false,
    logoutModalOpen: false,
    studentInfo: {},
    isLoading: true,
    error: null,
    notification: {
        show: false,
        message: '',
        type: 'info'
    },

    // Methods
    formatDate(dateString) {
        if (!dateString) return 'N/A';
        const options = { year: 'numeric', month: 'long', day: 'numeric' };
        return new Date(dateString).toLocaleDateString(undefined, options);
    },

    showNotification(message, type = 'info') {
        this.notification = {
            show: true,
            message: message,
            type: type
        };
        setTimeout(() => this.notification.show = false, 5000);
    },

    fetchStudentInfo() {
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
                this.isLoading = false;
            })
            .catch(error => {
                this.error = error.message;
                this.isLoading = false;
                console.error('Error fetching student info:', error);
                this.showNotification('Failed to load student information', 'error');
            });
    },

    saveProfile() {
        this.isLoading = true;
        fetch('functions/update_student_info.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify(this.studentInfo)
        })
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
            this.showNotification('Profile updated successfully', 'success');
            this.editModalOpen = false;
            this.fetchStudentInfo(); // Refresh data
        })
        .catch(error => {
            console.error('Error updating profile:', error);
            this.showNotification('Failed to update profile: ' + error.message, 'error');
        })
        .finally(() => {
            this.isLoading = false;
        });
    },

    logout() {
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
        // Initialization
    init() {
        this.darkMode = JSON.parse(localStorage.getItem('darkMode')) || false;
        this.fetchStudentInfo();
        this.$watch('darkMode', value => localStorage.setItem('darkMode', JSON.stringify(value)));
    }
}" :class="{ 'dark': darkMode }">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Profile</title>
    <link rel="icon" type="image/png" href="images/edureg_logo.png">
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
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
                        },
                        lspu: {
                            blue: '#0056b3',
                            gold: '#ffd700'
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
        .profile-banner {
            height: 220px;
            background: linear-gradient(135deg, #0056b3 0%, #003366 100%);
        }
        .profile-picture {
            width: 150px;
            height: 150px;
            border: 5px solid white;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }
        .stat-card {
            transition: all 0.3s ease;
        }
        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 20px rgba(0, 0, 0, 0.1);
        }
        .progress-bar {
            height: 8px;
            border-radius: 4px;
        }
        .progress-fill {
            height: 100%;
            border-radius: 4px;
            background: linear-gradient(90deg, #4f46e5 0%, #7c3aed 100%);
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
         x-transition:enter="slide-enter-active"
         x-transition:enter-start="slide-enter-from"
         x-transition:leave="slide-leave-active"
         x-transition:leave-end="slide-leave-to"
         @click="notification.show = false"
         class="notification-toast cursor-pointer"
         x-cloak>
        <div x-bind:class="{
            'bg-green-100 border-green-500 text-green-700 dark:bg-green-900 dark:border-green-700 dark:text-green-100': notification.type === 'success',
            'bg-red-100 border-red-500 text-red-700 dark:bg-red-900 dark:border-red-700 dark:text-red-100': notification.type === 'error',
            'bg-blue-100 border-blue-500 text-blue-700 dark:bg-blue-900 dark:border-blue-700 dark:text-blue-100': notification.type === 'info'
        }" class="border-l-4 p-4 rounded shadow-lg max-w-sm">
            <div class="flex items-center">
                <i x-bind:class="{
                    'fas fa-check-circle text-green-500 dark:text-green-300': notification.type === 'success',
                    'fas fa-exclamation-circle text-red-500 dark:text-red-300': notification.type === 'error',
                    'fas fa-info-circle text-blue-500 dark:text-blue-300': notification.type === 'info'
                }" class="mr-3"></i>
                <div>
                    <p x-text="notification.message" class="font-medium"></p>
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
                    <h3 class="font-medium dark:text-white" x-text="studentInfo.fullName || 'Loading...'"></h3>
                    <p class="text-sm text-gray-500 dark:text-gray-400" x-text="studentInfo.program || 'Loading...'"></p>
                </div>
            </div>
            
            <!-- Navigation -->
            <nav class="space-y-1">
                <a href="student_dashboard.php" class="flex items-center px-3 py-2 text-sm font-medium rounded-lg text-gray-600 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-gray-700">
                    <i class="fas fa-tachometer-alt mr-3"></i>
                    Dashboard
                </a>
                <a href="student_course.php" class="flex items-center px-3 py-2 text-sm font-medium rounded-lg text-gray-600 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-gray-700">
                    <i class="fas fa-book mr-3"></i>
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
                        <input type="text" placeholder="Search..." class="w-full pl-10 pr-4 py-2 rounded-lg border border-gray-300 dark:border-gray-600 bg-gray-50 dark:bg-gray-700 focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                        <i class="fas fa-search absolute left-3 top-3 text-gray-400"></i>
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
                            <span class="hidden md:inline font-medium dark:text-white" x-text="studentInfo.firstName || 'User'"></span>
                        </button>
                        
                        <!-- Profile dropdown menu -->
                        <div x-show="profileOpen" @click.away="profileOpen = false" 
                             class="absolute right-0 mt-2 w-48 bg-white dark:bg-dark-800 rounded-md shadow-lg py-1 z-10" x-cloak>
                            <a href="#" @click.prevent="editModalOpen = true; profileOpen = false" class="block px-4 py-2 text-sm text-gray-700 dark:text-gray-200 hover:bg-gray-100 dark:hover:bg-gray-700">Your Profile</a>
                            <a href="forgot_password.php" class="block px-4 py-2 text-sm text-gray-700 dark:text-gray-200 hover:bg-gray-100 dark:hover:bg-gray-700">Forgot Password</a>
                            <div class="border-t border-gray-200 dark:border-gray-700 my-1"></div>
                            <a href="#" @click.prevent="logoutModalOpen = true" class="block px-4 py-2 text-sm text-gray-700 dark:text-gray-200 hover:bg-gray-100 dark:hover:bg-gray-700">Sign out</a>
                        </div>
                    </div>
                </div>
            </div>
        </header>

        <!-- Main Content Area -->
        <main class="p-4 md:p-6">
            <!-- Loading state -->
            <template x-if="isLoading">
                <div class="flex justify-center items-center h-64">
                    <div class="animate-spin rounded-full h-12 w-12 border-t-2 border-b-2 border-primary-600"></div>
                </div>
            </template>

            <!-- Error state -->
            <template x-if="error && !isLoading">
                <div class="bg-red-100 border-l-4 border-red-500 text-red-700 p-4 mb-6" role="alert">
                    <p class="font-bold">Error</p>
                    <p x-text="error"></p>
                </div>
            </template>

            <!-- Content when data is loaded -->
            <template x-if="!isLoading && !error">
                <div>
                    <!-- University Banner with Profile Picture -->
                    <div class="profile-banner rounded-t-lg relative flex justify-center items-center">
                        <div class="text-center">
                            <h1 class="text-white text-3xl font-bold">Laguna State Polytechnic University</h1>
                            <p class="text-lspu-gold mt-2">San Pablo City Campus</p>
                        </div>
                        <div class="absolute -bottom-16">
                            <template x-if="studentInfo.gender">
                                <img :src="studentInfo.gender === 'Female' 
                                    ? 'https://randomuser.me/api/portraits/women/32.jpg' 
                                    : 'https://randomuser.me/api/portraits/men/32.jpg'" 
                                    alt="User" 
                                    class="profile-picture rounded-full object-cover">
                            </template>
                        </div>
                    </div>

                    <!-- Profile Content -->
                    <div class="mt-20 max-w-6xl mx-auto">
                        <!-- Profile Header -->
                        <div class="text-center mb-8">
                            <h2 class="text-3xl font-bold dark:text-white" x-text="studentInfo.fullName"></h2>
                            <p class="text-gray-600 dark:text-gray-400" x-text="studentInfo.program"></p>
                            <div class="flex justify-center mt-4 space-x-4">
                                <span class="bg-blue-100 text-blue-800 text-xs font-medium px-2.5 py-0.5 rounded dark:bg-blue-900 dark:text-blue-300">
                                    <i class="fas fa-id-card mr-1"></i> ID: <span x-text="studentInfo.studentId"></span>
                                </span>
                                <span class="bg-green-100 text-green-800 text-xs font-medium px-2.5 py-0.5 rounded dark:bg-green-900 dark:text-green-300">
                                    <i class="fas fa-user-graduate mr-1"></i> <span x-text="studentInfo.yearLevel"></span>
                                </span>
                                <span class="bg-purple-100 text-purple-800 text-xs font-medium px-2.5 py-0.5 rounded dark:bg-purple-900 dark:text-purple-300">
                                    <i class="fas fa-calendar-alt mr-1"></i> Enrolled: <span x-text="new Date(studentInfo.admissionDate).getFullYear()"></span>
                                </span>
                            </div>
                        </div>

                        <!-- Profile Details -->
                        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-8">
                            <!-- Personal Information -->
                            <div class="bg-white dark:bg-gray-800 rounded-lg shadow p-6">
                                <h3 class="text-xl font-semibold mb-4 dark:text-white flex items-center">
                                    <i class="fas fa-user-circle mr-2 text-primary-600"></i> Personal Information
                                </h3>
                                <div class="space-y-4">
                                    <div class="grid grid-cols-2 gap-4">
                                        <div>
                                            <p class="text-sm text-gray-500 dark:text-gray-400">Full Name</p>
                                            <p class="font-medium dark:text-white" x-text="studentInfo.fullName"></p>
                                        </div>
                                        <div>
                                            <p class="text-sm text-gray-500 dark:text-gray-400">Student ID</p>
                                            <p class="font-medium dark:text-white" x-text="studentInfo.studentId"></p>
                                        </div>
                                    </div>
                                    <div class="grid grid-cols-2 gap-4">
                                        <div>
                                            <p class="text-sm text-gray-500 dark:text-gray-400">Date of Birth</p>
                                            <p class="font-medium dark:text-white" x-text="formatDate(studentInfo.birthDate)"></p>
                                        </div>
                                        <div>
                                            <p class="text-sm text-gray-500 dark:text-gray-400">Gender</p>
                                            <p class="font-medium dark:text-white" x-text="studentInfo.gender"></p>
                                        </div>
                                    </div>
                                    <div>
                                        <p class="text-sm text-gray-500 dark:text-gray-400">Email</p>
                                        <p class="font-medium dark:text-white" x-text="studentInfo.email || 'N/A'"></p>
                                    </div>
                                    <div>
                                        <p class="text-sm text-gray-500 dark:text-gray-400">Contact Number</p>
                                        <p class="font-medium dark:text-white" x-text="studentInfo.phone || 'N/A'"></p>
                                    </div>
                                    <div>
                                        <p class="text-sm text-gray-500 dark:text-gray-400">Address</p>
                                        <p class="font-medium dark:text-white" x-text="studentInfo.address || 'N/A'"></p>
                                    </div>
                                </div>
                            </div>

                            <!-- Academic Information -->
                            <div class="bg-white dark:bg-gray-800 rounded-lg shadow p-6">
                                <h3 class="text-xl font-semibold mb-4 dark:text-white flex items-center">
                                    <i class="fas fa-graduation-cap mr-2 text-primary-600"></i> Academic Information
                                </h3>
                                <div class="space-y-4">
                                    <div>
                                        <p class="text-sm text-gray-500 dark:text-gray-400">College</p>
                                        <p class="font-medium dark:text-white" x-text="studentInfo.college || 'N/A'"></p>
                                    </div>
                                    <div>
                                        <p class="text-sm text-gray-500 dark:text-gray-400">Program</p>
                                        <p class="font-medium dark:text-white" x-text="studentInfo.program || 'N/A'"></p>
                                    </div>
                                    <div class="grid grid-cols-2 gap-4">
                                        <div>
                                            <p class="text-sm text-gray-500 dark:text-gray-400">Year Level</p>
                                            <p class="font-medium dark:text-white" x-text="studentInfo.yearLevel || 'N/A'"></p>
                                        </div>
                                        <div>
                                            <p class="text-sm text-gray-500 dark:text-gray-400">Status</p>
                                            <p class="font-medium dark:text-white" x-text="studentInfo.status || 'N/A'"></p>
                                        </div>
                                    </div>
                                    <div>
                                        <p class="text-sm text-gray-500 dark:text-gray-400">Enrollment Status</p>
                                        <p class="font-medium dark:text-white">
                                            <span x-bind:class="{
                                                'bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-300': studentInfo.enrollmentStatus === 'Regular',
                                                'bg-yellow-100 text-yellow-800 dark:bg-yellow-900 dark:text-yellow-300': studentInfo.enrollmentStatus === 'Irregular',
                                                'bg-blue-100 text-blue-800 dark:bg-blue-900 dark:text-blue-300': !['Regular', 'Irregular'].includes(studentInfo.enrollmentStatus)
                                            }" class="text-xs font-medium px-2.5 py-0.5 rounded" x-text="studentInfo.enrollmentStatus || 'N/A'">
                                            </span>
                                        </p>
                                    </div>
                                    <div>
                                        <p class="text-sm text-gray-500 dark:text-gray-400">Admission Date</p>
                                        <p class="font-medium dark:text-white" x-text="formatDate(studentInfo.admissionDate)"></p>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Action Buttons -->
                        <div class="flex flex-wrap justify-center gap-4 mb-8">
                            <button @click="editModalOpen = true" class="bg-primary-600 hover:bg-primary-700 text-white px-6 py-3 rounded-lg shadow flex items-center">
                                <i class="fas fa-user-edit mr-2"></i> Edit Profile
                            </button>
                        </div>
                    </div>

                    <!-- Edit Profile Modal -->
                    <div x-show="editModalOpen" @click.away="editModalOpen = false" x-cloak 
                         class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center p-4 z-50">
                        <div class="bg-white dark:bg-gray-800 rounded-lg shadow-xl w-full max-w-2xl max-h-[90vh] overflow-y-auto">
                            <div class="p-6">
                                <div class="flex justify-between items-center mb-4">
                                    <h3 class="text-2xl font-bold dark:text-white">Edit Profile</h3>
                                    <button @click="editModalOpen = false" class="text-gray-500 hover:text-gray-700 dark:hover:text-gray-300">
                                        <i class="fas fa-times"></i>
                                    </button>
                                </div>
                                <form class="space-y-4" @submit.prevent="saveProfile">
                                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                        <div>
                                            <label class="block text-sm font-medium mb-1 dark:text-gray-300">First Name</label>
                                            <input type="text" x-model="studentInfo.firstName" 
                                                   class="w-full px-3 py-2 border rounded-lg dark:bg-gray-700 dark:border-gray-600 dark:text-white">
                                        </div>
                                        <div>
                                            <label class="block text-sm font-medium mb-1 dark:text-gray-300">Last Name</label>
                                            <input type="text" x-model="studentInfo.lastName" 
                                                   class="w-full px-3 py-2 border rounded-lg dark:bg-gray-700 dark:border-gray-600 dark:text-white">
                                        </div>
                                    </div>
                                    <div>
                                        <label class="block text-sm font-medium mb-1 dark:text-gray-300">Email</label>
                                        <input type="email" x-model="studentInfo.email" 
                                               class="w-full px-3 py-2 border rounded-lg dark:bg-gray-700 dark:border-gray-600 dark:text-white">
                                    </div>
                                    <div>
                                        <label class="block text-sm font-medium mb-1 dark:text-gray-300">Contact Number</label>
                                        <input type="tel" x-model="studentInfo.phone" 
                                               class="w-full px-3 py-2 border rounded-lg dark:bg-gray-700 dark:border-gray-600 dark:text-white">
                                    </div>
                                    <div>
                                        <label class="block text-sm font-medium mb-1 dark:text-gray-300">Address</label>
                                        <textarea x-model="studentInfo.address" 
                                               class="w-full px-3 py-2 border rounded-lg dark:bg-gray-700 dark:border-gray-600 dark:text-white"></textarea>
                                    </div>
                                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                        <div>
                                            <label class="block text-sm font-medium mb-1 dark:text-gray-300">Date of Birth</label>
                                            <input type="date" x-model="studentInfo.birthDate" 
                                                   class="w-full px-3 py-2 border rounded-lg dark:bg-gray-700 dark:border-gray-600 dark:text-white">
                                        </div>
                                        <div>
                                            <label class="block text-sm font-medium mb-1 dark:text-gray-300">Gender</label>
                                            <select x-model="studentInfo.gender" class="w-full px-3 py-2 border rounded-lg dark:bg-gray-700 dark:border-gray-600 dark:text-white">
                                                <option>Male</option>
                                                <option>Female</option>
                                                <option>Other</option>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="pt-4 flex justify-end space-x-3">
                                        <button @click="editModalOpen = false" type="button" 
                                                class="px-4 py-2 border border-gray-300 rounded-lg text-gray-700 dark:text-gray-300 dark:border-gray-600 hover:bg-gray-50 dark:hover:bg-gray-700">
                                            Cancel
                                        </button>
                                        <button type="submit" 
                                                class="px-4 py-2 bg-primary-600 text-white rounded-lg hover:bg-primary-700">
                                            Save Changes
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>

                    <!-- Logout Confirmation Modal -->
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
            </template>
        </main>
    </div>
</body>
</html>