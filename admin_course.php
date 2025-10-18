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
    courseModalOpen: false,
    deleteModalOpen: false,
    logoutModalOpen: false,
    selectedCourse: null,
    instructors: [],
    courses: [],
    newCourse: {
        code: '',
        name: '',
        units: 3,
        schedules: [{day: '', time: '', section: ''}],
        instructorId: '',
        status: 'Active',
        semester: 'Fall',
        year: new Date().getFullYear(),
        program: 'Computer Science',
        enrollmentStatus: 'Open'
    },
    notification: {
        show: false,
        message: '',
        type: 'success'
    },
    formErrors: {},
    studentsMenuOpen: false,
    searchTerm: '',
    statusFilter: 'All',
    semesterFilter: 'All',
    programFilter: 'All',
    yearFilter: 'All',
    programs: [
        'Bachelor of Science in Computer Science',
        'Bachelor of Science in Civil Engineering',
        'Bachelor of Science in Electrical Engineering',
        'Bachelor of Science in Mechanical Engineering',
        'Bachelor of Arts in Psychology',
        'Bachelor of Arts in Communication',
        'Bachelor of Science in Biology',
        'Bachelor of Science in Mathematics',
        'Bachelor of Science in Business Administration',
        'Bachelor of Science in Accountancy',
        'Bachelor of Science in Entrepreneurship',
        'Bachelor of Science in Economics',
        'Bachelor of Elementary Education',
        'Bachelor of Secondary Education',
        'Bachelor of Special Education',
        'Doctor of Medicine',
        'Bachelor of Science in Nursing',
        'Bachelor of Science in Pharmacy'
    ],
    semesters: ['1st Semester', '2nd Semester', 'Summer'],
    enrollmentStatuses: ['Open', 'Closed', 'Waitlist'],
    courseStatuses: ['Active', 'Archived', 'Draft'],
    
    async fetchInstructors() {
        try {
            const response = await fetch('functions/get_instructors.php');
            const contentType = response.headers.get('content-type');
            if (!contentType || !contentType.includes('application/json')) {
                const text = await response.text();
                throw new Error(`Invalid response from server: ${text}`);
            }
            const result = await response.json();
            if (!response.ok || !result.success) {
                throw new Error(result.message || 'Failed to fetch instructors');
            }
            this.instructors = result.data;
        } catch (error) {
            console.error('Error fetching instructors:', error);
            this.showNotification(
                error.message || 'An error occurred while fetching instructors', 
                'error'
            );
        }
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
    
    async fetchCourses() {
        try {
            const response = await fetch('functions/get_courses.php');
            const contentType = response.headers.get('content-type');
            if (!contentType || !contentType.includes('application/json')) {
                const text = await response.text();
                throw new Error(`Invalid response from server: ${text}`);
            }
            const result = await response.json();
            if (!response.ok || !result.success) {
                throw new Error(result.message || 'Failed to fetch courses');
            }
            this.courses = result.data;
        } catch (error) {
            console.error('Error fetching courses:', error);
            this.showNotification(
                error.message || 'An error occurred while fetching courses',
                'error'
            );
            this.courses = [];
        }
    },

    async addCourse() {
        try {
            this.formErrors = {};
            let hasErrors = false;
            const requiredFields = {
                code: 'Course code',
                name: 'Course name',
                units: 'Units',
                instructorId: 'Instructor',
                program: 'Program',
                semester: 'Semester',
                year: 'Year'
            };
            Object.entries(requiredFields).forEach(([field, name]) => {
                if (!this.newCourse[field]) {
                    this.formErrors[field] = `${name} is required`;
                    hasErrors = true;
                }
            });
            this.newCourse.schedules.forEach((schedule, index) => {
                if (!schedule.day || !schedule.time || !schedule.section) {
                    this.formErrors[`schedule_${index}`] = 'All schedule fields are required';
                    hasErrors = true;
                }
            });
            if (hasErrors) return;
            const response = await fetch('functions/add_course.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify(this.newCourse)
            });
            const result = await response.json();
            if (!response.ok || !result.success) {
                throw new Error(result.message || 'Failed to add course');
            }
            this.showNotification('Course added successfully', 'success');
            this.courseModalOpen = false;
            await this.fetchCourses();
        } catch (error) {
            console.error('Error adding course:', error);
            this.showNotification(
                error.message || 'An error occurred while adding course',
                'error'
            );
        }
    },

    async updateCourse() {
        try {
            this.formErrors = {};
            let hasErrors = false;
            const requiredFields = {
                code: 'Course code',
                name: 'Course name',
                units: 'Units',
                instructorId: 'Instructor',
                program: 'Program',
                semester: 'Semester',
                year: 'Year'
            };
            for (const [field, label] of Object.entries(requiredFields)) {
                if (!this.newCourse[field]) {
                    this.formErrors[field] = `${label} is required`;
                    hasErrors = true;
                }
            }
            if (!Array.isArray(this.newCourse.schedules) || this.newCourse.schedules.length === 0) {
                this.formErrors.schedules = 'At least one schedule is required';
                hasErrors = true;
            } else {
                this.newCourse.schedules.forEach((schedule, index) => {
                    if (!schedule.day || !schedule.time || !schedule.section) {
                        this.formErrors[`schedule_${index}`] = 'All schedule fields are required';
                        hasErrors = true;
                    }
                });
            }
            if (hasErrors) {
                return;
            }
            const response = await fetch('functions/update_course.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    id: this.selectedCourse.id,
                    ...this.newCourse
                })
            });
            const contentType = response.headers.get('content-type');
            if (!contentType || !contentType.includes('application/json')) {
                const text = await response.text();
                throw new Error(`Server returned non-JSON response: ${text}`);
            }
            const result = await response.json();
            if (result.success) {
                this.showNotification('Course updated successfully', 'success');
                this.courseModalOpen = false;
                await this.fetchCourses();
            } else {
                this.showNotification(result.message || 'Failed to update course', 'error');
            }
        } catch (error) {
            console.error('Error updating course:', error);
            this.showNotification('An error occurred while updating course', 'error');
        }
    },
    
    async deleteCourse() {
        try {
            const response = await fetch('functions/delete_course.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    id: this.selectedCourse.id
                })
            });

            // Log response for debugging
            console.log('Response status:', response.status);
            const text = await response.text();
            console.log('Raw response:', text);

            const result = JSON.parse(text);

            if (result.success) {
                this.showNotification('Course deleted successfully', 'success');
                this.deleteModalOpen = false;
                await this.fetchCourses();
            } else {
                this.showNotification(result.message || 'Failed to delete course', 'error');
            }
        } catch (error) {
            console.error('Error deleting course:', error);
            this.showNotification('An error occurred while deleting course', 'error');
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
    
    getInstructorName(id) {
        const instructor = this.instructors.find(i => i.id === id);
        return instructor ? `${instructor.firstName} ${instructor.lastName}` : 'Not assigned';
    },

    addSchedule() {
        if (!this.newCourse.schedules) {
            this.newCourse.schedules = [];
        }
        this.newCourse.schedules.push({day: '', time: '', section: ''});
    },
    
    removeSchedule(index) {
        this.newCourse.schedules.splice(index, 1);
    },
    
    formatSchedules(schedules) {
        return schedules.map(s => `${s.day} ${s.time} (${s.section})`).join(', ');
    },
    
    filteredCourses() {
        return this.courses.filter(course => {
            const matchesSearch = this.searchTerm === '' || 
                course.code.toLowerCase().includes(this.searchTerm.toLowerCase()) || 
                course.name.toLowerCase().includes(this.searchTerm.toLowerCase());
            const matchesStatus = this.statusFilter === 'All' || 
                course.status === this.statusFilter;
            const matchesSemester = this.semesterFilter === 'All' || 
                course.semester === this.semesterFilter;
            const matchesProgram = this.programFilter === 'All' || 
                course.program === this.programFilter;
            const matchesYear = this.yearFilter === 'All' || 
                course.year.toString() === this.yearFilter;
            return matchesSearch && matchesStatus && matchesSemester && matchesProgram && matchesYear;
        });
    },
    
    init() {
        this.fetchInstructors();
        this.fetchCourses();
    }
}" 
x-init="darkMode = JSON.parse(localStorage.getItem('darkMode')); $watch('darkMode', value => localStorage.setItem('darkMode', JSON.stringify(value))); fetchAdminData();" 
:class="{ 'dark': darkMode }">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Administrator Course Management</title>
    <link rel="icon" type="image/png" href="images/edureg_logo.png">
    <script src="https://cdn.tailwindcss.com"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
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
                <a href="admin_course.php" class="flex items-center px-3 py-2 text-sm font-medium rounded-lg bg-primary-50 text-primary-700 dark:bg-gray-700 dark:text-white">
                    <i class="fas fa-book mr-3 text-primary-600 dark:text-primary-400"></i>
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
                        <input type="text" placeholder="Search courses..." class="w-full pl-10 pr-4 py-2 rounded-lg border border-gray-300 dark:border-gray-600 bg-gray-50 dark:bg-gray-700 focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-transparent">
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
                        <h2 class="text-xl font-semibold dark:text-white">Course Management</h2>
                        <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">Manage all courses in the system</p>
                    </div>
                    
                    <div class="flex flex-col sm:flex-row gap-3 mt-4 md:mt-0">
                        <!-- Status Filter -->
                        <div class="relative">
                            <select 
                                x-model="statusFilter" 
                                class="block appearance-none w-full bg-gray-50 dark:bg-gray-700 border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-200 py-2 px-4 pr-8 rounded leading-tight focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                            >
                                <option value="All">All Status</option>
                                <option value="Active">Active</option>
                                <option value="Archived">Archived</option>
                                <option value="Draft">Draft</option>
                            </select>
                            <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center px-2 text-gray-700 dark:text-gray-300">
                                <i class="fas fa-chevron-down"></i>
                            </div>
                        </div>

                        <!-- Semester Filter -->
                        <div class="relative">
                            <select 
                                x-model="semesterFilter" 
                                class="block appearance-none w-full bg-gray-50 dark:bg-gray-700 border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-200 py-2 px-4 pr-8 rounded leading-tight focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                            >
                                <option value="All">All Semesters</option>
                                <option value="1st Semester">1st Semester</option>
                                <option value="2nd Semester">2nd Semester</option>
                                <option value="Summer">Summer</option>
                            </select>
                            <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center px-2 text-gray-700 dark:text-gray-300">
                                <i class="fas fa-chevron-down"></i>
                            </div>
                        </div>
                        <!-- Program Filter -->
                        <div class="relative">
                            <select 
                                x-model="programFilter" 
                                class="block appearance-none w-full bg-gray-50 dark:bg-gray-700 border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-200 py-2 px-4 pr-8 rounded leading-tight focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                            >
                                <option value="All">All Programs</option>
                                <template x-for="program in programs" :key="program">
                                    <option x-text="program" :value="program"></option>
                                </template>
                            </select>
                            <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center px-2 text-gray-700 dark:text-gray-300">
                                <i class="fas fa-chevron-down"></i>
                            </div>
                        </div>

                        <!-- Year Filter -->
                        <div class="relative">
                            <select 
                                x-model="yearFilter" 
                                class="block appearance-none w-full bg-gray-50 dark:bg-gray-700 border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-200 py-2 px-4 pr-8 rounded leading-tight focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                            >
                                <option value="All">All Years</option>
                                <option :value="new Date().getFullYear()" x-text="new Date().getFullYear()"></option>
                                <option :value="new Date().getFullYear() - 1" x-text="new Date().getFullYear() - 1"></option>
                                <option :value="new Date().getFullYear() + 1" x-text="new Date().getFullYear() + 1"></option>
                            </select>
                            <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center px-2 text-gray-700 dark:text-gray-300">
                                <i class="fas fa-chevron-down"></i>
                            </div>
                        </div>

                        <!-- Add Course Button -->
                        <button 
                            @click="courseModalOpen = true; selectedCourse = null; newCourse = { 
                                code: '', 
                                name: '', 
                                units: 3, 
                                schedules: [{day: '', time: '', section: ''}], 
                                instructorId: '', 
                                status: 'Active', 
                                semester: 'Fall', 
                                year: new Date().getFullYear(), 
                                program: 'Computer Science', 
                                enrollmentStatus: 'Open' 
                            }" 
                            class="bg-primary-600 hover:bg-primary-700 text-white font-medium py-2 px-4 rounded flex items-center justify-center"
                        >
                            <i class="fas fa-plus mr-2"></i> Add Course
                        </button>
                    </div>
                </div>
                
                <!-- Courses Table -->
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                        <thead class="bg-gray-50 dark:bg-gray-700">
                            <tr>
                                <th scope="col" class="px-6 py-3 text-center text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Course Code</th>
                                <th scope="col" class="px-6 py-3 text-center text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Course Title</th>
                                <th scope="col" class="px-6 py-3 text-center text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Units</th>
                                <th scope="col" class="px-6 py-3 text-center text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Schedule</th>
                                <th scope="col" class="px-6 py-3 text-center text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Instructor</th>
                                <th scope="col" class="px-6 py-3 text-center text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Program</th>
                                <th scope="col" class="px-6 py-3 text-center text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Semester/Year</th>
                                <th scope="col" class="px-6 py-3 text-center text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Enrollment</th>
                                <th scope="col" class="px-6 py-3 text-center text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Status</th>
                                <th scope="col" class="px-6 py-3 text-right text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white dark:bg-dark-800 divide-y divide-gray-200 dark:divide-gray-700">
                            <template x-for="course in filteredCourses()" :key="course.id">
                                <tr>
                                    <td class="px-6 py-4 whitespace-nowrap  text-center">
                                        <div class="font-medium dark:text-white" x-text="course.code"></div>
                                    </td>
                                    <td class="px-6 py-4 text-center">
                                        <div class="text-gray-900 dark:text-gray-200" x-text="course.name"></div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-center">
                                        <div class="text-gray-900 dark:text-gray-200" x-text="course.units"></div>
                                    </td>
                                    <td class="px-6 py-4  text-center">
                                        <div class="text-gray-900 dark:text-gray-200">
                                            <template x-for="(schedule, index) in course.schedules" :key="index">
                                                <div class="mb-1 last:mb-0">
                                                    <span class="font-medium" x-text="schedule.day"></span>
                                                    <span x-text="' | ' + schedule.time"></span>
                                                    <span class="text-xs text-gray-500 dark:text-gray-400" 
                                                        x-text="' (Section: ' + schedule.section + ')'"></span>
                                                </div>
                                            </template>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-center">
                                        <div class="text-gray-900 dark:text-gray-200" x-text="getInstructorName(course.instructorId)"></div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-center">
                                        <div class="text-gray-900 dark:text-gray-200" x-text="course.program"></div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-center">
                                        <div class="text-gray-900 dark:text-gray-200" x-text="`${course.semester} ${course.year}`"></div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-center">
                                        <span x-bind:class="{
                                            'bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-200': course.enrollmentStatus === 'Open',
                                            'bg-red-100 text-red-800 dark:bg-red-900 dark:text-red-200': course.enrollmentStatus === 'Closed',
                                            'bg-yellow-100 text-yellow-800 dark:bg-yellow-900 dark:text-yellow-200': course.enrollmentStatus === 'Waitlist'
                                        }" class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full" x-text="course.enrollmentStatus"></span>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-center">
                                        <span x-bind:class="{
                                            'bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-200': course.status === 'Active',
                                            'bg-gray-100 text-gray-800 dark:bg-gray-700 dark:text-gray-200': course.status === 'Archived',
                                            'bg-blue-100 text-blue-800 dark:bg-blue-900 dark:text-blue-200': course.status === 'Draft'
                                        }" class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full" x-text="course.status"></span>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium text-center">
                                        <div class="relative inline-block text-left" x-data="{ open: false }">
                                            <button @click="open = !open" 
                                                    class="flex items-center text-gray-400 hover:text-gray-600 dark:hover:text-gray-300 focus:outline-none">
                                                <i class="fas fa-ellipsis-h"></i>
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
                                                class="origin-top-right absolute right-0 mt-2 w-48 rounded-md shadow-lg bg-white dark:bg-gray-700 ring-1 ring-black ring-opacity-5 z-10 text-left"
                                                x-cloak>
                                                <div class="py-1" role="menu" aria-orientation="vertical">
                                                    <button @click="selectedCourse = course; newCourse = {...course, schedules: course.schedules || [{day: '', time: '', section: ''}]}; courseModalOpen = true; open = false"
                                                            class="block px-4 py-2 text-sm text-gray-700 dark:text-gray-200 hover:bg-gray-100 dark:hover:bg-gray-600 w-full text-center"
                                                            role="menuitem">
                                                        Edit
                                                    </button>
                                                    <button @click="selectedCourse = course; deleteModalOpen = true; open = false"
                                                            class="block px-4 py-2 text-sm text-gray-700 dark:text-gray-200 hover:bg-gray-100 dark:hover:bg-gray-600 w-full text-center"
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
                <div x-show="filteredCourses().length === 0" 
                    class="flex flex-col items-center text-center py-12" 
                    x-cloak>
                    
                    <i class="fas fa-book-open text-4xl text-gray-400 dark:text-gray-500 mb-4"></i>
                    <h3 class="text-lg font-medium text-gray-500 dark:text-gray-400">No courses found</h3>
                    <p class="text-gray-400 dark:text-gray-500 mt-1 mb-4">Add a new course to get started</p>
                    
                    <button 
                        @click="courseModalOpen = true; selectedCourse = null; newCourse = { 
                            code: '', 
                            name: '', 
                            units: 3, 
                            schedules: [{day: '', time: '', section: ''}], 
                            instructorId: '', 
                            status: 'Active', 
                            semester: 'Fall', 
                            year: new Date().getFullYear(), 
                            program: 'Computer Science', 
                            enrollmentStatus: 'Open' 
                        }" 
                        class="bg-primary-600 hover:bg-primary-700 text-white font-medium py-2 px-4 rounded flex items-center justify-center">
                        <i class="fas fa-plus mr-2"></i> Add Course
                    </button>
                </div>

                <!-- Pagination -->
                <div class="flex items-center justify-between mt-6" x-show="filteredCourses().length > 0" x-cloak>
                    <div class="text-sm text-gray-500 dark:text-gray-400">
                        Showing <span class="font-medium">1</span> to <span class="font-medium" x-text="filteredCourses().length"></span> of <span class="font-medium" x-text="filteredCourses().length"></span> courses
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

    <!-- Add/Edit Course Modal -->
    <div x-show="courseModalOpen" 
         class="fixed inset-0 z-50 overflow-y-auto" 
         x-cloak>
        <div class="flex items-center justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
            <!-- Background overlay -->
            <div class="fixed inset-0 transition-opacity" aria-hidden="true">
                <div class="absolute inset-0 bg-gray-500 dark:bg-gray-900 opacity-75" @click="courseModalOpen = false"></div>
            </div>
            
            <!-- Modal panel -->
            <div class="inline-block align-bottom bg-white dark:bg-dark-800 rounded-lg text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full" 
                 role="dialog" 
                 aria-modal="true" 
                 aria-labelledby="modal-headline">
                <div class="bg-white dark:bg-dark-800 px-4 pt-5 pb-4 sm:p-6 sm:pb-4">
                    <div class="sm:flex sm:items-start">
                        <div class="mt-3 text-left sm:mt-0 sm:ml-4 sm:text-left w-full">
                            <h3 class="text-lg leading-6 font-medium text-gray-900 dark:text-white" id="modal-headline">
                                <span x-text="selectedCourse ? 'Edit Course' : 'Add New Course'"></span>
                            </h3>
                            <div class="mt-4">
                            <form @submit.prevent="selectedCourse ? updateCourse() : addCourse()">
                                <!-- Course Information Section -->
                                <div class="sm:col-span-6 border-b border-gray-200 dark:border-gray-700 pb-4 mb-4">
                                    <h4 class="text-md font-medium text-gray-900 dark:text-white">Course Information</h4>
                                </div>
                                
                                <div class="grid grid-cols-1 gap-y-4 gap-x-6 sm:grid-cols-6">
                                    <div class="sm:col-span-3">
                                        <label for="course-code" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Course Code *</label>
                                        <input type="text" x-model="newCourse.code" id="course-code" 
                                            class="mt-1 block w-full border border-gray-300 dark:border-gray-600 rounded-md shadow-sm py-2 px-3 focus:outline-none focus:ring-primary-500 focus:border-primary-500 dark:bg-gray-700 dark:text-white">
                                        <p x-show="formErrors.code" x-text="formErrors.code" class="mt-1 text-sm text-red-600 dark:text-red-400"></p>
                                    </div>
                                    
                                    <div class="sm:col-span-3">
                                        <label for="course-units" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Units *</label>
                                        <input type="number" x-model="newCourse.units" id="course-units" min="1" max="6"
                                            class="mt-1 block w-full border border-gray-300 dark:border-gray-600 rounded-md shadow-sm py-2 px-3 focus:outline-none focus:ring-primary-500 focus:border-primary-500 dark:bg-gray-700 dark:text-white">
                                        <p x-show="formErrors.units" x-text="formErrors.units" class="mt-1 text-sm text-red-600 dark:text-red-400"></p>
                                    </div>
                                    
                                    <div class="sm:col-span-6">
                                        <label for="course-name" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Course Title *</label>
                                        <input type="text" x-model="newCourse.name" id="course-name" 
                                            class="mt-1 block w-full border border-gray-300 dark:border-gray-600 rounded-md shadow-sm py-2 px-3 focus:outline-none focus:ring-primary-500 focus:border-primary-500 dark:bg-gray-700 dark:text-white">
                                        <p x-show="formErrors.name" x-text="formErrors.name" class="mt-1 text-sm text-red-600 dark:text-red-400"></p>
                                    </div>
                                </div>

                                <!-- Scheduling Section -->
                                <div class="sm:col-span-6 border-b border-gray-200 dark:border-gray-700 pb-4 mb-4 mt-4">
                                    <h4 class="text-md font-medium text-gray-900 dark:text-white">Scheduling</h4>
                                </div>
                                
                                <div class="grid grid-cols-1 gap-y-4 gap-x-6 sm:grid-cols-6">
    <div class="sm:col-span-6">
        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Schedules *</label>
        <div class="mt-2 space-y-4">
            <template x-for="(schedule, index) in newCourse.schedules" :key="index">
                <div class="grid grid-cols-1 sm:grid-cols-4 gap-4">
                    <div>
                        <label :for="'schedule-day-' + index" class="block text-xs font-medium text-gray-500 dark:text-gray-400">Day</label>
                        <select x-model="schedule.day" :id="'schedule-day-' + index" 
                                class="mt-1 block w-full border border-gray-300 dark:border-gray-600 rounded-md shadow-sm py-2 px-3 focus:outline-none focus:ring-primary-500 focus:border-primary-500 dark:bg-gray-700 dark:text-white">
                            <option value="">Select Day</option>
                            <option value="Mon">Monday</option>
                            <option value="Tue">Tuesday</option>
                            <option value="Wed">Wednesday</option>
                            <option value="Thu">Thursday</option>
                            <option value="Fri">Friday</option>
                            <option value="Sat">Saturday</option>
                            <option value="Sun">Sunday</option>
                            <option value="Mon/Wed">Monday/Wednesday</option>
                            <option value="Tue/Thu">Tuesday/Thursday</option>
                        </select>
                    </div>
                    <div>
                        <label :for="'schedule-time-' + index" class="block text-xs font-medium text-gray-500 dark:text-gray-400">Time</label>
                        <select x-model="schedule.time" :id="'schedule-time-' + index" 
                                class="mt-1 block w-full border border-gray-300 dark:border-gray-600 rounded-md shadow-sm py-2 px-3 focus:outline-none focus:ring-primary-500 focus:border-primary-500 dark:bg-gray-700 dark:text-white">
                            <option value="">Select Time</option>
                            <option value="8:00-9:30">8:00-9:30 AM</option>
                            <option value="9:30-11:00">9:30-11:00 AM</option>
                            <option value="11:00-12:30">11:00-12:30 PM</option>
                            <option value="1:00-2:30">1:00-2:30 PM</option>
                            <option value="2:30-4:00">2:30-4:00 PM</option>
                            <option value="4:00-5:30">4:00-5:30 PM</option>
                            <option value="6:00-7:30">6:00-7:30 PM</option>
                            <option value="7:30-9:00">7:30-9:00 PM</option>
                        </select>
                    </div>
                    <div>
                        <label :for="'schedule-section-' + index" class="block text-xs font-medium text-gray-500 dark:text-gray-400">Section</label>
                        <input type="text" x-model="schedule.section" :id="'schedule-section-' + index" placeholder="e.g. A"
                            class="mt-1 block w-full border border-gray-300 dark:border-gray-600 rounded-md shadow-sm py-2 px-3 focus:outline-none focus:ring-primary-500 focus:border-primary-500 dark:bg-gray-700 dark:text-white">
                    </div>
                    <div class="flex items-end">
                        <button type="button" @click="removeSchedule(index)" 
                                class="w-full px-3 py-2 bg-red-100 dark:bg-red-900 text-red-600 dark:text-red-300 rounded-md hover:bg-red-200 dark:hover:bg-red-800 flex items-center justify-center">
                            <i class="fas fa-trash text-sm mr-2"></i> Remove
                        </button>
                    </div>
                </div>
            </template>
            <button type="button" @click="addSchedule()" 
                    class="w-full inline-flex items-center justify-center px-4 py-2 border border-gray-300 dark:border-gray-600 shadow-sm text-sm font-medium rounded-md text-gray-700 dark:text-gray-200 bg-white dark:bg-gray-700 hover:bg-gray-50 dark:hover:bg-gray-600 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-primary-500">
                <i class="fas fa-plus text-sm mr-2"></i> Add Another Schedule
            </button>
        </div>
    </div>
