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
<html lang="en" 
x-data="{ 
    darkMode: false, 
    sidebarOpen: false, 
    profileOpen: false, 
    notificationsOpen: false, 
    ...calendarApp(), 
    logoutModalOpen: false, 
    studentInfo: {}, 
    courseStats: {
        totalCourses: 0,
        totalUnits: 0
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

    fetchStudentInfo() {
        this.isLoading = true;
        this.error = null;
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
            this.fetchCourseStats();
        })
        .catch(error => {
            this.error = error.message;
            this.isLoading = false;
            console.error('Error fetching student info:', error);
            this.showNotification('Failed to load student information', 'error');
        });
    },

    fetchCourseStats() {
        fetch('functions/get_registered_courses.php')
        .then(response => {
            if (!response.ok) {
                throw new Error('Network response was not ok');
            }
            return response.json();
        })
        .then(data => {
            if (data.success) {
                this.courseStats = {
                    totalCourses: data.totalCourses,
                    totalUnits: data.totalUnits
                };
            }
        })
        .catch(error => {
            console.error('Error fetching course stats:', error);
        });
    },
}" 
x-init="darkMode = JSON.parse(localStorage.getItem('darkMode')); $watch('darkMode', value => localStorage.setItem('darkMode', JSON.stringify(value))); fetchStudentInfo();" 
:class="{ 'dark': darkMode }">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Dashboard</title>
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
                    '2023-5-15': 'Project Due',
                    '2023-5-20': 'Payment Due',
                    '2023-5-10': 'Classes Start'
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

        const authData = {
            email: '<?php echo addslashes($_SESSION['user']['email']); ?>',
            isAuthenticated: true
        };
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
                <a href="student_dashboard.php" class="flex items-center px-3 py-2 text-sm font-medium rounded-lg bg-primary-50 text-primary-700 dark:bg-gray-700 dark:text-white">
                    <i class="fas fa-tachometer-alt mr-3 text-primary-600 dark:text-primary-400"></i>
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

        <!-- Main Content Area -->
        <main class="p-4 md:p-6">
            <!-- Dashboard Cards -->
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-6">
                <!-- Courses Card -->
                <div class="bg-white dark:bg-dark-800 rounded-lg shadow-sm p-6">
                    <div class="flex items-center">
                        <div class="p-3 rounded-full bg-blue-100 dark:bg-blue-900/30 text-blue-600 dark:text-blue-400 mr-4">
                            <i class="fas fa-book text-xl"></i>
                        </div>
                        <div>
                            <p class="text-sm text-gray-500 dark:text-gray-400">Current Courses</p>
                            <p class="text-2xl font-semibold dark:text-white" x-text="courseStats.totalCourses || '0'"></p>
                        </div>
                    </div>
                    <div class="mt-4 pt-4 border-t border-gray-200 dark:border-gray-700">
                        <p class="text-xs text-gray-500 dark:text-gray-400">This semester</p>
                    </div>
                </div>
                
                <!-- Units Card -->
                <div class="bg-white dark:bg-dark-800 rounded-lg shadow-sm p-6">
                    <div class="flex items-center">
                        <div class="p-3 rounded-full bg-green-100 dark:bg-green-900/30 text-green-600 dark:text-green-400 mr-4">
                            <i class="fas fa-cubes text-xl"></i>
                        </div>
                        <div>
                            <p class="text-sm text-gray-500 dark:text-gray-400">Total Units</p>
                            <p class="text-2xl font-semibold dark:text-white" x-text="courseStats.totalUnits || '0'"></p>
                        </div>
                    </div>
                    <div class="mt-4 pt-4 border-t border-gray-200 dark:border-gray-700">
                        <p class="text-xs text-gray-500 dark:text-gray-400">Registered this semester</p>
                    </div>
                </div>
                
                <!-- GWA Card -->
               <div class="bg-white dark:bg-dark-800 rounded-lg shadow-sm p-6">
                    <div class="flex items-center">
                        <div class="p-3 rounded-full bg-purple-100 dark:bg-purple-900/30 text-purple-600 dark:text-purple-400 mr-4">
                            <i class="fas fa-star text-xl"></i>
                        </div>
                        <div>
                            <p class="text-sm text-gray-500 dark:text-gray-400">Current</p> <!-- Changed from "Semester" to "Current" -->
                            <p class="text-2xl font-semibold dark:text-white">1st Sem</p> <!-- Now shows semester as text -->
                        </div>
                    </div>
                    <div class="mt-4 pt-4 border-t border-gray-200 dark:border-gray-700">
                        <p class="text-xs text-gray-500 dark:text-gray-400">AY 2024-2025</p> <!-- Added academic year -->
                    </div>
                </div>
                
                <!-- Student Card -->
                <div x-data="student" class="bg-white dark:bg-dark-800 rounded-lg shadow-sm p-6">
                    <div class="flex items-center">
                        <div class="p-3 rounded-full bg-yellow-100 dark:bg-yellow-900/30 text-yellow-600 dark:text-yellow-400 mr-4">
                            <i class="fas fa-id-card text-xl"></i>
                        </div>
                        <div>
                            <p class="text-sm text-gray-500 dark:text-gray-400">Student No.</p>
                            <p x-text="studentInfo ? studentInfo.studentId : 'Loading...'" class="text-2xl font-semibold dark:text-white"></p>
                        </div>
                    </div>
                    <div class="mt-4 pt-4 border-t border-gray-200 dark:border-gray-700">
                        <p class="text-xs text-gray-500 dark:text-gray-400">Valid until Graduated</p>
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

                <!-- Event Legend -->
                <div class="mt-4 pt-4 border-t border-gray-200 dark:border-gray-700">
                    <div class="flex items-center space-x-4">
                        <div class="flex items-center">
                            <div class="w-3 h-3 rounded-full bg-blue-500 mr-2"></div>
                            <span class="text-xs dark:text-white">Today</span>
                        </div>
                        <div class="flex items-center">
                            <div class="w-3 h-3 rounded-full bg-gray-300 dark:bg-gray-600 mr-2"></div>
                            <span class="text-xs dark:text-white">Event</span>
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
        </main>
    </div>
    <script>
        document.addEventListener('alpine:init', () => {
            Alpine.data('student', () => ({
                studentInfo: null,
                isLoading: true,
                error: null,

                async fetchStudentInfo() {
                    try {
                        const response = await fetch('functions/get_student_info.php', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                            },
                            body: JSON.stringify({ 
                                email: '<?php echo $_SESSION['user']['email']; ?>' 
                            })
                        });
                        
                        if (!response.ok) {
                            throw new Error('Failed to load student data');
                        }
                        
                        this.studentInfo = await response.json();
                    } catch (err) {
                        console.error('Error:', err);
                        this.error = err.message;
                    } finally {
                        this.isLoading = false;
                    }
                },

                init() {
                    this.fetchStudentInfo();
                }
            }));
        });
    </script>
</body>
</html>