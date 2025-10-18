<?php
session_start();

// Check if user is logged in and has student role
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'administrator') {
    header('Location: login.php');
    exit;
}

// Get user data from session
$userEmail = $_SESSION['user']['email'];
$userName = $_SESSION['user']['name'] ?? 'Administrator';
$userRole = $_SESSION['user']['role'];
?>
<!DOCTYPE html>
<html lang="en" 
x-data="{ 
    darkMode: false, 
    sidebarOpen: false, 
    profileOpen: false, 
    notificationsOpen: false, 
    editModalOpen: false,
    logoutModalOpen: false,
    newAccess: '',
    notification: {
        show: false,
        message: '',
        type: 'info'
    },
    admin: {
        firstName: '',
        lastName: '',
        email: '',
        phone: '',
        address: '',
        position: '',
        gender: '',
        department: '',
        accessLevel: '',
        status: '',
        employeeId: '',
        systemAccess: []
    },
    init() {
        this.darkMode = JSON.parse(localStorage.getItem('darkMode')) || false;
        this.$watch('darkMode', value => localStorage.setItem('darkMode', JSON.stringify(value)));
        this.fetchAdminData();
    },
    async fetchAdminData() {
        try {
            const response = await fetch('functions/get_admin_info.php');
            if (!response.ok) {
                throw new Error('Network response was not ok');
            }
            const data = await response.json();
            
            if (data.error) {
                throw new Error(data.error);
            }
            
            this.admin = {
                ...this.admin,
                ...data,
                systemAccess: data.systemAccess || []
            };
            
        } catch (error) {
            console.error('Error fetching admin data:', error);
            this.showNotification('Failed to load administrator information: ' + error.message, 'error');
        }
    },
    showNotification(message, type = 'info') {
        this.notification = {
            show: true,
            message: message,
            type: type
        };
        setTimeout(() => {
            this.notification.show = false;
        }, 5000);
    },
    async saveAdminData() {
        try {
            const dataToSend = {
                ...this.admin
            };
            
            const response = await fetch('functions/update_admin_info.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify(dataToSend)
            });
            
            const data = await response.json();
            
            if (!response.ok || data.error) {
                throw new Error(data.message || 'Failed to update profile');
            }
            
            this.showNotification('Profile updated successfully', 'success');
            this.editModalOpen = false;
            await this.fetchAdminData();
            
        } catch (error) {
            console.error('Error updating profile:', error);
            this.showNotification('Error updating profile: ' + error.message, 'error');
        }
    },
    logout() {
        fetch('functions/logout.php', {
            method: 'POST',
            credentials: 'same-origin'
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
    }
}"
x-init="
    darkMode = JSON.parse(localStorage.getItem('darkMode')) || false; 
    $watch('darkMode', value => localStorage.setItem('darkMode', JSON.stringify(value)));
    fetchAdminData();
"
:class="{ 'dark': darkMode }">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Administrator Profile</title>
    <link rel="icon" type="image/png" href="images/edureg_logo.png">
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js" defer></script>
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
        .access-badge {
            position: absolute;
            top: 10px;
            right: 10px;
            font-size: 0.7rem;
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
            <!-- Admin Profile Summary -->
            <div class="flex items-center mb-6">
                <template x-if="admin.gender">
                    <img :src="admin.gender === 'Female' 
                    ? 'https://randomuser.me/api/portraits/women/32.jpg' 
                    : 'https://randomuser.me/api/portraits/men/32.jpg'" 
                    alt="User" 
                    class="w-8 h-8 rounded-full border-2 border-primary-500 object-cover">
                </template>
                <div class="ml-3">
                    <h3 class="font-medium dark:text-white" x-text="admin.fullName || 'Administrator'"></h3>
                    <p class="text-sm text-gray-500 dark:text-gray-400">Administrator</p>
                </div>
            </div>
            
            <!-- Navigation -->
            <nav class="space-y-1">
                <a href="admin_dashboard.php" class="flex items-center px-3 py-2 text-sm font-medium rounded-lg text-gray-600 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-gray-700">
                    <i class="fas fa-tachometer-alt mr-3"></i>
                    Dashboard
                </a>
                <a href="admin_course.php" class="flex items-center px-3 py-2 text-sm font-medium rounded-lg text-gray-600 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-gray-700">
                    <i class="fas fa-book mr-3"></i>
                    Courses
                </a>
                <a href="admin_instructor.php" class="flex items-center px-3 py-2 text-sm font-medium rounded-lg text-gray-600 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-gray-700">
                    <i class="fas fa-chalkboard-teacher mr-3"></i>
                    Instructors
                </a>
                <a href="admin_student.php" class="flex items-center px-3 py-2 text-sm font-medium rounded-lg text-gray-600 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-gray-700">
                    <i class="fas fa-users mr-3"></i>
                    Students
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
                            <!-- Profile picture with gender-based default -->
                            <template x-if="admin.gender">
                                <img :src="admin.gender === 'Female' 
                                    ? 'https://randomuser.me/api/portraits/women/32.jpg' 
                                    : 'https://randomuser.me/api/portraits/men/32.jpg'" 
                                    alt="User" 
                                    class="w-8 h-8 rounded-full border-2 border-primary-500 object-cover">
                            </template>
                            
                            <span class="hidden md:inline font-medium dark:text-white" x-text="admin.firstName || 'Admin'"></span>
                        </button>
                        
                        <!-- Profile dropdown menu -->
                        <div x-show="profileOpen" @click.away="profileOpen = false" 
                            class="absolute right-0 mt-2 w-48 bg-white dark:bg-dark-800 rounded-md shadow-lg py-1 z-10" x-cloak>
                            <a href="admin_profile.php" class="block px-4 py-2 text-sm text-gray-700 dark:text-gray-200 hover:bg-gray-100 dark:hover:bg-gray-700">Your Profile</a>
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
            <!-- University Banner with Profile Picture -->
            <div class="profile-banner rounded-t-lg relative flex justify-center items-center">
                <div class="text-center">
                    <h1 class="text-white text-3xl font-bold">Laguna State Polytechnic University</h1>
                    <p class="text-lspu-gold mt-2">Registrar Administration</p>
                </div>
                <div class="absolute -bottom-16">
                    <template x-if="admin.gender">
                        <img :src="admin.gender === 'Female' 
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
                <div class="text-center mb-8 relative">
                    <h2 class="text-3xl font-bold dark:text-white" x-text="admin.fullName || 'Administrator'"></h2>
                    <p class="text-gray-600 dark:text-gray-400" x-text="admin.position || 'Registrar Administrator'"></p>
                    <span class="access-badge bg-purple-100 text-purple-800 text-xs font-medium px-2.5 py-0.5 rounded-full dark:bg-purple-900 dark:text-purple-300">
                        <i class="fas fa-shield-alt mr-1"></i> <span x-text="admin.accessLevel || 'Super Admin'"></span>
                    </span>
                    <div class="flex justify-center mt-4 space-x-4">
                        <span class="bg-blue-100 text-blue-800 text-xs font-medium px-2.5 py-0.5 rounded dark:bg-blue-900 dark:text-blue-300">
                            <i class="fas fa-id-badge mr-1"></i> Employee ID: <span x-text="admin.employeeId || 'REG-ADMIN-001'"></span>
                        </span>
                        <span class="bg-green-100 text-green-800 text-xs font-medium px-2.5 py-0.5 rounded dark:bg-green-900 dark:text-green-300">
                            <i class="fas fa-building mr-1"></i> <span x-text="admin.department || 'Office of the Registrar'"></span>
                        </span>
                        <span class="bg-yellow-100 text-yellow-800 text-xs font-medium px-2.5 py-0.5 rounded dark:bg-yellow-900 dark:text-yellow-300">
                            <i class="fas fa-clock mr-1"></i> Last login: <span x-text="admin.lastLogin ? new Date(admin.lastLogin).toLocaleString() : 'Today, 2:30 PM'"></span>
                        </span>
                    </div>
                </div>

                <!-- Profile Details -->
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-8">
                    <!-- Personal Information -->
                    <div class="bg-white dark:bg-gray-800 rounded-lg shadow p-6">
                        <h3 class="text-xl font-semibold mb-4 dark:text-white flex items-center">
                            <i class="fas fa-user-tie mr-2 text-primary-600"></i> Administrator Information
                        </h3>
                        <div class="space-y-4">
                            <div class="grid grid-cols-2 gap-4">
                                <div>
                                    <p class="text-sm text-gray-500 dark:text-gray-400">First Name</p>
                                    <p class="font-medium dark:text-white" x-text="admin.firstName || 'Not specified'"></p>
                                </div>
                                <div>
                                    <p class="text-sm text-gray-500 dark:text-gray-400">Last Name</p>
                                    <p class="font-medium dark:text-white" x-text="admin.lastName || 'Not specified'"></p>
                                </div>
                            </div>
                            <div>
                                <p class="text-sm text-gray-500 dark:text-gray-400">Gender</p>
                                <p class="font-medium dark:text-white" x-text="admin.gender || 'Not specified'"></p>
                            </div>
                            <div>
                                <p class="text-sm text-gray-500 dark:text-gray-400">Email</p>
                                <p class="font-medium dark:text-white" x-text="admin.email || 'Not specified'"></p>
                            </div>
                            <div class="grid grid-cols-2 gap-4">
                                <div>
                                    <p class="text-sm text-gray-500 dark:text-gray-400">Contact Number</p>
                                    <p class="font-medium dark:text-white" x-text="admin.phone || 'Not specified'"></p>
                                </div>
                                <div>
                                    <p class="text-sm text-gray-500 dark:text-gray-400">Position</p>
                                    <p class="font-medium dark:text-white" x-text="admin.position || 'Not specified'"></p>
                                </div>
                            </div>
                            <div>
                                <p class="text-sm text-gray-500 dark:text-gray-400">Office Address</p>
                                <p class="font-medium dark:text-white" x-text="admin.address || 'Not specified'"></p>
                            </div>
                        </div>
                    </div>

                    <!-- Administrative Information -->
                    <div class="bg-white dark:bg-gray-800 rounded-lg shadow p-6">
                        <h3 class="text-xl font-semibold mb-4 dark:text-white flex items-center">
                            <i class="fas fa-id-card-alt mr-2 text-primary-600"></i> Administrative Details
                        </h3>
                        <div class="space-y-4">
                            <div class="grid grid-cols-2 gap-4">
                                <div>
                                    <p class="text-sm text-gray-500 dark:text-gray-400">Position</p>
                                    <p class="font-medium dark:text-white" x-text="admin.position || 'Not specified'"></p>
                                </div>
                                <div>
                                    <p class="text-sm text-gray-500 dark:text-gray-400">Department</p>
                                    <p class="font-medium dark:text-white" x-text="admin.department || 'Not specified'"></p>
                                </div>
                            </div>
                            <div class="grid grid-cols-2 gap-4">
                                <div>
                                    <p class="text-sm text-gray-500 dark:text-gray-400">Access Level</p>
                                    <p class="font-medium dark:text-white">
                                        <span x-text="admin.accessLevel || 'Not specified'" 
                                            :class="{
                                                'bg-purple-100 text-purple-800 dark:bg-purple-900 dark:text-purple-300': admin.accessLevel === 'Super Admin',
                                                'bg-blue-100 text-blue-800 dark:bg-blue-900 dark:text-blue-300': admin.accessLevel === 'Admin',
                                                'bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-300': admin.accessLevel === 'Moderator',
                                                'bg-gray-100 text-gray-800 dark:bg-gray-700 dark:text-gray-300': !admin.accessLevel
                                            }" 
                                            class="text-xs font-medium px-2.5 py-0.5 rounded">
                                        </span>
                                    </p>
                                </div>
                                <div>
                                    <p class="text-sm text-gray-500 dark:text-gray-400">Account Status</p>
                                    <p class="font-medium dark:text-white">
                                        <span x-text="admin.status || 'Not specified'"
                                            :class="{
                                                'bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-300': admin.status === 'active',
                                                'bg-red-100 text-red-800 dark:bg-red-900 dark:text-red-300': admin.status === 'inactive',
                                                'bg-yellow-100 text-yellow-800 dark:bg-yellow-900 dark:text-yellow-300': admin.status === 'pending',
                                                'bg-gray-100 text-gray-800 dark:bg-gray-700 dark:text-gray-300': !admin.status
                                            }" 
                                            class="text-xs font-medium px-2.5 py-0.5 rounded">
                                        </span>
                                    </p>
                                </div>
                            </div>
                            <div>
                                <p class="text-sm text-gray-500 dark:text-gray-400">Employee ID</p>
                                <p class="font-medium dark:text-white" x-text="admin.employeeId || 'Not assigned'"></p>
                            </div>
                            <div>
                                <p class="text-sm text-gray-500 dark:text-gray-400">Last Login</p>
                                <p class="font-medium dark:text-white" x-text="admin.lastLogin ? new Date(admin.lastLogin).toLocaleString() : 'Never logged in'"></p>
                            </div>
                            <div>
                                <p class="text-sm text-gray-500 dark:text-gray-400">System Access</p>
                                <div class="mt-2 flex flex-wrap gap-2" x-show="admin.systemAccess && admin.systemAccess.length > 0">
                                    <template x-for="access in admin.systemAccess" :key="access">
                                        <span x-text="access"
                                            class="text-xs font-medium px-2 py-0.5 rounded"
                                            :class="{
                                                'bg-blue-100 text-blue-800 dark:bg-blue-900 dark:text-blue-300': access.includes('Student'),
                                                'bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-300': access.includes('Course'),
                                                'bg-yellow-100 text-yellow-800 dark:bg-yellow-900 dark:text-yellow-300': access.includes('Grade'),
                                                'bg-purple-100 text-purple-800 dark:bg-purple-900 dark:text-purple-300': access.includes('System'),
                                                'bg-pink-100 text-pink-800 dark:bg-pink-900 dark:text-pink-300': access.includes('Report'),
                                                'bg-gray-100 text-gray-800 dark:bg-gray-700 dark:text-gray-300': true
                                            }">
                                        </span>
                                    </template>
                                </div>
                                <p x-show="!admin.systemAccess || admin.systemAccess.length === 0" class="text-sm text-gray-500 dark:text-gray-400">
                                    No specific access permissions assigned
                                </p>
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
                            <h3 class="text-2xl font-bold dark:text-white">Edit Administrator Profile</h3>
                            <button @click="editModalOpen = false" class="text-gray-500 hover:text-gray-700 dark:hover:text-gray-300">
                                <i class="fas fa-times"></i>
                            </button>
                        </div>
                        <form @submit.prevent="saveAdminData" class="space-y-4">
                            <!-- Personal Information -->
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-sm font-medium mb-1 dark:text-gray-300">First Name *</label>
                                    <input type="text" x-model="admin.firstName" required
                                        class="w-full px-3 py-2 border rounded-lg dark:bg-gray-700 dark:border-gray-600 dark:text-white">
                                </div>
                                <div>
                                    <label class="block text-sm font-medium mb-1 dark:text-gray-300">Last Name *</label>
                                    <input type="text" x-model="admin.lastName" required
                                        class="w-full px-3 py-2 border rounded-lg dark:bg-gray-700 dark:border-gray-600 dark:text-white">
                                </div>
                            </div>

                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-sm font-medium mb-1 dark:text-gray-300">Email *</label>
                                    <input type="email" x-model="admin.email" required
                                        class="w-full px-3 py-2 border rounded-lg dark:bg-gray-700 dark:border-gray-600 dark:text-white">
                                </div>
                                <div>
                                    <label class="block text-sm font-medium mb-1 dark:text-gray-300">Gender *</label>
                                    <select x-model="admin.gender" 
                                                class="w-full px-3 py-2 border rounded-lg dark:bg-gray-700 dark:border-gray-600 dark:text-white">
                                            <option value="Male">Male</option>
                                            <option value="Female">Female</option>
                                    </select>
                                </div>
                            </div>
                            
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-sm font-medium mb-1 dark:text-gray-300">Contact Number</label>
                                    <input type="tel" x-model="admin.phone" 
                                        class="w-full px-3 py-2 border rounded-lg dark:bg-gray-700 dark:border-gray-600 dark:text-white">
                                </div>
                                <div>
                                    <label class="block text-sm font-medium mb-1 dark:text-gray-300">Employee ID</label>
                                    <input type="text" x-model="admin.employeeId" 
                                        class="w-full px-3 py-2 border rounded-lg dark:bg-gray-700 dark:border-gray-600 dark:text-white">
                                </div>
                            </div>
                            
                            <div>
                                <label class="block text-sm font-medium mb-1 dark:text-gray-300">Office Address</label>
                                <textarea x-model="admin.address" 
                                        class="w-full px-3 py-2 border rounded-lg dark:bg-gray-700 dark:border-gray-600 dark:text-white"></textarea>
                            </div>
                            
                            <!-- Administrative Information -->
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-sm font-medium mb-1 dark:text-gray-300">Position *</label>
                                    <input type="text" x-model="admin.position" required
                                        class="w-full px-3 py-2 border rounded-lg dark:bg-gray-700 dark:border-gray-600 dark:text-white">
                                </div>
                                <div>
                                    <label class="block text-sm font-medium mb-1 dark:text-gray-300">Department *</label>
                                    <input type="text" x-model="admin.department" required
                                        class="w-full px-3 py-2 border rounded-lg dark:bg-gray-700 dark:border-gray-600 dark:text-white">
                                </div>
                            </div>
                            
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-sm font-medium mb-1 dark:text-gray-300">Access Level</label>
                                    <select x-model="admin.accessLevel" 
                                            class="w-full px-3 py-2 border rounded-lg dark:bg-gray-700 dark:border-gray-600 dark:text-white">
                                        <option value="Super Admin">Super Admin</option>
                                        <option value="Admin">Admin</option>
                                        <option value="Moderator">Moderator</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-sm font-medium mb-1 dark:text-gray-300">Account Status</label>
                                    <select x-model="admin.status" 
                                            class="w-full px-3 py-2 border rounded-lg dark:bg-gray-700 dark:border-gray-600 dark:text-white">
                                        <option value="active">Active</option>
                                        <option value="inactive">Inactive</option>
                                        <option value="pending">Pending</option>
                                    </select>
                                </div>
                            </div>
                            
                            <div>
                                <label class="block text-sm font-medium mb-1 dark:text-gray-300">System Access</label>
                                <div class="flex flex-wrap gap-2 mt-2">
                                    <template x-for="(access, index) in admin.systemAccess" :key="index">
                                        <div class="flex items-center bg-gray-100 dark:bg-gray-700 px-2 py-1 rounded">
                                            <span x-text="access" class="text-sm"></span>
                                            <button type="button" @click="admin.systemAccess.splice(index, 1)" 
                                                    class="ml-2 text-red-500 hover:text-red-700">
                                                <i class="fas fa-times"></i>
                                            </button>
                                        </div>
                                    </template>
                                </div>
                                <div class="flex mt-2">
                                    <input type="text" x-model="newAccess" placeholder="Add new access"
                                        class="flex-1 px-3 py-2 border rounded-l-lg dark:bg-gray-700 dark:border-gray-600 dark:text-white">
                                    <button type="button" @click="if(newAccess) { admin.systemAccess.push(newAccess); newAccess = ''; }"
                                            class="px-3 py-2 bg-primary-600 text-white rounded-r-lg hover:bg-primary-700">
                                        Add
                                    </button>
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
        </main>
    </div>
</body>
</html>