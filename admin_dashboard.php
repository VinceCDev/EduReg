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
    studentsMenuOpen: false, 
    notificationsOpen: false, 
    ...calendarApp(),
    logoutModalOpen: false,
    chartsInitialized: false,
    semesterChart: null,
    trendChart: null,
    dashboardCounts: {
        totalStudents: 0,
        newStudentsToday: 0,
        totalFaculty: 0,
        pendingApprovals: 0,
        semesterCounts: {
            '1st Semester': 0,
            '2nd Semester': 0,
            'Summer': 0
        },
        monthlyRegistrations: [0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0]
    },
    admin: {
        gender: '',
        fullName: 'Administrator',
        firstName: 'Admin',
        systemAccess: []
    },

    async initializeCharts() {
        try {
            // Wait for DOM to be ready
            await this.$nextTick();
            
            // Check if Chart.js is loaded
            if (typeof Chart === 'undefined') {
                throw new Error('Chart.js not loaded');
            }
            
            // Initialize Semester Chart
            const semesterCanvas = document.getElementById('semesterChart');
            if (semesterCanvas) {
                // Destroy existing chart if it exists
                if (this.semesterChart instanceof Chart) {
                    this.semesterChart.destroy();
                }
                
                const semesterCtx = semesterCanvas.getContext('2d');
                this.semesterChart = new Chart(semesterCtx, {
                    type: 'bar',
                    data: {
                        labels: ['1st Semester', '2nd Semester', 'Summer'],
                        datasets: [{
                            label: 'Courses by Semester',
                            data: [
                                this.dashboardCounts.semesterCounts['1st Semester'] || 0,
                                this.dashboardCounts.semesterCounts['2nd Semester'] || 0,
                                this.dashboardCounts.semesterCounts['Summer'] || 0
                            ],
                            backgroundColor: [
                                'rgba(54, 162, 235, 0.7)',
                                'rgba(255, 99, 132, 0.7)',
                                'rgba(75, 192, 192, 0.7)'
                            ],
                            borderColor: [
                                'rgba(54, 162, 235, 1)',
                                'rgba(255, 99, 132, 1)',
                                'rgba(75, 192, 192, 1)'
                            ],
                            borderWidth: 1
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: { display: false }
                        },
                        scales: {
                            y: { 
                                beginAtZero: true,
                                ticks: {
                                    precision: 0
                                }
                            }
                        }
                    }
                });
            }
            
            // Initialize Trend Chart
            const trendCanvas = document.getElementById('trendChart');
            if (trendCanvas) {
                // Destroy existing chart if it exists
                if (this.trendChart instanceof Chart) {
                    this.trendChart.destroy();
                }
                
                const trendCtx = trendCanvas.getContext('2d');
                this.trendChart = new Chart(trendCtx, {
                    type: 'line',
                    data: {
                        labels: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'],
                        datasets: [{
                            label: 'New Registrations',
                            data: this.dashboardCounts.monthlyRegistrations,
                            fill: false,
                            backgroundColor: 'rgba(75, 192, 192, 0.2)',
                            borderColor: 'rgb(75, 192, 192)',
                            borderWidth: 2,
                            tension: 0.1,
                            pointBackgroundColor: 'rgb(75, 192, 192)',
                            pointRadius: 4,
                            pointHoverRadius: 6
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            tooltip: {
                                callbacks: {
                                    label: function(context) {
                                        return context.parsed.y + ' registrations';
                                    }
                                }
                            }
                        },
                        scales: {
                            y: {
                                beginAtZero: true,
                                ticks: {
                                    precision: 0
                                }
                            }
                        }
                    }
                });
            }
            
            this.chartsInitialized = true;
            return true;
        } catch (error) {
            console.error('Chart initialization error:', error);
            this.chartsInitialized = false;
            return false;
        }
    },

    // In your Alpine.js component
    async fetchDashboardCounts() {
        try {
            const response = await fetch('functions/get_dashboard_counts.php', {
                credentials: 'same-origin'
            });
            
            if (!response.ok) {
                throw new Error('Network response was not ok');
            }
            
            const data = await response.json();
            
            if (data.success) {
                // Ensure monthlyRegistrations is always an array of 12 numbers
                const monthlyData = Array.isArray(data.data.monthlyRegistrations) 
                    ? data.data.monthlyRegistrations 
                    : Array(12).fill(0);
                
                this.dashboardCounts = {
                    ...this.dashboardCounts,
                    totalStudents: data.data.totalStudents || 0,
                    newStudentsToday: data.data.newStudentsToday || 0,
                    totalFaculty: data.data.totalFaculty || 0,
                    pendingApprovals: data.data.pendingApprovals || 0,
                    semesterCounts: {
                        '1st Semester': data.data.semesterCounts?.['1st Semester'] || 0,
                        '2nd Semester': data.data.semesterCounts?.['2nd Semester'] || 0,
                        'Summer': data.data.semesterCounts?.['Summer'] || 0
                    },
                    monthlyRegistrations: monthlyData
                };
                
                await this.updateChartsData();
            } else {
                throw new Error(data.message || 'Failed to fetch dashboard data');
            }
        } catch (error) {
            console.error('Error fetching dashboard counts:', error);
            this.showNotification('Failed to load dashboard data', 'error');
        }
    },

    async updateChartsData() {
        try {
            if (!this.chartsInitialized) {
                await this.initializeCharts();
            }
            
            // Update Semester Chart
            if (this.semesterChart instanceof Chart) {
                this.semesterChart.data.datasets[0].data = [
                    this.dashboardCounts.semesterCounts['1st Semester'],
                    this.dashboardCounts.semesterCounts['2nd Semester'],
                    this.dashboardCounts.semesterCounts['Summer']
                ];
                this.semesterChart.update();
            }
            
            // Update Trend Chart
            if (this.trendChart instanceof Chart) {
                // Ensure we have exactly 12 months of data
                const trendData = Array.isArray(this.dashboardCounts.monthlyRegistrations)
                    ? [...this.dashboardCounts.monthlyRegistrations].slice(0, 12)
                    : Array(12).fill(0);
                
                // Pad with zeros if needed
                while (trendData.length < 12) {
                    trendData.push(0);
                }
                
                this.trendChart.data.datasets[0].data = trendData;
                this.trendChart.update();
            }
        } catch (error) {
            console.error('Chart update error:', error);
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
    }
}" 
x-init="
    darkMode = JSON.parse(localStorage.getItem('darkMode')) || false; 
    $watch('darkMode', value => localStorage.setItem('darkMode', JSON.stringify(value)));
    
    // Initialize in proper sequence
    (async () => {
        try {
            await fetchAdminData();
            await $nextTick(); // Ensure DOM is ready
            await fetchDashboardCounts();
        } catch (error) {
            console.error('Initialization error:', error);
        }
    })();
"
:class="{ 'dark': darkMode }">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard</title>
    <link rel="icon" type="image/png" href="images/edureg_logo.png">
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js" defer></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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
                    }
                }
            }
        }

        function calendarApp() {
            return {
                currentYear: new Date().getFullYear(),
                currentMonth: new Date().getMonth(),
                calendarDays: [],
                weekDays: ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'],
                monthNames: [
                    'January', 'February', 'March', 'April', 'May', 'June',
                    'July', 'August', 'September', 'October', 'November', 'December'
                ],
                events: {
                    '2023-5-15': 'Registration Deadline',
                    '2023-5-20': 'Faculty Meeting',
                    '2023-5-10': 'Grades Due'
                },
                init() {
                    this.generateCalendar();
                },
                generateCalendar() {
                    const firstDayOfMonth = new Date(this.currentYear, this.currentMonth, 1);
                    const lastDayOfMonth = new Date(this.currentYear, this.currentMonth + 1, 0);
                    const firstDayIndex = firstDayOfMonth.getDay();
                    const lastDate = lastDayOfMonth.getDate();

                    const prevLastDay = new Date(this.currentYear, this.currentMonth, 0);
                    const prevLastDate = prevLastDay.getDate();

                    this.calendarDays = [];

                    // Previous month's dates
                    for (let i = firstDayIndex; i > 0; i--) {
                        this.calendarDays.push(new Date(this.currentYear, this.currentMonth - 1, prevLastDate - i + 1));
                    }

                    // Current month's dates
                    for (let i = 1; i <= lastDate; i++) {
                        this.calendarDays.push(new Date(this.currentYear, this.currentMonth, i));
                    }

                    // Next month's dates
                    const nextDays = 42 - this.calendarDays.length;
                    for (let i = 1; i <= nextDays; i++) {
                        this.calendarDays.push(new Date(this.currentYear, this.currentMonth + 1, i));
                    }
                },
                isToday(date) {
                    const today = new Date();
                    return date.getDate() === today.getDate() &&
                           date.getMonth() === today.getMonth() &&
                           date.getFullYear() === today.getFullYear();
                },
                hasEvent(date) {
                    const dateStr = `${date.getFullYear()}-${date.getMonth()+1}-${date.getDate()}`;
                    return this.events[dateStr];
                },
                prevMonth() {
                    if (this.currentMonth === 0) {
                        this.currentMonth = 11;
                        this.currentYear--;
                    } else {
                        this.currentMonth--;
                    }
                    this.generateCalendar();
                },
                nextMonth() {
                    if (this.currentMonth === 11) {
                        this.currentMonth = 0;
                        this.currentYear++;
                    } else {
                        this.currentMonth++;
                    }
                    this.generateCalendar();
                },
                goToday() {
                    const today = new Date();
                    this.currentYear = today.getFullYear();
                    this.currentMonth = today.getMonth();
                    this.generateCalendar();
                }
            };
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
        .event-dot {
            width: 6px;
            height: 6px;
            border-radius: 50%;
            display: inline-block;
            margin-right: 2px;
        }
        .chart-container {
            position: relative;
            height: 300px;
        }
    </style>
</head>
<body class="bg-gray-100 dark:bg-dark-900 text-gray-800 dark:text-gray-200 min-h-screen">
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
                <a href="admin_dashboard.php" class="flex items-center px-3 py-2 text-sm font-medium rounded-lg bg-primary-50 text-primary-700 dark:bg-gray-700 dark:text-white">
                    <i class="fas fa-tachometer-alt mr-3 text-primary-600 dark:text-primary-400"></i>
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
            <!-- Dashboard Cards -->
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-6">
                <!-- Students Card -->
                <div class="bg-white dark:bg-dark-800 rounded-lg shadow-sm p-6">
                    <div class="flex items-center">
                        <div class="p-3 rounded-full bg-blue-100 dark:bg-blue-900/30 text-blue-600 dark:text-blue-400 mr-4">
                            <i class="fas fa-users text-xl"></i>
                        </div>
                        <div>
                            <p class="text-sm text-gray-500 dark:text-gray-400">Total Students</p>
                            <p class="text-2xl font-semibold dark:text-white" x-text="dashboardCounts.totalStudents"></p>
                        </div>
                    </div>
                    <div class="mt-4 pt-4 border-t border-gray-200 dark:border-gray-700">
                        <p class="text-xs text-gray-500 dark:text-gray-400" x-text="`+${dashboardCounts.newStudentsToday} today`"></p>
                    </div>
                </div>

                <!-- Courses Card -->
                <div class="bg-white dark:bg-dark-800 rounded-lg shadow-sm p-6">
                    <div class="flex items-center">
                        <div class="p-3 rounded-full bg-green-100 dark:bg-green-900/30 text-green-600 dark:text-green-400 mr-4">
                            <i class="fas fa-book text-xl"></i>
                        </div>
                        <div>
                            <p class="text-sm text-gray-500 dark:text-gray-400">Active Courses</p>
                            <p class="text-2xl font-semibold dark:text-white" 
                            x-text="dashboardCounts.semesterCounts['1st Semester'] + 
                                    dashboardCounts.semesterCounts['2nd Semester'] + 
                                    dashboardCounts.semesterCounts['Summer']"></p>
                        </div>
                    </div>
                    <div class="mt-4 pt-4 border-t border-gray-200 dark:border-gray-700">
                        <p class="text-xs text-gray-500 dark:text-gray-400" x-text="`${dashboardCounts.semesterCounts['Summer']} summer courses`"></p>
                    </div>
                </div>

                <!-- Instructors Card -->
                <div class="bg-white dark:bg-dark-800 rounded-lg shadow-sm p-6">
                    <div class="flex items-center">
                        <div class="p-3 rounded-full bg-purple-100 dark:bg-purple-900/30 text-purple-600 dark:text-purple-400 mr-4">
                            <i class="fas fa-chalkboard-teacher text-xl"></i>
                        </div>
                        <div>
                            <p class="text-sm text-gray-500 dark:text-gray-400">Faculty Members</p>
                            <p class="text-2xl font-semibold dark:text-white" x-text="dashboardCounts.totalFaculty"></p>
                        </div>
                    </div>
                    <div class="mt-4 pt-4 border-t border-gray-200 dark:border-gray-700">
                        <p class="text-xs text-gray-500 dark:text-gray-400" x-text="`${dashboardCounts.pendingApprovals} pending approvals`"></p>
                    </div>
                </div>

                <!-- Approvals Card -->
                <div class="bg-white dark:bg-dark-800 rounded-lg shadow-sm p-6">
                    <div class="flex items-center">
                        <div class="p-3 rounded-full bg-yellow-100 dark:bg-yellow-900/30 text-yellow-600 dark:text-yellow-400 mr-4">
                            <i class="fas fa-check-circle text-xl"></i>
                        </div>
                        <div>
                            <p class="text-sm text-gray-500 dark:text-gray-400">Approvals Today</p>
                            <p class="text-2xl font-semibold dark:text-white" x-text="dashboardCounts.newStudentsToday"></p>
                        </div>
                    </div>
                    <div class="mt-4 pt-4 border-t border-gray-200 dark:border-gray-700">
                        <p class="text-xs text-gray-500 dark:text-gray-400" x-text="`${dashboardCounts.pendingApprovals} pending`"></p>
                    </div>
                </div>
            </div>
            
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
                <!-- Semester Courses Chart -->
                <div class="bg-white dark:bg-dark-800 rounded-lg shadow-sm p-6">
                    <h2 class="text-xl font-semibold mb-4 dark:text-white">Courses by Semester</h2>
                    <div class="chart-container" style="position: relative; height: 300px; width: 100%">
                        <canvas id="semesterChart"></canvas>
                    </div>
                </div>
                
                <!-- Registration Trend Chart -->
                <div class="bg-white dark:bg-dark-800 rounded-lg shadow-sm p-6">
                    <h2 class="text-xl font-semibold mb-4 dark:text-white">Registration Trends</h2>
                    <div class="chart-container" style="position: relative; height: 300px; width: 100%">
                        <canvas id="trendChart"></canvas>
                    </div>
                </div>
            </div>
            
            <!-- Calendar Section -->
            <div class="bg-white dark:bg-dark-800 rounded-lg shadow-sm p-6">
                <div class="flex items-center justify-between mb-4">
                    <h2 class="text-xl font-semibold dark:text-white" x-text="monthNames[currentMonth] + ' ' + currentYear"></h2>
                    <div class="flex items-center space-x-2">
                        <button @click="prevMonth()" class="p-2 rounded-lg hover:bg-gray-100 dark:hover:bg-gray-700">
                            <i class="fas fa-chevron-left"></i>
                        </button>
                        <button @click="goToday()" class="px-3 py-1 text-sm bg-primary-600 text-white rounded-lg hover:bg-primary-700">
                            Today
                        </button>
                        <button @click="nextMonth()" class="p-2 rounded-lg hover:bg-gray-100 dark:hover:bg-gray-700">
                            <i class="fas fa-chevron-right"></i>
                        </button>
                    </div>
                </div>

                <!-- Weekday Headers -->
                <div class="grid grid-cols-7 gap-1 mb-2">
                    <template x-for="day in weekDays" :key="day">
                        <div class="text-center text-sm font-medium text-gray-500 dark:text-gray-400 py-2" x-text="day"></div>
                    </template>
                </div>

                <!-- Calendar Grid -->
                <div class="grid grid-cols-7 gap-1">
                    <template x-for="(date, index) in calendarDays" :key="index">
                        <div 
                            class="relative border border-gray-200 dark:border-gray-700 rounded-lg min-h-[80px] p-1"
                            :class="{
                                'bg-blue-50 dark:bg-blue-900/20': isToday(date),
                                'border-primary-500 border-2': isToday(date),
                                'text-gray-400 dark:text-gray-500': date.getMonth() !== currentMonth,
                                'hover:bg-gray-50 dark:hover:bg-gray-700': true
                            }"
                        >
                            <div class="text-right p-1" x-text="date.getDate()"></div>
                            
                            <!-- Event Indicators -->
                            <template x-if="hasEvent(date)">
                                <div class="absolute bottom-1 left-1 right-1">
                                    <div class="text-xs truncate px-1 py-0.5 rounded"
                                         :class="{
                                             'bg-blue-100 text-blue-800 dark:bg-blue-900/30 dark:text-blue-300': isToday(date),
                                             'bg-gray-100 text-gray-800 dark:bg-gray-700 dark:text-gray-300': !isToday(date)
                                         }">
                                        <span x-text="events[`${date.getFullYear()}-${date.getMonth()+1}-${date.getDate()}`]"></span>
                                    </div>
                                </div>
                            </template>
                        </div>
                    </template>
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
        </main>
    </div>
</body>
</html>