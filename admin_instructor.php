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
<html lang="en" x-data="{ 
    darkMode: false, 
    sidebarOpen: false, 
    profileOpen: false, 
    notificationsOpen: false,
    instructorModalOpen: false,
    deleteModalOpen: false,
    selectedInstructor: null,
    instructorsMenuOpen: true,
    studentsMenuOpen: false, 
    logoutModalOpen: false,
    instructors: [],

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
    },

    async addInstructor() {
        try {
            // Validate form
            this.formErrors = {};
            let hasErrors = false;
            
            const requiredFields = {
                instructorId: 'Instructor ID',
                firstName: 'First name',
                lastName: 'Last name',
                email: 'Email',
                department: 'Department',
                position: 'Position'
            };

            Object.entries(requiredFields).forEach(([field, name]) => {
                if (!this.newInstructor[field]) {
                    this.formErrors[field] = `${name} is required`;
                    hasErrors = true;
                }
            });

            if (this.newInstructor.email && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(this.newInstructor.email)) {
                this.formErrors.email = 'Invalid email format';
                hasErrors = true;
            }

            if (hasErrors) return;

            // Process degrees - filter out empty entries
            const degrees = (this.newInstructor.degrees || [])
                .filter(d => d.degree || d.institution || d.year)
                .map(d => ({
                    degree: d.degree || '',
                    institution: d.institution || '',
                    year: d.year || ''
                }));

            const instructorData = {
                ...this.newInstructor,
                middleName: this.newInstructor.middleName || null,
                phone: this.newInstructor.phone || null,
                address: this.newInstructor.address || null,
                degrees: degrees // Use the processed degrees
            };

            const userData = {
                email: this.newInstructor.email,
                password: this.newInstructor.instructorId,
                role: 'instructor'
            };

            const response = await fetch('functions/add_instructor.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    instructor: instructorData,
                    user: userData
                })
            });

            const responseText = await response.text();
            let result;
            
            try {
                result = JSON.parse(responseText);
            } catch (e) {
                throw new Error(`Invalid server response: ${responseText.substring(0, 100)}`);
            }

            if (!response.ok || !result.success) {
                throw new Error(result.message || 'Failed to add instructor');
            }

            this.showNotification('Instructor added successfully', 'success');
            this.instructorModalOpen = false;
            await this.fetchInstructors();

        } catch (error) {
            console.error('Error adding instructor:', error);
            this.showNotification(
                error.message.includes('Invalid server response') 
                    ? 'Server error. Check console for details.'
                    : error.message,
                'error'
            );
        }
    },

    async fetchInstructors() {
        try {
            const response = await fetch('functions/get_instructors.php');
            
            // First check if the response is JSON
            const contentType = response.headers.get('content-type');
            if (!contentType || !contentType.includes('application/json')) {
                const text = await response.text();
                throw new Error(`Invalid response from server: ${text}`);
            }
            
            const result = await response.json();
            
            if (!response.ok || !result.success) {
                throw new Error(result.message || 'Failed to fetch instructors');
            }
            
            // Ensure degrees array exists for each instructor
            this.instructors = result.data.map(instructor => ({
                ...instructor,
                degrees: instructor.degrees || [] // Ensure degrees exists
            }));
            
        } catch (error) {
            console.error('Error fetching instructors:', error);
            this.showNotification(
                error.message || 'An error occurred while fetching instructors', 
                'error'
            );
            this.instructors = []; // Clear instructors on error
        }
    },

    async updateInstructor() {
        try {
            // Validate form
            this.formErrors = {};
            let hasErrors = false;
            
            const requiredFields = {
                instructorId: 'Instructor ID',
                firstName: 'First name',
                lastName: 'Last name',
                email: 'Email',
                department: 'Department',
                position: 'Position'
            };

            Object.entries(requiredFields).forEach(([field, name]) => {
                if (!this.newInstructor[field]) {
                    this.formErrors[field] = `${name} is required`;
                    hasErrors = true;
                }
            });

            if (this.newInstructor.email && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(this.newInstructor.email)) {
                this.formErrors.email = 'Invalid email format';
                hasErrors = true;
            }

            if (hasErrors) return;

            const instructorData = {
                ...this.newInstructor,
                middleName: this.newInstructor.middleName || undefined,
                phone: this.newInstructor.phone || undefined,
                address: this.newInstructor.address || undefined,
                degrees: (this.newInstructor.degrees || []).filter(d => 
                    d.degree || d.institution || d.year
                )
            };

            const response = await fetch('functions/update_instructor.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    id: this.selectedInstructor.id,
                    instructor: instructorData
                })
            });

            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }

            const result = await response.json();

            if (!result.success) {
                throw new Error(result.message || 'Failed to update instructor');
            }

            this.notification = {
                show: true,
                message: 'Instructor updated successfully',
                type: 'success'
            };
            this.instructorModalOpen = false;
            await this.fetchInstructors();

        } catch (error) {
            console.error('Error updating instructor:', error);
            this.notification = {
                show: true,
                message: error.message || 'An error occurred while updating instructor',
                type: 'error'
            };
        }
    },

    async deleteInstructor() {
        try {
            const response = await fetch('functions/delete_instructor.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    id: this.selectedInstructor.id
                })
            });

            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }

            const result = await response.json();

            if (!result.success) {
                throw new Error(result.message || 'Failed to delete instructor');
            }

            this.notification = {
                show: true,
                message: 'Instructor deleted successfully',
                type: 'success'
            };
            this.deleteModalOpen = false;
            await this.fetchInstructors();

        } catch (error) {
            console.error('Error deleting instructor:', error);
            this.notification = {
                show: true,
                message: error.message || 'An error occurred while deleting instructor',
                type: 'error'
            };
        }
    },

    showNotification(message, type = 'success') {
        this.notification = {
            show: true,
            message,
            type
        };
        setTimeout(() => {
            this.notification.show = false;
        }, 5000);
    },

    newInstructor: {
        instructorId: '',
        firstName: '',
        middleName: '',
        lastName: '',
        email: '',
        phone: '',
        birthDate: '',
        gender: 'Male',
        address: '',
        department: '',
        position: '',
        hireDate: '',
        status: 'Active',
        degrees: [{ degree: '', institution: '', year: '' }]
    },
    notification: {
        show: false,
        message: '',
        type: 'success'
    },

    // Add these methods to your x-data object
    formErrors: {},
    searchTerm: '',
    statusFilter: 'All',
    departmentFilter: 'All',
    positionFilter: 'All',
    departments: [
        'Computer Science',
        'Mathematics',
        'Business Administration',
        'Engineering',
        'Humanities',
        'Sciences'
    ],
    positions: [
        'Professor',
        'Associate Professor',
        'Assistant Professor',
        'Instructor',
        'Lecturer',
        'Visiting Professor'
    ],
    instructorStatuses: [
        'Active',
        'On Leave',
        'Sabbatical',
        'Retired',
        'Resigned'
    ]
}" 
x-init="
    darkMode = JSON.parse(localStorage.getItem('darkMode')); 
    $watch('darkMode', value => localStorage.setItem('darkMode', JSON.stringify(value)));
    fetchInstructors();
    fetchAdminData();
