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
    studentModalOpen: false,
    deleteModalOpen: false,
    selectedStudent: null,
    logoutModalOpen: false,
    studentsMenuOpen: true,
    students: [
        
    ],
    newStudent: {
        studentId: '',
        firstName: '',
        middleName: '',
        lastName: '',
        email: '',
        phone: '',
        birthDate: '',
        gender: 'Male',
        address: '',
        college: '',
        program: '',
        yearLevel: '',
        enrollmentStatus: 'Regular',
        admissionDate: '',
        status: 'Active'
    },
    notification: {
        show: false,
        message: '',
        type: 'success'
    },
    formErrors: {},
    searchTerm: '',
    statusFilter: 'All',
    collegeFilter: 'All',
    programFilter: 'All',
    colleges: [
        'College of Engineering',
        'College of Arts and Sciences',
        'College of Business',
        'College of Education',
        'College of Medicine'
    ],
    programs: {
        'College of Engineering': [
            'Bachelor of Science in Computer Science',
            'Bachelor of Science in Civil Engineering',
            'Bachelor of Science in Electrical Engineering',
            'Bachelor of Science in Mechanical Engineering'
        ],
        'College of Arts and Sciences': [
            'Bachelor of Arts in Psychology',
            'Bachelor of Arts in Communication',
            'Bachelor of Science in Biology',
            'Bachelor of Science in Mathematics'
        ],
        'College of Business': [
            'Bachelor of Science in Business Administration',
            'Bachelor of Science in Accountancy',
            'Bachelor of Science in Entrepreneurship',
            'Bachelor of Science in Economics'
        ],
        'College of Education': [
            'Bachelor of Elementary Education',
            'Bachelor of Secondary Education',
            'Bachelor of Special Education'
        ],
        'College of Medicine': [
            'Doctor of Medicine',
            'Bachelor of Science in Nursing',
            'Bachelor of Science in Pharmacy'
        ]
    },
    yearLevels: [
        '1st Year',
        '2nd Year',
        '3rd Year',
        '4th Year',
        '5th Year'
    ],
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
    enrollmentStatuses: [
        'Regular',
        'Irregular',
        'Probationary',
        'Leave of Absence'
    ],
    studentStatuses: [
        'Active',
        'Inactive',
        'Graduated',
        'Transferred',
        'Dismissed'
    ],
    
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
    
    async addStudent() {
        try {
            // Clear previous errors
            this.formErrors = {};
            let hasErrors = false;

            // Validate required fields
            const requiredFields = {
                studentId: 'Student ID',
                firstName: 'First name',
                lastName: 'Last name',
                email: 'Email',
                college: 'College',
                program: 'Program',
                yearLevel: 'Year level'
            };

            // Check required fields
            Object.entries(requiredFields).forEach(([field, name]) => {
                if (!this.newStudent[field]) {
                    this.formErrors[field] = `${name} is required`;
                    hasErrors = true;
                }
            });

            // Validate email format
            if (this.newStudent.email && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(this.newStudent.email)) {
                this.formErrors.email = 'Invalid email format';
                hasErrors = true;
            }

            if (hasErrors) {
                return;
            }

            // Prepare data for API
            const studentData = {
                ...this.newStudent,
                // Remove empty optional fields
                middleName: this.newStudent.middleName || undefined,
                phone: this.newStudent.phone || undefined,
                address: this.newStudent.address || undefined,
                birthDate: this.newStudent.birthDate || undefined,
                admissionDate: this.newStudent.admissionDate || undefined
            };

            const userData = {
                email: this.newStudent.email,
                password: this.newStudent.studentId, // Using student ID as password
                role: 'student'
            };

            // Make API call
            const response = await fetch('functions/add_student.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    student: studentData,
                    user: userData
                })
            });

            // First check if response is JSON
            const contentType = response.headers.get('content-type');
            if (!contentType || !contentType.includes('application/json')) {
                const text = await response.text();
                throw new Error(`Invalid response from server: ${text}`);
            }

            const result = await response.json();

            if (!response.ok || !result.success) {
                throw new Error(result.message || 'Failed to add student');
            }

            // Success handling
            this.showNotification('Student added successfully', 'success');
            this.studentModalOpen = false;
            
            // Reset form
            this.newStudent = {
                studentId: '',
                firstName: '',
                middleName: '',
                lastName: '',
                email: '',
                phone: '',
                birthDate: '',
                gender: 'Male',
                address: '',
                college: '',
                program: '',
                yearLevel: '',
                enrollmentStatus: 'Regular',
                admissionDate: '',
                status: 'Active'
            };
            
            // Refresh student list
            await this.fetchStudents();

        } catch (error) {
            console.error('Error adding student:', error);
            this.showNotification(
                error.message || 'An error occurred while adding student', 
                'error'
            );
        }
    },
    
    async fetchStudents() {
        try {
            const response = await fetch('functions/get_students.php');
            
            // First check if the response is JSON
            const contentType = response.headers.get('content-type');
            if (!contentType || !contentType.includes('application/json')) {
                const text = await response.text();
                throw new Error(`Invalid response from server: ${text}`);
            }
            
            const result = await response.json();
            
            if (!response.ok || !result.success) {
                throw new Error(result.message || 'Failed to fetch students');
            }
            
            this.students = result.data;
        } catch (error) {
            console.error('Error fetching students:', error);
            this.showNotification(
                error.message || 'An error occurred while fetching students', 
                'error'
            );
        }
    },
    
    async updateStudent() {
        try {
            // Basic validation (same as addStudent)
            this.formErrors = {};
            let hasErrors = false;
            
            if (!this.newStudent.studentId) {
                this.formErrors.studentId = 'Student ID is required';
                hasErrors = true;
            }
            // ... (other validations same as addStudent)
            
            if (hasErrors) {
                return;
            }

            const response = await fetch('functions/update_student.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    id: this.selectedStudent.id,
                    student: this.newStudent
                })
            });

            const result = await response.json();

            if (result.success) {
                this.showNotification('Student updated successfully', 'success');
                this.studentModalOpen = false;
                await this.fetchStudents();
            } else {
                this.showNotification(result.message || 'Failed to update student', 'error');
            }
        } catch (error) {
            console.error('Error updating student:', error);
            this.showNotification('An error occurred while updating student', 'error');
        }
    },
    
    async deleteStudent() {
        if (!this.selectedStudent?.id) {
            this.showNotification('No student selected for deletion', 'error');
            return;
        }

        try {
            this.isProcessing = true; // Add loading state
            const response = await fetch('functions/delete_student.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    id: this.selectedStudent.id
                })
            });

            // Check for HTTP errors
            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }

            const result = await response.json();

            // Handle cases where response isn't valid JSON
            if (typeof result !== 'object' || result === null) {
                throw new Error('Invalid server response');
            }

            if (result.success) {
                this.showNotification('Student deleted successfully', 'success');
                this.deleteModalOpen = false;
                this.selectedStudent = null; // Clear selection
                
                // Refresh student list with error handling
                try {
                    await this.fetchStudents();
                } catch (fetchError) {
                    console.error('Error refreshing student list:', fetchError);
                    this.showNotification('Student deleted but could not refresh list', 'warning');
                }
            } else {
                // Handle specific error messages from server
                const errorMessage = result.message || 'Failed to delete student';
                this.showNotification(errorMessage, 'error');
                
                // Log additional details for debugging
                if (result.errorDetails) {
                    console.error('Delete error details:', result.errorDetails);
                }
            }
        } catch (error) {
            console.error('Error deleting student:', error);
            
            // Differentiate between network errors and other errors
            const message = error instanceof TypeError && error.message.includes('Failed to fetch') 
                ? 'Network error - please check your connection'
                : 'An unexpected error occurred while deleting student';
                
            this.showNotification(message, 'error');
        } finally {
            this.isProcessing = false; // Clear loading state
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
    darkMode = JSON.parse(localStorage.getItem('darkMode')); 
    $watch('darkMode', value => localStorage.setItem('darkMode', JSON.stringify(value)));
    fetchStudents(); 
    fetchAdminData();
"
:class="{ 'dark': darkMode }">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Administrator Student Management</title>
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
                <a href="admin_instructor.php" class="flex items-center px-3 py-2 text-sm font-medium rounded-lg text-gray-600 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-gray-700">
                    <i class="fas fa-chalkboard-teacher mr-3"></i>
                    Instructors
                </a>
                <a href="admin_grade.php" class="flex items-center px-3 py-2 text-sm font-medium rounded-lg bg-primary-50 text-primary-700 dark:bg-gray-700 dark:text-white">
                    <i class="fas fa-users mr-3 text-primary-600 dark:text-primary-400"></i>
                    Student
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
                        <input type="text" x-model="searchTerm" placeholder="Search students..." class="w-full pl-10 pr-4 py-2 rounded-lg border border-gray-300 dark:border-gray-600 bg-gray-50 dark:bg-gray-700 focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-transparent">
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
                        <h2 class="text-xl font-semibold dark:text-white">Student Management</h2>
                        <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">Manage student records and information</p>
                    </div>
                    
                    <div class="flex flex-col sm:flex-row gap-3 mt-4 md:mt-0">
                        <div class="relative">
                            <select x-model="statusFilter" class="block appearance-none w-full bg-gray-50 dark:bg-gray-700 border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-200 py-2 px-4 pr-8 rounded leading-tight focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                                <option value="All">All Status</option>
                                <template x-for="status in studentStatuses" :key="status">
                                    <option x-text="status" :value="status"></option>
                                </template>
                            </select>
                            <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center px-2 text-gray-700 dark:text-gray-300">
                                <i class="fas fa-chevron-down"></i>
                            </div>
                        </div>
                        
                        <div class="relative">
                            <select x-model="collegeFilter" class="block appearance-none w-full bg-gray-50 dark:bg-gray-700 border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-200 py-2 px-4 pr-8 rounded leading-tight focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                                <option value="All">All Colleges</option>
                                <template x-for="college in colleges" :key="college">
                                    <option x-text="college" :value="college"></option>
                                </template>
                            </select>
                            <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center px-2 text-gray-700 dark:text-gray-300">
                                <i class="fas fa-chevron-down"></i>
                            </div>
                        </div>
                        
                        <div class="relative">
                            <select x-model="programFilter" class="block appearance-none w-full bg-gray-50 dark:bg-gray-700 border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-200 py-2 px-4 pr-8 rounded leading-tight focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                                <option value="All">All Programs</option>
                                <template x-for="program in collegeFilter !== 'All' ? programs[collegeFilter] : []" :key="program">
                                    <option x-text="program" :value="program"></option>
                                </template>
                            </select>
                            <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center px-2 text-gray-700 dark:text-gray-300">
                                <i class="fas fa-chevron-down"></i>
                            </div>
                        </div>
                        
                        <button @click="studentModalOpen = true; selectedStudent = null; newStudent = {
                            studentId: '',
                            firstName: '',
                            middleName: '',
                            lastName: '',
                            email: '',
                            phone: '',
                            birthDate: '',
                            gender: 'Male',
                            address: '',
                            college: '',
                            program: '',
                            yearLevel: '',
                            enrollmentStatus: 'Regular',
                            admissionDate: '',
                            status: 'Active'
                        }" 
                                class="bg-primary-600 hover:bg-primary-700 text-white font-medium py-2 px-4 rounded flex items-center justify-center">
                            <i class="fas fa-plus mr-2"></i> Add Student
                        </button>
                    </div>
                </div>
                
                <!-- Students Table -->
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                        <thead class="bg-gray-50 dark:bg-gray-700">
                            <tr>
                                <th scope="col" class="px-6 py-3 text-center text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Student ID</th>
                                <th scope="col" class="px-6 py-3 text-center text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Student Name</th>
                                <th scope="col" class="px-6 py-3 text-center text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Contact Info</th>
                                <th scope="col" class="px-6 py-3 text-center text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Academic Info</th>
                                <th scope="col" class="px-6 py-3 text-center text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Status</th>
                                <th scope="col" class="px-6 py-3 text-right text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white dark:bg-dark-800 divide-y divide-gray-200 dark:divide-gray-700">
                            <template x-for="student in students.filter(s => 
                                (statusFilter === 'All' || s.status === statusFilter) &&
                                (collegeFilter === 'All' || s.college === collegeFilter) &&
                                (programFilter === 'All' || s.program === programFilter) &&
                                (searchTerm === '' || 
                                 s.studentId.toLowerCase().includes(searchTerm.toLowerCase()) || 
                                 s.firstName.toLowerCase().includes(searchTerm.toLowerCase()) ||
                                 s.lastName.toLowerCase().includes(searchTerm.toLowerCase()) ||
                                 s.email.toLowerCase().includes(searchTerm.toLowerCase()))
                            )" :key="student.id">
                                <tr>
                                    <td class="px-6 py-4 text-center whitespace-nowrap">
                                        <div class="font-medium dark:text-white" x-text="student.studentId"></div>
                                    </td>
                                    <td class="px-6 py-4 text-center">
                                        <div class="text-gray-900 dark:text-gray-200">
                                            <span x-text="student.lastName + ', ' + student.firstName + ' ' + (student.middleName ? student.middleName.charAt(0) + '.' : '')" class="font-medium"></span>
                                            <div class="text-xs text-gray-500 dark:text-gray-400" x-text="student.gender + ' | ' + student.birthDate"></div>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 text-center">
                                        <div class="text-gray-900 dark:text-gray-200">
                                            <div x-text="student.email"></div>
                                            <div class="text-xs text-gray-500 dark:text-gray-400" x-text="student.phone"></div>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 text-center">
                                        <div class="text-gray-900 dark:text-gray-200">
                                            <div x-text="student.college"></div>
                                            <div class="text-xs text-gray-500 dark:text-gray-400" x-text="student.program + ' | ' + student.yearLevel"></div>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 text-center whitespace-nowrap">
                                        <span x-bind:class="{
                                            'bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-200': student.status === 'Active',
                                            'bg-gray-100 text-gray-800 dark:bg-gray-700 dark:text-gray-200': student.status === 'Inactive',
                                            'bg-blue-100 text-blue-800 dark:bg-blue-900 dark:text-blue-200': student.status === 'Graduated',
                                            'bg-yellow-100 text-yellow-800 dark:bg-yellow-900 dark:text-yellow-200': student.status === 'Transferred',
                                            'bg-red-100 text-red-800 dark:bg-red-900 dark:text-red-200': student.status === 'Dismissed'
                                        }" class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full" x-text="student.status"></span>
                                        <div class="text-xs text-gray-500 dark:text-gray-400 mt-1" x-text="'Since: ' + student.admissionDate"></div>
                                    </td>
                                    <td class="px-6 py-4 text-center whitespace-nowrap text-right text-sm font-medium">
                                        <div class="relative inline-block text-center" x-data="{ open: false }">
                                            <button @click="open = !open" 
                                                    class="flex items-center text-gray-400 hover:text-gray-600 dark:hover:text-gray-300 focus:outline-none">
                                                <span class="sr-only">Open options</span>
                                                <svg class="h-5 w-5" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor">
                                                    <path d="M6 10a2 2 0 11-4 0 2 2 0 014 0zM12 10a2 2 0 11-4 0 2 2 0 014 0zM16 12a2 2 0 100-4 2 2 0 000 4z" />
                                                </svg>
                                            </button>

                                            <div x-show="open" @click.away="open = false"
                                                class="origin-top-right absolute right-0 mt-2 w-32 rounded-md shadow-lg bg-white dark:bg-gray-800 ring-1 ring-black ring-opacity-5 z-10"
                                                x-cloak>
                                                <div class="py-1">
                                                    <button @click="selectedStudent = student; newStudent = {...student}; studentModalOpen = true; open = false"
                                                            class="block w-full text-left px-4 py-2 text-sm text-primary-600 hover:bg-gray-100 dark:text-primary-400 dark:hover:bg-gray-700">
                                                        Edit
                                                    </button>
                                                    <button @click="selectedStudent = student; deleteModalOpen = true; open = false"
                                                            class="block w-full text-left px-4 py-2 text-sm text-red-600 hover:bg-gray-100 dark:text-red-400 dark:hover:bg-gray-700">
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
                <div x-show="students.filter(s => 
                    (statusFilter === 'All' || s.status === statusFilter) &&
                    (collegeFilter === 'All' || s.college === collegeFilter) &&
                    (programFilter === 'All' || s.program === programFilter) &&
                    (searchTerm === '' || 
                     s.studentId.toLowerCase().includes(searchTerm.toLowerCase()) || 
                     s.firstName.toLowerCase().includes(searchTerm.toLowerCase()) ||
                     s.lastName.toLowerCase().includes(searchTerm.toLowerCase()) ||
                     s.email.toLowerCase().includes(searchTerm.toLowerCase()))
                ).length === 0" class="text-center py-12" x-cloak>
                    <i class="fas fa-user-graduate text-4xl text-gray-400 dark:text-gray-500 mb-4"></i>
                    <h3 class="text-lg font-medium text-gray-500 dark:text-gray-400">No students found</h3>
                    <p class="text-gray-400 dark:text-gray-500 mt-1">Add a new student record or adjust your filters</p>
                    <button @click="studentModalOpen = true; selectedStudent = null; newStudent = {
                        studentId: '',
                        firstName: '',
                        middleName: '',
                        lastName: '',
                        email: '',
                        phone: '',
                        birthDate: '',
                        gender: 'Male',
                        address: '',
                        college: '',
                        program: '',
                        yearLevel: '',
                        enrollmentStatus: 'Regular',
                        admissionDate: '',
                        status: 'Active'
                    }" 
                            class="mt-4 bg-primary-600 hover:bg-primary-700 text-white font-medium py-2 px-4 rounded inline-flex items-center">
                        <i class="fas fa-plus mr-2"></i> Add Student
                    </button>
                </div>
                
                <!-- Pagination -->
                <div class="flex items-center justify-between mt-6" x-show="students.filter(s => 
                    (statusFilter === 'All' || s.status === statusFilter) &&
                    (collegeFilter === 'All' || s.college === collegeFilter) &&
                    (programFilter === 'All' || s.program === programFilter) &&
                    (searchTerm === '' || 
                     s.studentId.toLowerCase().includes(searchTerm.toLowerCase()) || 
                     s.firstName.toLowerCase().includes(searchTerm.toLowerCase()) ||
                     s.lastName.toLowerCase().includes(searchTerm.toLowerCase()) ||
                     s.email.toLowerCase().includes(searchTerm.toLowerCase()))
                ).length > 0" x-cloak>
                    <div class="text-sm text-gray-500 dark:text-gray-400">
                        Showing <span class="font-medium">1</span> to <span class="font-medium" x-text="students.filter(s => 
                            (statusFilter === 'All' || s.status === statusFilter) &&
                            (collegeFilter === 'All' || s.college === collegeFilter) &&
                            (programFilter === 'All' || s.program === programFilter) &&
                            (searchTerm === '' || 
                             s.studentId.toLowerCase().includes(searchTerm.toLowerCase()) || 
                             s.firstName.toLowerCase().includes(searchTerm.toLowerCase()) ||
                             s.lastName.toLowerCase().includes(searchTerm.toLowerCase()) ||
                             s.email.toLowerCase().includes(searchTerm.toLowerCase()))
                        ).length"></span> of <span class="font-medium" x-text="students.filter(s => 
                            (statusFilter === 'All' || s.status === statusFilter) &&
                            (collegeFilter === 'All' || s.college === collegeFilter) &&
                            (programFilter === 'All' || s.program === programFilter) &&
                            (searchTerm === '' || 
                             s.studentId.toLowerCase().includes(searchTerm.toLowerCase()) || 
                             s.firstName.toLowerCase().includes(searchTerm.toLowerCase()) ||
                             s.lastName.toLowerCase().includes(searchTerm.toLowerCase()) ||
                             s.email.toLowerCase().includes(searchTerm.toLowerCase()))
                        ).length"></span> students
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

    <!-- Add/Edit Student Modal -->
    <div x-show="studentModalOpen" 
         class="fixed inset-0 z-50 overflow-y-auto" 
         x-cloak>
        <div class="flex items-center justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
            <!-- Background overlay -->
            <div class="fixed inset-0 transition-opacity" aria-hidden="true">
                <div class="absolute inset-0 bg-gray-500 dark:bg-gray-900 opacity-75" @click="studentModalOpen = false"></div>
            </div>
            
            <!-- Modal panel -->
            <div class="inline-block align-bottom bg-white dark:bg-dark-800 rounded-lg text-center overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-4xl sm:w-full" 
                 role="dialog" 
                 aria-modal="true" 
                 aria-labelledby="modal-headline">
                <div class="bg-white dark:bg-dark-800 px-4 pt-5 pb-4 sm:p-6 sm:pb-4">
                <div class="sm:flex sm:items-start">
                    <div class="mt-3 text-center sm:mt-0 sm:ml-4 sm:text-left w-full">
                        <h3 class="text-lg leading-6 font-medium text-gray-900 dark:text-white" id="modal-headline">
                            <span x-text="selectedStudent ? 'Edit Student' : 'Add New Student'"></span>
                        </h3>
                        <div class="mt-2">
                            <form @submit.prevent="selectedStudent ? updateStudent() : addStudent()">
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mt-4">
                                    <!-- Student ID -->
                                    <div>
                                        <label for="studentId" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Student ID*</label>
                                        <input type="text" id="studentId" x-model="newStudent.studentId" 
                                               class="mt-1 block w-full border border-gray-300 dark:border-gray-600 rounded-md shadow-sm py-2 px-3 focus:outline-none focus:ring-primary-500 focus:border-primary-500 dark:bg-gray-700 dark:text-white">
                                        <p x-show="formErrors.studentId" class="mt-1 text-sm text-red-600 dark:text-red-400" x-text="formErrors.studentId"></p>
                                    </div>
                                    
                                    <!-- First Name -->
                                    <div>
                                        <label for="firstName" class="block text-sm font-medium text-gray-700 dark:text-gray-300">First Name*</label>
                                        <input type="text" id="firstName" x-model="newStudent.firstName" 
                                               class="mt-1 block w-full border border-gray-300 dark:border-gray-600 rounded-md shadow-sm py-2 px-3 focus:outline-none focus:ring-primary-500 focus:border-primary-500 dark:bg-gray-700 dark:text-white">
                                        <p x-show="formErrors.firstName" class="mt-1 text-sm text-red-600 dark:text-red-400" x-text="formErrors.firstName"></p>
                                    </div>

                                    <div>
                                        <label for="middleName" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Middle Name</label>
                                        <input type="text" id="middleName" x-model="newStudent.middleName" 
                                               class="mt-1 block w-full border border-gray-300 dark:border-gray-600 rounded-md shadow-sm py-2 px-3 focus:outline-none focus:ring-primary-500 focus:border-primary-500 dark:bg-gray-700 dark:text-white">
                                    </div>
                                    
                                    <!-- Last Name -->
                                    <div>
                                        <label for="lastName" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Last Name*</label>
                                        <input type="text" id="lastName" x-model="newStudent.lastName" 
                                               class="mt-1 block w-full border border-gray-300 dark:border-gray-600 rounded-md shadow-sm py-2 px-3 focus:outline-none focus:ring-primary-500 focus:border-primary-500 dark:bg-gray-700 dark:text-white">
                                        <p x-show="formErrors.lastName" class="mt-1 text-sm text-red-600 dark:text-red-400" x-text="formErrors.lastName"></p>
                                    </div>
                                    
                                    <!-- Email -->
                                    <div>
                                        <label for="email" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Email*</label>
                                        <input type="email" id="email" x-model="newStudent.email" 
                                               class="mt-1 block w-full border border-gray-300 dark:border-gray-600 rounded-md shadow-sm py-2 px-3 focus:outline-none focus:ring-primary-500 focus:border-primary-500 dark:bg-gray-700 dark:text-white">
                                        <p x-show="formErrors.email" class="mt-1 text-sm text-red-600 dark:text-red-400" x-text="formErrors.email"></p>
                                    </div>
                                    
                                    <!-- Phone -->
                                    <div>
                                        <label for="phone" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Phone</label>
                                        <input type="tel" id="phone" x-model="newStudent.phone" 
                                               class="mt-1 block w-full border border-gray-300 dark:border-gray-600 rounded-md shadow-sm py-2 px-3 focus:outline-none focus:ring-primary-500 focus:border-primary-500 dark:bg-gray-700 dark:text-white">
                                    </div>
                                    
                                    <!-- Birth Date -->
                                    <div>
                                        <label for="birthDate" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Birth Date*</label>
                                        <input type="date" id="birthDate" x-model="newStudent.birthDate" 
                                               class="mt-1 block w-full border border-gray-300 dark:border-gray-600 rounded-md shadow-sm py-2 px-3 focus:outline-none focus:ring-primary-500 focus:border-primary-500 dark:bg-gray-700 dark:text-white">
                                        <p x-show="formErrors.birthDate" class="mt-1 text-sm text-red-600 dark:text-red-400" x-text="formErrors.birthDate"></p>
                                    </div>
                                    
                                    <!-- Gender -->
                                    <div>
                                        <label for="gender" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Gender</label>
                                        <select id="gender" x-model="newStudent.gender" 
                                                class="mt-1 block w-full border border-gray-300 dark:border-gray-600 rounded-md shadow-sm py-2 px-3 focus:outline-none focus:ring-primary-500 focus:border-primary-500 dark:bg-gray-700 dark:text-white">
                                            <option value="Male">Male</option>
                                            <option value="Female">Female</option>
                                            <option value="Other">Other</option>
                                        </select>
                                    </div>
                                    
                                    <!-- Address -->
                                    <div class="md:col-span-2">
                                        <label for="address" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Address</label>
                                        <textarea id="address" x-model="newStudent.address" rows="2" 
                                                  class="mt-1 block w-full border border-gray-300 dark:border-gray-600 rounded-md shadow-sm py-2 px-3 focus:outline-none focus:ring-primary-500 focus:border-primary-500 dark:bg-gray-700 dark:text-white"></textarea>
                                    </div>
                                    
                                    <!-- College -->
                                    <div>
                                        <label for="college" class="block text-sm font-medium text-gray-700 dark:text-gray-300">College*</label>
                                        <select id="college" x-model="newStudent.college" @change="newStudent.program = ''"
                                                class="mt-1 block w-full border border-gray-300 dark:border-gray-600 rounded-md shadow-sm py-2 px-3 focus:outline-none focus:ring-primary-500 focus:border-primary-500 dark:bg-gray-700 dark:text-white">
                                            <option value="">Select College</option>
                                            <template x-for="college in colleges" :key="college">
                                                <option x-text="college" :value="college"></option>
                                            </template>
                                        </select>
                                        <p x-show="formErrors.college" class="mt-1 text-sm text-red-600 dark:text-red-400" x-text="formErrors.college"></p>
                                    </div>
                                    
                                    <!-- Program -->
                                    <div>
                                        <label for="program" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Program*</label>
                                        <select id="program" x-model="newStudent.program" :disabled="!newStudent.college"
                                                class="mt-1 block w-full border border-gray-300 dark:border-gray-600 rounded-md shadow-sm py-2 px-3 focus:outline-none focus:ring-primary-500 focus:border-primary-500 dark:bg-gray-700 dark:text-white" :class="{ 'bg-gray-100 dark:bg-gray-800': !newStudent.college }">
                                            <option value="">Select Program</option>
                                            <template x-for="program in newStudent.college ? programs[newStudent.college] : []" :key="program">
                                                <option x-text="program" :value="program"></option>
                                            </template>
                                        </select>
                                        <p x-show="formErrors.program" class="mt-1 text-sm text-red-600 dark:text-red-400" x-text="formErrors.program"></p>
                                    </div>
                                    
                                    <!-- Year Level -->
                                    <div>
                                        <label for="yearLevel" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Year Level*</label>
                                        <select id="yearLevel" x-model="newStudent.yearLevel" 
                                                class="mt-1 block w-full border border-gray-300 dark:border-gray-600 rounded-md shadow-sm py-2 px-3 focus:outline-none focus:ring-primary-500 focus:border-primary-500 dark:bg-gray-700 dark:text-white">
                                            <option value="">Select Year Level</option>
                                            <template x-for="level in yearLevels" :key="level">
                                                <option x-text="level" :value="level"></option>
                                            </template>
                                        </select>
                                        <p x-show="formErrors.yearLevel" class="mt-1 text-sm text-red-600 dark:text-red-400" x-text="formErrors.yearLevel"></p>
                                    </div>
                                    
                                    <!-- Enrollment Status -->
                                    <div>
                                        <label for="enrollmentStatus" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Enrollment Status</label>
                                        <select id="enrollmentStatus" x-model="newStudent.enrollmentStatus" 
                                                class="mt-1 block w-full border border-gray-300 dark:border-gray-600 rounded-md shadow-sm py-2 px-3 focus:outline-none focus:ring-primary-500 focus:border-primary-500 dark:bg-gray-700 dark:text-white">
                                            <template x-for="status in enrollmentStatuses" :key="status">
                                                <option x-text="status" :value="status"></option>
                                            </template>
                                        </select>
                                    </div>
                                    
                                    <!-- Admission Date -->
                                    <div>
                                        <label for="admissionDate" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Admission Date*</label>
                                        <input type="date" id="admissionDate" x-model="newStudent.admissionDate" 
                                               class="mt-1 block w-full border border-gray-300 dark:border-gray-600 rounded-md shadow-sm py-2 px-3 focus:outline-none focus:ring-primary-500 focus:border-primary-500 dark:bg-gray-700 dark:text-white">
                                        <p x-show="formErrors.admissionDate" class="mt-1 text-sm text-red-600 dark:text-red-400" x-text="formErrors.admissionDate"></p>
                                    </div>
                                    
                                    <!-- Status -->
                                    <div>
                                        <label for="status" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Status</label>
                                        <select id="status" x-model="newStudent.status" 
                                                class="mt-1 block w-full border border-gray-300 dark:border-gray-600 rounded-md shadow-sm py-2 px-3 focus:outline-none focus:ring-primary-500 focus:border-primary-500 dark:bg-gray-700 dark:text-white">
                                            <template x-for="status in studentStatuses" :key="status">
                                                <option x-text="status" :value="status"></option>
                                            </template>
                                        </select>
                                    </div>
                                </div>
                                
                                <div class="mt-5 sm:mt-6 sm:grid sm:grid-cols-2 sm:gap-3 sm:grid-flow-row-dense">
                                    <button type="submit" 
                                            class="w-full inline-flex justify-center rounded-md border border-transparent shadow-sm px-4 py-2 bg-primary-600 text-base font-medium text-white hover:bg-primary-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-primary-500 sm:col-start-2 sm:text-sm">
                                        <span x-text="selectedStudent ? 'Update Student' : 'Add Student'"></span>
                                    </button>
                                    <button type="button" @click="studentModalOpen = false; formErrors = {}" 
                                            class="mt-3 w-full inline-flex justify-center rounded-md border border-gray-300 dark:border-gray-600 shadow-sm px-4 py-2 bg-white dark:bg-gray-700 text-base font-medium text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-600 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-primary-500 sm:mt-0 sm:col-start-1 sm:text-sm">
                                        Cancel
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
                    <div class="mt-3 text-left sm:mt-0 sm:ml-4 sm:text-left">
                        <h3 class="text-lg leading-6 font-medium text-gray-900 dark:text-white" id="modal-headline">
                            Delete Student
                        </h3>
                        <div class="mt-2">
                            <p class="text-sm text-gray-500 dark:text-gray-400">
                                Are you sure you want to delete <span class="font-medium" x-text="selectedStudent ? selectedStudent.firstName + ' ' + selectedStudent.lastName : ''"></span>? This action cannot be undone.
                            </p>
                        </div>
                    </div>
                </div>
            </div>
            <div class="bg-gray-50 dark:bg-gray-700 px-4 py-3 sm:px-6 sm:flex sm:flex-row-reverse">
                <button type="button" @click="deleteStudent" 
                        class="w-full inline-flex justify-center rounded-md border border-transparent shadow-sm px-4 py-2 bg-red-600 text-base font-medium text-white hover:bg-red-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-red-500 sm:ml-3 sm:w-auto sm:text-sm">
                    Delete
                </button>
                <button type="button" @click="deleteModalOpen = false" 
                        class="mt-3 w-full inline-flex justify-center rounded-md border border-gray-300 dark:border-gray-600 shadow-sm px-4 py-2 bg-white dark:bg-gray-600 text-base font-medium text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-500 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-primary-500 sm:mt-0 sm:w-auto sm:text-sm">
                    Cancel
                </button>
            </div>
        </div>
    </div>
</div>
</body>
</html>