</div>

                                <!-- Academic Information Section -->
                                <div class="sm:col-span-6 border-b border-gray-200 dark:border-gray-700 pb-4 mb-4 mt-4">
                                    <h4 class="text-md font-medium text-gray-900 dark:text-white">Academic Information</h4>
                                </div>
                                
                                <div class="grid grid-cols-1 gap-y-4 gap-x-6 sm:grid-cols-6">
                                    <div class="sm:col-span-6">
                                        <label for="course-instructor" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Instructor *</label>
                                        <select x-model="newCourse.instructorId" id="course-instructor" 
                                                class="mt-1 block w-full border border-gray-300 dark:border-gray-600 rounded-md shadow-sm py-2 px-3 focus:outline-none focus:ring-primary-500 focus:border-primary-500 dark:bg-gray-700 dark:text-white">
                                            <option value="">Select Instructor</option>
                                            <template x-for="instructor in instructors" :key="instructor.id">
                                                <option :value="instructor.id" x-text="`${instructor.firstName} ${instructor.lastName}`"></option>
                                            </template>
                                        </select>
                                        <p x-show="formErrors.instructorId" x-text="formErrors.instructorId" class="mt-1 text-sm text-red-600 dark:text-red-400"></p>
                                    </div>
                                    
                                    <div class="sm:col-span-3">
                                        <label for="course-program" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Program *</label>
                                        <select x-model="newCourse.program" id="course-program" 
                                                class="mt-1 block w-full border border-gray-300 dark:border-gray-600 rounded-md shadow-sm py-2 px-3 focus:outline-none focus:ring-primary-500 focus:border-primary-500 dark:bg-gray-700 dark:text-white">
                                            <option value="">Select Program</option>
                                            <template x-for="program in programs" :key="program">
                                                <option :value="program" x-text="program"></option>
                                            </template>
                                        </select>
                                        <p x-show="formErrors.program" x-text="formErrors.program" class="mt-1 text-sm text-red-600 dark:text-red-400"></p>
                                    </div>
                                    
                                    <div class="sm:col-span-3">
                                        <label for="course-semester" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Semester *</label>
                                        <select x-model="newCourse.semester" id="course-semester" 
                                                class="mt-1 block w-full border border-gray-300 dark:border-gray-600 rounded-md shadow-sm py-2 px-3 focus:outline-none focus:ring-primary-500 focus:border-primary-500 dark:bg-gray-700 dark:text-white">
                                            <template x-for="semester in semesters" :key="semester">
                                                <option :value="semester" x-text="semester"></option>
                                            </template>
                                        </select>
                                        <p x-show="formErrors.semester" x-text="formErrors.semester" class="mt-1 text-sm text-red-600 dark:text-red-400"></p>
                                    </div>
                                    
                                    <div class="sm:col-span-3">
                                        <label for="course-year" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Year *</label>
                                        <input type="number" x-model="newCourse.year" id="course-year" min="2000" max="2100"
                                            class="mt-1 block w-full border border-gray-300 dark:border-gray-600 rounded-md shadow-sm py-2 px-3 focus:outline-none focus:ring-primary-500 focus:border-primary-500 dark:bg-gray-700 dark:text-white">
                                        <p x-show="formErrors.year" x-text="formErrors.year" class="mt-1 text-sm text-red-600 dark:text-red-400"></p>
                                    </div>
                                </div>

                                <!-- Status Section -->
                                <div class="sm:col-span-6 border-b border-gray-200 dark:border-gray-700 pb-4 mb-4 mt-4">
                                    <h4 class="text-md font-medium text-gray-900 dark:text-white">Status</h4>
                                </div>
                                
                                <div class="grid grid-cols-1 gap-y-4 gap-x-6 sm:grid-cols-6">
                                    <div class="sm:col-span-3">
                                        <label for="course-status" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Course Status</label>
                                        <select x-model="newCourse.status" id="course-status" 
                                                class="mt-1 block w-full border border-gray-300 dark:border-gray-600 rounded-md shadow-sm py-2 px-3 focus:outline-none focus:ring-primary-500 focus:border-primary-500 dark:bg-gray-700 dark:text-white">
                                            <template x-for="status in courseStatuses" :key="status">
                                                <option :value="status" x-text="status"></option>
                                            </template>
                                        </select>
                                    </div>
                                    
                                    <div class="sm:col-span-3">
                                        <label for="enrollment-status" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Enrollment Status</label>
                                        <select x-model="newCourse.enrollmentStatus" id="enrollment-status" 
                                                class="mt-1 block w-full border border-gray-300 dark:border-gray-600 rounded-md shadow-sm py-2 px-3 focus:outline-none focus:ring-primary-500 focus:border-primary-500 dark:bg-gray-700 dark:text-white">
                                            <template x-for="status in enrollmentStatuses" :key="status">
                                                <option :value="status" x-text="status"></option>
                                            </template>
                                        </select>
                                    </div>
                                </div>
                                
                                <div class="mt-6 flex justify-end space-x-3">
                                    <button type="button" @click="courseModalOpen = false" 
                                            class="px-4 py-2 border border-gray-300 dark:border-gray-600 rounded-md shadow-sm text-sm font-medium text-gray-700 dark:text-gray-200 bg-white dark:bg-gray-700 hover:bg-gray-50 dark:hover:bg-gray-600 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-primary-500">
                                        Cancel
                                    </button>
                                    <button type="submit" 
                                            class="px-4 py-2 border border-transparent rounded-md shadow-sm text-sm font-medium text-white bg-primary-600 hover:bg-primary-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-primary-500">
                                        <span x-text="selectedCourse ? 'Update Course' : 'Add Course'"></span>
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
            <div class="inline-block align-bottom bg-white dark:bg-dark-800 rounded-lg text-center overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full" 
                 role="dialog" 
                 aria-modal="true" 
                 aria-labelledby="modal-headline">
                <div class="bg-white dark:bg-dark-800 px-4 pt-5 pb-4 sm:p-6 sm:pb-4">
                    <div class="sm:flex sm:items-start">
                        <div class="mx-auto flex-shrink-0 flex items-center justify-center h-12 w-12 rounded-full bg-red-100 sm:mx-0 sm:h-10 sm:w-10">
                            <i class="fas fa-exclamation-triangle text-red-600"></i>
                        </div>
                        <div class="mt-3 text-left sm:mt-0 sm:ml-4 sm:text-left">
                            <h3 class="text-lg leading-6 font-medium text-gray-900 dark:text-white" id="modal-headline">
                                Delete Course
                            </h3>
                            <div class="mt-2">
                                <p class="text-sm text-gray-500 dark:text-gray-400">
                                    Are you sure you want to delete <span class="font-medium" x-text="selectedCourse ? selectedCourse.code + ' - ' + selectedCourse.name : ''"></span>? This action cannot be undone.
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="bg-gray-50 dark:bg-gray-700 px-4 py-3 sm:px-6 sm:flex sm:flex-row-reverse">
                    <button type="button" @click="deleteCourse()" class="w-full inline-flex justify-center rounded-md border border-transparent shadow-sm px-4 py-2 bg-red-600 text-base font-medium text-white hover:bg-red-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-red-500 sm:ml-3 sm:w-auto sm:text-sm">
                        Delete
                    </button>
                    <button type="button" @click="deleteModalOpen = false" class="mt-3 w-full inline-flex justify-center rounded-md border border-gray-300 dark:border-gray-600 shadow-sm px-4 py-2 bg-white dark:bg-gray-600 text-base font-medium text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-500 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-primary-500 sm:mt-0 sm:ml-3 sm:w-auto sm:text-sm">
                        Cancel
                    </button>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Auto-hide notification after 5 seconds
        document.addEventListener('alpine:init', () => {
            Alpine.data('notification', () => ({
                show: false,
                message: '',
                type: 'success',
                
                init() {
                    this.$watch('show', value => {
                        if (value) {
                            setTimeout(() => {
                                this.show = false;
                            }, 5000);
                        }
                    });
                }
            }));
        });
    </script>
</body>
</html>