"
:class="{ 'dark': darkMode }">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Administrator Instructor Management</title>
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
                        }
                    },
                    transitionProperty: {
                        'height': 'height',
                        'spacing': 'margin, padding',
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
                <span class="text-xl font-semibold dark:text-white">EduReg                </span>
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
                <a href="admin_instructor.php" class="flex items-center px-3 py-2 text-sm font-medium rounded-lg bg-primary-50 text-primary-700 dark:bg-gray-700 dark:text-white">
                    <i class="fas fa-chalkboard-teacher mr-3 text-primary-600 dark:text-primary-400"></i>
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
                        <input type="text" x-model="searchTerm" placeholder="Search instructors..." class="w-full pl-10 pr-4 py-2 rounded-lg border border-gray-300 dark:border-gray-600 bg-gray-50 dark:bg-gray-700 focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-transparent">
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
            <div class="bg-white dark:bg-dark-800 rounded-lg shadow-sm p-6">
                <div class="flex flex-col md:flex-row md:items-center md:justify-between mb-6">
                    <div>
                        <h2 class="text-xl font-semibold dark:text-white">Instructor Management</h2>
                        <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">Manage faculty records and information</p>
                    </div>
                    
                    <div class="flex flex-col sm:flex-row gap-3 mt-4 md:mt-0">
                        <div class="relative">
                            <select x-model="statusFilter" class="block appearance-none w-full bg-gray-50 dark:bg-gray-700 border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-200 py-2 px-4 pr-8 rounded leading-tight focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                                <option value="All">All Status</option>
                                <template x-for="status in instructorStatuses" :key="status">
                                    <option x-text="status" :value="status"></option>
                                </template>
                            </select>
                            <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center px-2 text-gray-700 dark:text-gray-300">
                                <i class="fas fa-chevron-down"></i>
                            </div>
                        </div>
                        
                        <div class="relative">
                            <select x-model="departmentFilter" class="block appearance-none w-full bg-gray-50 dark:bg-gray-700 border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-200 py-2 px-4 pr-8 rounded leading-tight focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                                <option value="All">All Departments</option>
                                <template x-for="department in departments" :key="department">
                                    <option x-text="department" :value="department"></option>
                                </template>
                            </select>
                            <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center px-2 text-gray-700 dark:text-gray-300">
                                <i class="fas fa-chevron-down"></i>
                            </div>
                        </div>
                        
                        <div class="relative">
                            <select x-model="positionFilter" class="block appearance-none w-full bg-gray-50 dark:bg-gray-700 border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-200 py-2 px-4 pr-8 rounded leading-tight focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                                <option value="All">All Positions</option>
                                <template x-for="position in positions" :key="position">
                                    <option x-text="position" :value="position"></option>
                                </template>
                            </select>
                            <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center px-2 text-gray-700 dark:text-gray-300">
                                <i class="fas fa-chevron-down"></i>
                            </div>
                        </div>
                        
                        <button @click="instructorModalOpen = true; selectedInstructor = null; newInstructor = {
                            instructorId: '',
                            firstName: '',
                            middleName: '',
                            lastName: '',
                            email: '',
                            phone: '',
                            birthDate: '',
                            gender: 'Male',
                            address: '',
                            department: '',
                            position: '',
                            hireDate: '',
                            status: 'Active',
                            degrees: [{ degree: '', institution: '', year: '' }]
                        }" 
                                class="bg-primary-600 hover:bg-primary-700 text-white font-medium py-2 px-4 rounded flex items-center justify-center">
                            <i class="fas fa-plus mr-2"></i> Add Instructor
                        </button>
                    </div>
                </div>
                
                <!-- Instructors Table -->
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                        <thead class="bg-gray-50 dark:bg-gray-700">
                            <tr>
                                <th scope="col" class="px-6 py-3 text-center text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Instructor ID</th>
                                <th scope="col" class="px-6 py-3 text-center text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Instructor Name</th>
                                <th scope="col" class="px-6 py-3 text-center text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Contact Info</th>
                                <th scope="col" class="px-6 py-3 text-center text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Academic Info</th>
                                <th scope="col" class="px-6 py-3 text-center text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Status</th>
                                <th scope="col" class="px-6 py-3 text-center text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white dark:bg-dark-800 divide-y divide-gray-200 dark:divide-gray-700">
                            <template x-for="instructor in instructors.filter(i => 
                                (statusFilter === 'All' || i.status === statusFilter) &&
                                (departmentFilter === 'All' || i.department === departmentFilter) &&
                                (positionFilter === 'All' || i.position === positionFilter) &&
                                (searchTerm === '' || 
                                 i.instructorId.toLowerCase().includes(searchTerm.toLowerCase()) || 
                                 i.firstName.toLowerCase().includes(searchTerm.toLowerCase()) ||
                                 i.lastName.toLowerCase().includes(searchTerm.toLowerCase()) ||
                                 i.email.toLowerCase().includes(searchTerm.toLowerCase()))
                            )" :key="instructor.id">
                                <tr>
                                    <td class="px-6 py-4 text-center whitespace-nowrap">
                                        <div class="font-medium dark:text-white" x-text="instructor.instructorId"></div>
                                    </td>
                                    <td class="px-6 py-4 text-center">
                                        <div class="text-gray-900 dark:text-gray-200">
                                            <span x-text="instructor.lastName + ', ' + instructor.firstName + ' ' + (instructor.middleName ? instructor.middleName.charAt(0) + '.' : '')" class="font-medium"></span>
                                            <div class="text-xs text-gray-500 dark:text-gray-400" x-text="instructor.gender + ' | ' + instructor.birthDate"></div>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 text-center">
                                        <div class="text-gray-900 dark:text-gray-200">
                                            <div x-text="instructor.email"></div>
                                            <div class="text-xs text-gray-500 dark:text-gray-400" x-text="instructor.phone"></div>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 text-center">
                                        <div class="text-gray-900 dark:text-gray-200">
                                            <div x-text="instructor.department"></div>
                                            <div class="text-xs text-gray-500 dark:text-gray-400" x-text="instructor.position + ' | ' + instructor.hireDate"></div>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 text-center whitespace-nowrap">
                                        <span x-bind:class="{
                                            'bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-200': instructor.status === 'Active',
                                            'bg-blue-100 text-blue-800 dark:bg-blue-900 dark:text-blue-200': instructor.status === 'On Leave',
                                            'bg-purple-100 text-purple-800 dark:bg-purple-900 dark:text-purple-200': instructor.status === 'Sabbatical',
                                            'bg-gray-100 text-gray-800 dark:bg-gray-700 dark:text-gray-200': instructor.status === 'Retired',
                                            'bg-red-100 text-red-800 dark:bg-red-900 dark:text-red-200': instructor.status === 'Resigned'
                                        }" class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full" x-text="instructor.status"></span>
                                        <div class="text-xs text-gray-500 dark:text-gray-400 mt-1" x-text="'Since: ' + instructor.hireDate"></div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-center text-sm font-medium">
                                        <div class="relative inline-block text-left" x-data="{ open: false }">
                                            <!-- 3-dot menu button -->
                                            <button @click.stop="open = !open" 
                                                    class="inline-flex items-center justify-center p-1 rounded-full text-gray-400 hover:text-gray-600 dark:hover:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-700 focus:outline-none">
                                                <span class="sr-only">Open options</span>
                                                <svg class="h-5 w-5" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor">
                                                    <path d="M6 10a2 2 0 11-4 0 2 2 0 014 0zM12 10a2 2 0 11-4 0 2 2 0 014 0zM16 12a2 2 0 100-4 2 2 0 000 4z" />
                                                </svg>
                                            </button>

                                            <!-- Dropdown menu -->
                                            <div x-show="open" 
                                                @click.away="open = false"
                                                x-transition:enter="transition ease-out duration-100"
                                                x-transition:enter-start="transform opacity-0 scale-95"
                                                x-transition:enter-end="transform opacity-100 scale-100"
                                                x-transition:leave="transition ease-in duration-75"
                                                x-transition:leave-start="transform opacity-100 scale-100"
                                                x-transition:leave-end="transform opacity-0 scale-95"
                                                class="origin-top-right absolute right-0 mt-2 w-32 rounded-md shadow-lg bg-white dark:bg-gray-800 ring-1 ring-black ring-opacity-5 dark:ring-gray-600 z-10"
                                                x-cloak>
                                                <div class="py-1" role="menu" aria-orientation="vertical">
                                                    <button @click="open = false; selectedInstructor = instructor; newInstructor = {...instructor, degrees: [...instructor.degrees]}; instructorModalOpen = true"
                                                            class="block w-full text-left px-4 py-2 text-sm text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-700"
                                                            role="menuitem">
                                                        Edit
                                                    </button>
                                                    <button @click="open = false; selectedInstructor = instructor; deleteModalOpen = true"
                                                            class="block w-full text-left px-4 py-2 text-sm text-red-600 dark:text-red-400 hover:bg-gray-100 dark:hover:bg-gray-700"
                                                            role="menuitem">
                                                        Delete
                                                    </button>
                                                </div>
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>
                
                <!-- Empty State -->
                <div x-show="instructors.filter(i => 
                    (statusFilter === 'All' || i.status === statusFilter) &&
                    (departmentFilter === 'All' || i.department === departmentFilter) &&
                    (positionFilter === 'All' || i.position === positionFilter) &&
                    (searchTerm === '' || 
                     i.instructorId.toLowerCase().includes(searchTerm.toLowerCase()) || 
                     i.firstName.toLowerCase().includes(searchTerm.toLowerCase()) ||
                     i.lastName.toLowerCase().includes(searchTerm.toLowerCase()) ||
                     i.email.toLowerCase().includes(searchTerm.toLowerCase()))
                ).length === 0" class="text-center py-12" x-cloak>
                    <i class="fas fa-chalkboard-teacher text-4xl text-gray-400 dark:text-gray-500 mb-4"></i>
                    <h3 class="text-lg font-medium text-gray-500 dark:text-gray-400">No instructors found</h3>
                    <p class="text-gray-400 dark:text-gray-500 mt-1">Add a new instructor record or adjust your filters</p>
                    <button @click="instructorModalOpen = true; selectedInstructor = null; newInstructor = {
                        instructorId: '',
                        firstName: '',
                        middleName: '',
                        lastName: '',
                        email: '',
                        phone: '',
                        birthDate: '',
                        gender: 'Male',
                        address: '',
                        department: '',
                        position: '',
                        hireDate: '',
                        status: 'Active',
                        degrees: [{ degree: '', institution: '', year: '' }]
                    }" 
                            class="mt-4 bg-primary-600 hover:bg-primary-700 text-white font-medium py-2 px-4 rounded inline-flex items-center">
                        <i class="fas fa-plus mr-2"></i> Add Instructor
                    </button>
                </div>
                
                <!-- Pagination -->
                <div class="flex items-center justify-between mt-6" x-show="instructors.filter(i => 
                    (statusFilter === 'All' || i.status === statusFilter) &&
                    (departmentFilter === 'All' || i.department === departmentFilter) &&
                    (positionFilter === 'All' || i.position === positionFilter) &&
                    (searchTerm === '' || 
                     i.instructorId.toLowerCase().includes(searchTerm.toLowerCase()) || 
                     i.firstName.toLowerCase().includes(searchTerm.toLowerCase()) ||
                     i.lastName.toLowerCase().includes(searchTerm.toLowerCase()) ||
                     i.email.toLowerCase().includes(searchTerm.toLowerCase()))
                ).length > 0" x-cloak>
                    <div class="text-sm text-gray-500 dark:text-gray-400">
                        Showing <span class="font-medium">1</span> to <span class="font-medium" x-text="instructors.filter(i => 
                            (statusFilter === 'All' || i.status === statusFilter) &&
                            (departmentFilter === 'All' || i.department === departmentFilter) &&
                            (positionFilter === 'All' || i.position === positionFilter) &&
                            (searchTerm === '' || 
                             i.instructorId.toLowerCase().includes(searchTerm.toLowerCase()) || 
                             i.firstName.toLowerCase().includes(searchTerm.toLowerCase()) ||
                             i.lastName.toLowerCase().includes(searchTerm.toLowerCase()) ||
                             i.email.toLowerCase().includes(searchTerm.toLowerCase()))
                        ).length"></span> of <span class="font-medium" x-text="instructors.filter(i => 
                            (statusFilter === 'All' || i.status === statusFilter) &&
                            (departmentFilter === 'All' || i.department === departmentFilter) &&
                            (positionFilter === 'All' || i.position === positionFilter) &&
                            (searchTerm === '' || 
                             i.instructorId.toLowerCase().includes(searchTerm.toLowerCase()) || 
                             i.firstName.toLowerCase().includes(searchTerm.toLowerCase()) ||
                             i.lastName.toLowerCase().includes(searchTerm.toLowerCase()) ||
                             i.email.toLowerCase().includes(searchTerm.toLowerCase()))
                        ).length"></span> instructors
                    </div>
                    <div class="flex space-x-2">
                        <button class="px-3 py-1 rounded border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-600">
                            Previous
                        </button>
                        <button class="px-3 py-1 rounded border border-primary-600 bg-primary-600 text-white hover:bg-primary-700">
                            1
                        </button>
                        <button class="px-3 py-1 rounded border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-600">
                            2
                        </button>
                        <button class="px-3 py-1 rounded border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-600">
                            Next
                        </button>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <!-- Add/Edit Instructor Modal -->
    <div x-show="instructorModalOpen" 
         class="fixed inset-0 z-50 overflow-y-auto" 
         x-cloak>
        <div class="flex items-center justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
            <!-- Background overlay -->
            <div class="fixed inset-0 transition-opacity" aria-hidden="true">
                <div class="absolute inset-0 bg-gray-500 dark:bg-gray-900 opacity-75" @click="instructorModalOpen = false"></div>
            </div>
            
                       <!-- Modal panel -->
                       <div class="inline-block align-bottom bg-white dark:bg-dark-800 rounded-lg text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-4xl sm:w-full" 
                       role="dialog" 
                       aria-modal="true" 
                       aria-labelledby="modal-headline">
                      <div class="bg-white dark:bg-dark-800 px-4 pt-5 pb-4 sm:p-6 sm:pb-4">
                          <div class="sm:flex sm:items-start">
                              <div class="mt-3 text-center sm:mt-0 sm:ml-4 sm:text-left w-full">
                                  <h3 class="text-lg leading-6 font-medium text-gray-900 dark:text-white" id="modal-headline">
                                      <span x-text="selectedInstructor ? 'Edit Instructor Record' : 'Add New Instructor Record'"></span>
                                  </h3>
                                  <div class="mt-4">
                                      <form @submit.prevent="selectedInstructor ? updateInstructor() : addInstructor()">
                                          <div class="grid grid-cols-1 gap-y-4 gap-x-6 sm:grid-cols-6">
                                              <!-- Personal Information Section -->
                                              <div class="sm:col-span-6 border-b border-gray-200 dark:border-gray-700 pb-4 mb-4">
                                                  <h4 class="text-md font-medium text-gray-900 dark:text-white">Personal Information</h4>
                                              </div>
                                              
                                              <div class="sm:col-span-2">
                                                  <label for="instructor-id" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Instructor ID</label>
                                                  <input type="text" x-model="newInstructor.instructorId" id="instructor-id" 
                                                         class="mt-1 block w-full border border-gray-300 dark:border-gray-600 rounded-md shadow-sm py-2 px-3 focus:outline-none focus:ring-primary-500 focus:border-primary-500 dark:bg-gray-700 dark:text-white">
                                              </div>
                                              
                                              <div class="sm:col-span-2">
                                                  <label for="first-name" class="block text-sm font-medium text-gray-700 dark:text-gray-300">First Name</label>
                                                  <input type="text" x-model="newInstructor.firstName" id="first-name" 
                                                         class="mt-1 block w-full border border-gray-300 dark:border-gray-600 rounded-md shadow-sm py-2 px-3 focus:outline-none focus:ring-primary-500 focus:border-primary-500 dark:bg-gray-700 dark:text-white">
                                              </div>
                                              
                                              <div class="sm:col-span-1">
                                                  <label for="middle-name" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Middle Name</label>
                                                  <input type="text" x-model="newInstructor.middleName" id="middle-name" 
                                                         class="mt-1 block w-full border border-gray-300 dark:border-gray-600 rounded-md shadow-sm py-2 px-3 focus:outline-none focus:ring-primary-500 focus:border-primary-500 dark:bg-gray-700 dark:text-white">
                                              </div>
                                              
                                              <div class="sm:col-span-1">
                                                  <label for="last-name" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Last Name</label>
                                                  <input type="text" x-model="newInstructor.lastName" id="last-name" 
                                                         class="mt-1 block w-full border border-gray-300 dark:border-gray-600 rounded-md shadow-sm py-2 px-3 focus:outline-none focus:ring-primary-500 focus:border-primary-500 dark:bg-gray-700 dark:text-white">
                                              </div>
                                              
                                              <div class="sm:col-span-2">
                                                  <label for="gender" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Gender</label>
                                                  <select x-model="newInstructor.gender" id="gender" 
                                                         class="mt-1 block w-full border border-gray-300 dark:border-gray-600 rounded-md shadow-sm py-2 px-3 focus:outline-none focus:ring-primary-500 focus:border-primary-500 dark:bg-gray-700 dark:text-white">
                                                      <option value="Male">Male</option>
                                                      <option value="Female">Female</option>
                                                      <option value="Other">Other</option>
                                                  </select>
                                              </div>
                                              
                                              <div class="sm:col-span-2">
                                                  <label for="birth-date" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Birth Date</label>
                                                  <input type="date" x-model="newInstructor.birthDate" id="birth-date" 
                                                         class="mt-1 block w-full border border-gray-300 dark:border-gray-600 rounded-md shadow-sm py-2 px-3 focus:outline-none focus:ring-primary-500 focus:border-primary-500 dark:bg-gray-700 dark:text-white">
                                              </div>
                                              
                                              <div class="sm:col-span-2">
                                                  <label for="email" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Email</label>
                                                  <input type="email" x-model="newInstructor.email" id="email" 
                                                         class="mt-1 block w-full border border-gray-300 dark:border-gray-600 rounded-md shadow-sm py-2 px-3 focus:outline-none focus:ring-primary-500 focus:border-primary-500 dark:bg-gray-700 dark:text-white">
                                              </div>
                                              
                                              <div class="sm:col-span-2">
                                                  <label for="phone" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Phone</label>
                                                  <input type="tel" x-model="newInstructor.phone" id="phone" 
                                                         class="mt-1 block w-full border border-gray-300 dark:border-gray-600 rounded-md shadow-sm py-2 px-3 focus:outline-none focus:ring-primary-500 focus:border-primary-500 dark:bg-gray-700 dark:text-white">
                                              </div>
                                              
                                              <div class="sm:col-span-4">
                                                  <label for="address" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Address</label>
                                                  <input type="text" x-model="newInstructor.address" id="address" 
                                                         class="mt-1 block w-full border border-gray-300 dark:border-gray-600 rounded-md shadow-sm py-2 px-3 focus:outline-none focus:ring-primary-500 focus:border-primary-500 dark:bg-gray-700 dark:text-white">
                                              </div>
                                              
                                              <!-- Academic Information Section -->
                                              <div class="sm:col-span-6 border-b border-gray-200 dark:border-gray-700 pb-4 mb-4 mt-4">
                                                  <h4 class="text-md font-medium text-gray-900 dark:text-white">Academic Information</h4>
                                              </div>
                                              
                                              <div class="sm:col-span-3">
                                                  <label for="department" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Department</label>
                                                  <select x-model="newInstructor.department" id="department" 
                                                         class="mt-1 block w-full border border-gray-300 dark:border-gray-600 rounded-md shadow-sm py-2 px-3 focus:outline-none focus:ring-primary-500 focus:border-primary-500 dark:bg-gray-700 dark:text-white">
                                                      <option value="">Select department</option>
                                                      <template x-for="dept in departments" :key="dept">
                                                          <option x-text="dept" :value="dept"></option>
                                                      </template>
                                                  </select>
                                              </div>
                                              
                                              <div class="sm:col-span-3">
                                                  <label for="position" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Position</label>
                                                  <select x-model="newInstructor.position" id="position" 
                                                         class="mt-1 block w-full border border-gray-300 dark:border-gray-600 rounded-md shadow-sm py-2 px-3 focus:outline-none focus:ring-primary-500 focus:border-primary-500 dark:bg-gray-700 dark:text-white">
                                                      <option value="">Select position</option>
                                                      <template x-for="pos in positions" :key="pos">
                                                          <option x-text="pos" :value="pos"></option>
                                                      </template>
                                                  </select>
                                              </div>
                                              
                                              <div class="sm:col-span-2">
                                                  <label for="hire-date" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Hire Date</label>
                                                  <input type="date" x-model="newInstructor.hireDate" id="hire-date" 
                                                         class="mt-1 block w-full border border-gray-300 dark:border-gray-600 rounded-md shadow-sm py-2 px-3 focus:outline-none focus:ring-primary-500 focus:border-primary-500 dark:bg-gray-700 dark:text-white">
                                              </div>
                                              
                                              <div class="sm:col-span-2">
                                                  <label for="status" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Status</label>
                                                  <select x-model="newInstructor.status" id="status" 
                                                         class="mt-1 block w-full border border-gray-300 dark:border-gray-600 rounded-md shadow-sm py-2 px-3 focus:outline-none focus:ring-primary-500 focus:border-primary-500 dark:bg-gray-700 dark:text-white">
                                                      <template x-for="status in instructorStatuses" :key="status">
                                                          <option x-text="status" :value="status"></option>
                                                      </template>
                                                  </select>
                                              </div>
                                              
                                              <!-- Educational Background Section -->
                                              <div class="sm:col-span-6 border-b border-gray-200 dark:border-gray-700 pb-4 mb-4 mt-4">
                                                  <h4 class="text-md font-medium text-gray-900 dark:text-white">Educational Background</h4>
                                              </div>
                                              
                                              <template x-for="(degree, index) in newInstructor.degrees" :key="index">
                                                  <div class="sm:col-span-6 grid grid-cols-1 sm:grid-cols-3 gap-4 border-b border-gray-200 dark:border-gray-700 pb-4 mb-4">
                                                      <div>
                                                          <label :for="'degree-' + index" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Degree</label>
                                                          <input type="text" x-model="degree.degree" :id="'degree-' + index" 
                                                                 class="mt-1 block w-full border border-gray-300 dark:border-gray-600 rounded-md shadow-sm py-2 px-3 focus:outline-none focus:ring-primary-500 focus:border-primary-500 dark:bg-gray-700 dark:text-white">
                                                      </div>
                                                      <div>
                                                          <label :for="'institution-' + index" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Institution</label>
                                                          <input type="text" x-model="degree.institution" :id="'institution-' + index" 
                                                                 class="mt-1 block w-full border border-gray-300 dark:border-gray-600 rounded-md shadow-sm py-2 px-3 focus:outline-none focus:ring-primary-500 focus:border-primary-500 dark:bg-gray-700 dark:text-white">
                                                      </div>
                                                      <div class="flex items-end space-x-2">
                                                          <div class="flex-1">
                                                              <label :for="'year-' + index" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Year</label>
                                                              <input type="text" x-model="degree.year" :id="'year-' + index" 
                                                                     class="mt-1 block w-full border border-gray-300 dark:border-gray-600 rounded-md shadow-sm py-2 px-3 focus:outline-none focus:ring-primary-500 focus:border-primary-500 dark:bg-gray-700 dark:text-white">
                                                          </div>
                                                          <button type="button" @click="newInstructor.degrees.splice(index, 1)" 
                                                                  class="mb-1 px-3 py-2 bg-red-100 dark:bg-red-900 text-red-600 dark:text-red-300 rounded-md hover:bg-red-200 dark:hover:bg-red-800">
                                                              <i class="fas fa-trash"></i>
                                                          </button>
                                                      </div>
                                                  </div>
                                              </template>
                                              
                                              <div class="sm:col-span-6">
                                                  <button type="button" @click="newInstructor.degrees.push({ degree: '', institution: '', year: '' })" 
                                                          class="inline-flex items-center px-3 py-2 border border-gray-300 dark:border-gray-600 shadow-sm text-sm leading-4 font-medium rounded-md text-gray-700 dark:text-gray-200 bg-white dark:bg-gray-700 hover:bg-gray-50 dark:hover:bg-gray-600 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-primary-500">
                                                      <i class="fas fa-plus mr-2"></i> Add Degree
                                                  </button>
                                              </div>
                                          </div>
                                          
                                          <div class="mt-6 flex justify-end space-x-3">
                                              <button type="button" @click="instructorModalOpen = false" 
                                                      class="px-4 py-2 border border-gray-300 dark:border-gray-600 rounded-md shadow-sm text-sm font-medium text-gray-700 dark:text-gray-200 bg-white dark:bg-gray-700 hover:bg-gray-50 dark:hover:bg-gray-600 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-primary-500">
                                                  Cancel
                                              </button>
                                              <button type="submit" 
                                                      class="px-4 py-2 border border-transparent rounded-md shadow-sm text-sm font-medium text-white bg-primary-600 hover:bg-primary-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-primary-500">
                                                  <span x-text="selectedInstructor ? 'Update Instructor' : 'Add Instructor'"></span>
                                              </button>
                                          </div>
                                      </form>
                                  </div>
                              </div>
                          </div>
                      </div>
                  </div>
              </div>
          </div>
      
          <!-- Delete Confirmation Modal -->
          <div x-show="deleteModalOpen" 
               class="fixed inset-0 z-50 overflow-y-auto" 
               x-cloak>
              <div class="flex items-center justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
                  <!-- Background overlay -->
                  <div class="fixed inset-0 transition-opacity" aria-hidden="true">
                      <div class="absolute inset-0 bg-gray-500 dark:bg-gray-900 opacity-75" @click="deleteModalOpen = false"></div>
                  </div>
                  
                  <!-- Modal panel -->
                  <div class="inline-block align-bottom bg-white dark:bg-dark-800 rounded-lg text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full" 
                       role="dialog" 
                       aria-modal="true" 
                       aria-labelledby="modal-headline">
                      <div class="bg-white dark:bg-dark-800 px-4 pt-5 pb-4 sm:p-6 sm:pb-4">
                          <div class="sm:flex sm:items-start">
                              <div class="mx-auto flex-shrink-0 flex items-center justify-center h-12 w-12 rounded-full bg-red-100 dark:bg-red-900 sm:mx-0 sm:h-10 sm:w-10">
                                  <i class="fas fa-exclamation-triangle text-red-600 dark:text-red-400"></i>
                              </div>
                              <div class="mt-3 text-center sm:mt-0 sm:ml-4 sm:text-left">
                                  <h3 class="text-lg leading-6 font-medium text-gray-900 dark:text-white" id="modal-headline">
                                      Delete instructor record
                                  </h3>
                                  <div class="mt-2">
                                      <p class="text-sm text-gray-500 dark:text-gray-400">
                                          Are you sure you want to delete the instructor record for <span x-text="selectedInstructor ? selectedInstructor.firstName + ' ' + selectedInstructor.lastName : ''" class="font-medium"></span>? This action cannot be undone.
                                      </p>
                                  </div>
                              </div>
                          </div>
                      </div>
                      <div class="bg-gray-50 dark:bg-gray-700 px-4 py-3 sm:px-6 sm:flex sm:flex-row-reverse">
                          <button type="button" @click="
                              instructors = instructors.filter(i => i.id !== selectedInstructor.id);
                              notification.show = true;
                              notification.message = 'Instructor record deleted successfully';
                              notification.type = 'success';
                              deleteModalOpen = false;
                          " class="w-full inline-flex justify-center rounded-md border border-transparent shadow-sm px-4 py-2 bg-red-600 text-base font-medium text-white hover:bg-red-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-red-500 sm:ml-3 sm:w-auto sm:text-sm">
                              Delete
                          </button>
                          <button type="button" @click="deleteModalOpen = false" class="mt-3 w-full inline-flex justify-center rounded-md border border-gray-300 dark:border-gray-600 shadow-sm px-4 py-2 bg-white dark:bg-gray-600 text-base font-medium text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-500 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-primary-500 sm:mt-0 sm:ml-3 sm:w-auto sm:text-sm">
                              Cancel
                          </button>
                      </div>
                  </div>
              </div>
          </div>

          <!-- Logout Confirmation Modal -->
            <div x-show="logoutModalOpen" class="fixed inset-0 z-50 overflow-y-auto" x-cloak>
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
      
          <script>
              // Initialize Alpine.js
              document.addEventListener('alpine:init', () => {
                  Alpine.data('instructorManagement', () => ({
                      init() {
                          // Any initialization code can go here
                      },
                      
                      // Function to validate form
                      validateForm() {
                          this.formErrors = {};
                          let isValid = true;
                          
                          if (!this.newInstructor.instructorId) {
                              this.formErrors.instructorId = 'Instructor ID is required';
                              isValid = false;
                          }
                          
                          if (!this.newInstructor.firstName) {
                              this.formErrors.firstName = 'First name is required';
                              isValid = false;
                          }
                          
                          if (!this.newInstructor.lastName) {
                              this.formErrors.lastName = 'Last name is required';
                              isValid = false;
                          }
                          
                          if (!this.newInstructor.email) {
                              this.formErrors.email = 'Email is required';
                              isValid = false;
                          } else if (!/^\S+@\S+\.\S+$/.test(this.newInstructor.email)) {
                              this.formErrors.email = 'Email is invalid';
                              isValid = false;
                          }
                          
                          if (!this.newInstructor.department) {
                              this.formErrors.department = 'Department is required';
                              isValid = false;
                          }
                          
                          if (!this.newInstructor.position) {
                              this.formErrors.position = 'Position is required';
                              isValid = false;
                          }
                          
                          return isValid;
                      }
                  }));
              });
          </script>
      </body>
      </html>