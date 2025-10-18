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
    logoutModalOpen: false,
    studentInfo: {}, 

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
    }
}" x-init="darkMode = JSON.parse(localStorage.getItem('darkMode')); $watch('darkMode', value => localStorage.setItem('darkMode', JSON.stringify(value)));
 fetch('functions/get_student_info.php')
        .then(response => response.json())
        .then(data => {
            if (!data.error) {
                studentInfo = data;
            } else {
                console.error('Error fetching student info:', data.error);
            }
        })
        .catch(error => console.error('Error:', error));
    " :class="{ 'dark': darkMode }">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Schedule</title>
    <link rel="icon" type="image/png" href="images/edureg_logo.png">
    <script src="https://cdn.tailwindcss.com"></script>
    <!-- Add defer to AlpineJS script -->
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
        .calendar-grid {
            display: grid;
            grid-template-columns: repeat(7, minmax(0, 1fr));
            gap: 0.5rem;
        }
        .time-column {
            grid-row: 2 / span 48;
        }
        .calendar-day-header {
            grid-row: 1;
        }
        .calendar-hour {
            height: 2.5rem;
        }
        .course-block {
            position: absolute;
            left: 0;
            right: 0;
            border-left: 4px solid;
            overflow: hidden;
        }
        @media print {
            body * {
                visibility: hidden;
            }
            .print-content, .print-content * {
                visibility: visible;
            }
            .print-content {
                position: absolute;
                left: 0;
                top: 0;
                width: 100%;
                height: auto;
                margin: 0;
                padding: 0;
            }
            /* Hide elements that shouldn't print */
            .print-content .flex.justify-between.items-center.mb-4, /* Week navigation */
            .print-content .flex.flex-col.sm\:flex-row.gap-3.mt-4.md\:mt-0, /* Semester selector and print button */
            .print-content .text-xl.font-semibold.dark\:text-white, /* "Class Schedule" heading */
            .print-content .mt-6.flex.flex-wrap.gap-4 /* Course legend */
            {
                display: none !important;
            }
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
                    <p class="text-sm text-gray-500 dark:text-gray-400" x-text="studentInfo.program || 'N/A'"></p>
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
                <a href="student_schedule.php" class="flex items-center px-3 py-2 text-sm font-medium rounded-lg bg-primary-50 text-primary-700 dark:bg-gray-700 dark:text-white">
                    <i class="fas fa-calendar-alt mr-3 text-primary-600 dark:text-primary-400"></i>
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
                            <img src="https://randomuser.me/api/portraits/women/44.jpg" alt="User" class="w-8 h-8 rounded-full border-2 border-primary-500">
                            <span class="hidden md:inline font-medium dark:text-white">Sarah</span>
                        </button>
                        
                        <!-- Profile dropdown menu -->
                        <div x-show="profileOpen" @click.away="profileOpen = false" 
                             class="absolute right-0 mt-2 w-48 bg-white dark:bg-dark-800 rounded-md shadow-lg py-1 z-10" x-cloak>
                            <a href="student_profile.php" class="block px-4 py-2 text-sm text-gray-700 dark:text-gray-200 hover:bg-gray-100 dark:hover:bg-gray-700">Your Profile</a>
                            <a href="forgot_password.php" class="block px-4 py-2 text-sm text-gray-700 dark:text-gray-200 hover:bg-gray-100 dark:hover:bg-gray-700">Settings</a>
                            <a href="#" @click.prevent="logoutModalOpen = true" class="block px-4 py-2 text-sm text-gray-700 dark:text-gray-200 hover:bg-gray-100 dark:hover:bg-gray-700">Sign out</a>
                        </div>
                    </div>
                </div>
            </div>
        </header>

        <!-- Main Content Area -->
        <!-- Main Content Area -->
        <main class="p-4 md:p-6 print-content" x-data="{
            registeredCourses: [],
            filteredCourses: [],
            loading: true,
            error: null,
            colors: ['blue', 'green', 'purple', 'yellow', 'red', 'indigo', 'pink'],
            colorMap: {},
            semesters: [],
            selectedSemester: 'all',
            currentWeek: 0,
            daysOfWeek: ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'],
            hours: Array.from({length: 12}, (_, i) => i + 7), // 7am to 6pm
            weekRange: '',
            
            init() {
                this.fetchCourses();
                this.setWeekRange();
            },
            
            async fetchCourses() {
                try {
                    const response = await fetch('functions/get_registered_courses.php');
                    const data = await response.json();
                    
                    if (!data.success) throw new Error(data.message);
                    
                    // Process the courses to extract schedule information
                    this.registeredCourses = data.registeredCourses.map(course => {
                        // Get the first schedule (assuming one schedule per course for simplicity)
                        const schedule = course.schedules[0];
                        const [startTime, endTime] = schedule.time.split('-').map(t => t.trim());
                        
                        return {
                            ...course,
                            courseCode: course.code,
                            courseName: course.name,
                            meetingDay: schedule.day,
                            startTime,
                            endTime,
                            location: schedule.section, // Using section as location for this example
                            semesterYear: `${course.semester} ${course.year}`
                        };
                    });
                    
                    this.filteredCourses = [...this.registeredCourses];
                    this.extractSemesters();
                    this.assignCourseColors();
                } catch (error) {
                    console.error('Error fetching courses:', error);
                    this.error = error.message;
                } finally {
                    this.loading = false;
                }
            },
            
            extractSemesters() {
                const semesters = new Set();
                this.registeredCourses.forEach(course => {
                    semesters.add(course.semesterYear);
                });
                this.semesters = Array.from(semesters).sort();
            },
            
            filterCourses() {
                if (this.selectedSemester === 'all') {
                    this.filteredCourses = [...this.registeredCourses];
                    return;
                }
                
                this.filteredCourses = this.registeredCourses.filter(course => {
                    return course.semesterYear === this.selectedSemester;
                });
            },
            
            assignCourseColors() {
                const uniqueCourseCodes = [...new Set(this.registeredCourses.map(c => c.courseCode))];
                uniqueCourseCodes.forEach((code, index) => {
                    this.colorMap[code] = this.colors[index % this.colors.length];
                });
            },
            
            getCourseStyle(course) {
                const startTime = this.parseTime(course.startTime);
                const endTime = this.parseTime(course.endTime);
                const dayOffset = this.getDayOffset(course.meetingDay);
                
                const startHour = startTime.hours + (startTime.minutes / 60);
                const top = (startHour - 7) * 48; // 7am is our starting point
                
                const endHour = endTime.hours + (endTime.minutes / 60);
                const height = (endHour - startHour) * 48;
                
                return `left: ${(dayOffset / 7) * 100}%; width: ${(1/7) * 100}%; top: ${top}px; height: ${height}px;`;
            },
            
            getCourseColorClass(course) {
                const color = this.colorMap[course.courseCode] || 'blue';
                return [
                    `bg-${color}-50 dark:bg-${color}-900`,
                    `border-${color}-200 dark:border-${color}-700`,
                    `text-${color}-800 dark:text-${color}-100`
                ].join(' ');
            },
            
            parseTime(timeString) {
                // Handle time in format like '9:30'
                const [hours, minutes] = timeString.split(':').map(Number);
                return { hours, minutes };
            },
            
            formatTime(timeString) {
                const { hours, minutes } = this.parseTime(timeString);
                const ampm = hours >= 12 ? 'PM' : 'AM';
                const displayHours = hours % 12 || 12;
                return `${displayHours}:${minutes.toString().padStart(2, '0')} ${ampm}`;
            },
            
            getDayOffset(day) {
                const dayMap = {
                    'Mon': 0,
                    'Tue': 1,
                    'Wed': 2,
                    'Thu': 3,
                    'Fri': 4,
                    'Sat': 5,
                    'Sun': 6
                };
                return dayMap[day] || 0;
            },
            
            getCourseName(code) {
                const course = this.registeredCourses.find(c => c.courseCode === code);
                return course ? course.courseName : '';
            },
            
            setWeekRange() {
                const today = new Date();
                const startDate = new Date(today);
                startDate.setDate(today.getDate() - today.getDay() + 1 + (this.currentWeek * 7)); // Monday
                
                const endDate = new Date(startDate);
                endDate.setDate(startDate.getDate() + 6); // Sunday
                
                // Format dates as 'Month Year'
                const formatDate = (date) => {
                    const options = { month: 'long', year: 'numeric' };
                    return date.toLocaleDateString('en-US', options);
                };
                
                this.weekRange = `${formatDate(startDate)} - ${formatDate(endDate)}`;
            },
            
            previousWeek() {
                this.currentWeek--;
                this.setWeekRange();
            },
            
            nextWeek() {
                this.currentWeek++;
                this.setWeekRange();
            },
            
            printSchedule() {
                const printContent = document.querySelector('.print-content').cloneNode(true);
                
                const elementsToRemove = printContent.querySelectorAll(`
                    .flex.justify-between.items-center.mb-4,
                    .flex.flex-col.sm\\:flex-row.gap-3.mt-4.md\\:mt-0,
                    .text-xl.font-semibold.dark\\:text-white,
                    .mt-6.flex.flex-wrap.gap-4
                `);
                
                elementsToRemove.forEach(el => el.remove());
                
                const printContainer = document.createElement('div');
                printContainer.id = 'temp-print-container';
                printContainer.style.position = 'absolute';
                printContainer.style.left = '-9999px';
                printContainer.appendChild(printContent);
                
                document.body.appendChild(printContainer);
                
                window.print();
                
                setTimeout(() => {
                    document.body.removeChild(printContainer);
                }, 1000);
            }
        }">
            <div class="bg-white dark:bg-dark-800 rounded-lg shadow-sm p-6">
                <div class="flex flex-col md:flex-row md:items-center md:justify-between mb-6">
                    <h2 class="text-xl font-semibold dark:text-white">Class Schedule</h2>
                    
                    <div class="flex flex-col sm:flex-row gap-3 mt-4 md:mt-0">
                        <div class="relative">
                            <select x-model="selectedSemester" @change="filterCourses" class="block appearance-none w-full bg-gray-50 dark:bg-gray-700 border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-200 py-2 px-4 pr-8 rounded leading-tight focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                                <option value="all">All Semesters</option>
                                <template x-for="semester in semesters" :key="semester">
                                    <option x-text="semester"></option>
                                </template>
                            </select>
                            <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center px-2 text-gray-700 dark:text-gray-300">
                                <i class="fas fa-chevron-down"></i>
                            </div>
                        </div>
                        
                        <button @click="printSchedule" class="bg-primary-600 hover:bg-primary-700 text-white font-medium py-2 px-4 rounded flex items-center justify-center">
                            <i class="fas fa-print mr-2"></i> Print Schedule
                        </button>
                    </div>
                </div>
                
                <!-- Weekly Calendar View -->
                <div class="mt-6">
                    <div class="flex justify-between items-center mb-4">
                        <div>
                            <button @click="previousWeek" class="p-2 rounded-lg hover:bg-gray-100 dark:hover:bg-gray-700">
                                <i class="fas fa-chevron-left"></i>
                            </button>
                            <span class="mx-4 font-medium dark:text-white" x-text="weekRange"></span>
                            <button @click="nextWeek" class="p-2 rounded-lg hover:bg-gray-100 dark:hover:bg-gray-700">
                                <i class="fas fa-chevron-right"></i>
                            </button>
                        </div>
                        <div class="flex space-x-2">
                            <button class="px-3 py-1 rounded-lg bg-gray-100 dark:bg-gray-700 text-gray-700 dark:text-gray-200 font-medium">
                                Week
                            </button>
                            <button class="px-3 py-1 rounded-lg hover:bg-gray-100 dark:hover:bg-gray-700 text-gray-700 dark:text-gray-200 font-medium">
                                Month
                            </button>
                            <button class="px-3 py-1 rounded-lg hover:bg-gray-100 dark:hover:bg-gray-700 text-gray-700 dark:text-gray-200 font-medium">
                                List
                            </button>
                        </div>
                    </div>
                    
                    <!-- Calendar Grid -->
                    <div class="border border-gray-200 dark:border-gray-700 rounded-lg overflow-hidden">
                        <!-- Calendar Header -->
                        <div class="grid grid-cols-8 bg-gray-50 dark:bg-gray-700 border-b border-gray-200 dark:border-gray-700">
                            <div class="p-2 text-center font-medium text-gray-500 dark:text-gray-300">Time</div>
                            <template x-for="day in daysOfWeek" :key="day">
                                <div class="p-2 text-center font-medium text-gray-500 dark:text-gray-300" x-text="day"></div>
                            </template>
                        </div>
                        
                        <!-- Calendar Body -->
                        <div class="relative" style="height: 600px;">
                            <!-- Time indicators -->
                            <div class="absolute left-0 top-0 bottom-0 w-16 border-r border-gray-200 dark:border-gray-700">
                                <div class="h-12 border-b border-gray-200 dark:border-gray-700"></div>
                                <template x-for="hour in hours" :key="hour">
                                    <div class="h-12 border-b border-gray-200 dark:border-gray-700 flex items-start justify-end pr-2 text-xs text-gray-500 dark:text-gray-400">
                                        <span x-text="`${hour}:00`"></span>
                                    </div>
                                </template>
                            </div>
                            
                            <!-- Calendar grid -->
                            <div class="absolute left-16 right-0 top-0 bottom-0 grid grid-cols-7">
                                <template x-for="day in 7" :key="day">
                                    <div class="relative border-r border-gray-200 dark:border-gray-700 last:border-r-0">
                                        <template x-for="hour in hours" :key="hour">
                                            <div class="h-12 border-b border-gray-200 dark:border-gray-700"></div>
                                        </template>
                                    </div>
                                </template>
                            </div>
                            
                            <!-- Course blocks -->
                            <div class="absolute left-16 right-0 top-0 bottom-0">
                                <template x-if="loading">
                                    <div class="flex items-center justify-center h-full">
                                        <i class="fas fa-spinner fa-spin text-2xl text-primary-600"></i>
                                    </div>
                                </template>

                                <template x-if="error">
                                    <div class="p-4 text-red-600 dark:text-red-400" x-text="error"></div>
                                </template>

                                <template x-if="!loading && !error">
                                    <template x-for="course in filteredCourses" :key="course._id">
                                        <div 
                                            class="absolute"
                                            :style="getCourseStyle(course)"
                                        >
                                            <div 
                                                class="course-block ml-1 mr-1 p-1 rounded text-xs"
                                                :class="getCourseColorClass(course)"
                                            >
                                                <div class="font-medium" x-text="course.code"></div>
                                                <div x-text="`${formatTime(course.startTime)} - ${formatTime(course.endTime)}`"></div>
                                                <div x-text="course.instructor.fullName"></div>
                                                <div class="truncate" x-text="'Section: ' + course.schedules[0].section"></div>
                                            </div>
                                        </div>
                                    </template>
                                </template>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Course Legend -->
                    <div class="mt-6 flex flex-wrap gap-4" x-show="!loading && !error">
                        <template x-for="(color, code) in colorMap" :key="code">
                            <div class="flex items-center">
                                <div class="w-4 h-4 rounded-full mr-2" 
                                    :class="`bg-${color}-500`"></div>
                                <span class="text-sm dark:text-white" 
                                    x-text="`${code} - ${getCourseName(code)}`"></span>
                            </div>
                        </template>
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
                    </div><div x-show="logoutModalOpen" 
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