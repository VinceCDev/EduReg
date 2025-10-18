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
    logoutModalOpen: false,
    notificationsOpen: false, 
    selectedSemester: null, 
    studentInfo: {}, 
    registeredCourses: [],
    availableSemesters: [],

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

    exportPDF() {
        const { jsPDF } = window.jspdf;
        const element = document.getElementById('certificate');
        const htmlElement = document.documentElement;

        // Create a temporary style element to mimic print styles
        const printStyle = document.createElement('style');
        printStyle.innerHTML = `
            body {
                background: white !important;
                color: black !important;
            }
            .certificate-table {
                border: 2px solid #000 !important;
                width: 100% !important;
                max-width: 100% !important;
                margin: 0 !important;
                padding: 0 !important;
            }
            .certificate-header {
                background-color: #1a365d !important;
                color: white !important;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
            .student-info {
                background-color: #e2e8f0 !important;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
            .certificate-table th {
                background-color: #f0f0f0 !important;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
            .certificate-table tbody tr {
                background-color: #ffffff !important;
                color: #1f2937 !important;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
            .certificate-table tbody td {
                color: #1f2937 !important;
            }
            #certificate {
                position: absolute;
                left: 0;
                top: 0;
                width: 100%;
                margin: 0;
                padding: 0;
            }
        `;
        document.head.appendChild(printStyle);

        // Temporarily remove dark mode class
        const isDarkMode = htmlElement.classList.contains('dark');
        if (isDarkMode) {
            htmlElement.classList.remove('dark');
        }

        // Force light mode styles for the certificate element
        element.classList.remove('dark');

        html2canvas(element, {
            scale: 2,
            logging: false,
            useCORS: true,
            allowTaint: true,
            backgroundColor: '#ffffff' // Set canvas background to white
        }).then(canvas => {
            const imgData = canvas.toDataURL('image/png');
            const pdf = new jsPDF('p', 'mm', 'a4');
            const imgWidth = 210; // A4 width in mm
            const pageHeight = 295; // A4 height in mm
            const imgHeight = canvas.height * imgWidth / canvas.width;
            let heightLeft = imgHeight;
            let position = 0;

            pdf.addImage(imgData, 'PNG', 0, position, imgWidth, imgHeight);
            heightLeft -= pageHeight;

            while (heightLeft >= 0) {
                position = heightLeft - imgHeight;
                pdf.addPage();
                pdf.addImage(imgData, 'PNG', 0, position, imgWidth, imgHeight);
                heightLeft -= pageHeight;
            }

            pdf.save('Certificate_of_Registration.pdf');

            // Clean up: restore dark mode and remove temporary styles
            if (isDarkMode) {
                htmlElement.classList.add('dark');
            }
            document.head.removeChild(printStyle);
        }).catch(error => {
            console.error('Error generating PDF:', error);
            // Clean up in case of error
            if (isDarkMode) {
                htmlElement.classList.add('dark');
            }
            document.head.removeChild(printStyle);
        });
    },
    printCertificate() {
        const printStyle = document.createElement('style');
        printStyle.innerHTML = `
            @media print {
                body * {
                    visibility: hidden;
                }
                #certificate, #certificate * {
                    visibility: visible;
                }
                #certificate {
                    position: absolute;
                    left: 0;
                    top: 0;
                    width: 100%;
                    margin: 0;
                    padding: 0;
                }
            }
        `;

        document.head.appendChild(printStyle);
        window.print();

        setTimeout(() => {
            document.head.removeChild(printStyle);
        }, 1000);
    },

    // Debounce utility function
 debounce(func, wait) {
    let timeout;
    return function(...args) {
        const context = this;
        clearTimeout(timeout);
        timeout = setTimeout(() => func.apply(context, args), wait);
    };
}
}" 
x-init="
    darkMode = JSON.parse(localStorage.getItem('darkMode')); 
    $watch('darkMode', value => localStorage.setItem('darkMode', JSON.stringify(value)));
    
    // Fetch student info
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
    
    // Fetch registered courses and available semesters
    fetch('functions/get_registered_courses.php')
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                registeredCourses = data.registeredCourses;
                
                // Extract unique semesters from registered courses
                const semesters = new Set();
                data.registeredCourses.forEach(course => {
                    if (course.semester && course.year) {
                        semesters.add(`${course.semester} ${course.year}`);
                    }
                });
                availableSemesters = Array.from(semesters).sort();
                
                // If there's only one semester, select it by default
                if (availableSemesters.length === 1) {
                    selectedSemester = availableSemesters[0];
                }
            } else {
                console.error('Error fetching registered courses:', data.message);
            }
        })
        .catch(error => console.error('Error:', error));
" 
:class="{ 'dark': darkMode }">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Registration</title>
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
        .certificate-table {
            border: 2px solid #000;
            width: 100%;
            max-width: 800px;
            margin: 0 auto;
            font-family: Arial, sans-serif;
        }
        .certificate-table th, .certificate-table td {
            border: 1px solid #000;
            padding: 8px;
            text-align: center;
        }
        .certificate-table th {
            background-color: #f0f0f0;
            font-weight: bold;
        }
        .dark .certificate-table th {
            background-color: #2d3748;
        }
        .certificate-header {
            background-color: #1a365d;
            color: white;
            text-align: center;
            padding: 15px;
            font-size: 1.5rem;
            font-weight: bold;
        }
        .dark .certificate-header {
            background-color: #2c5282;
        }
        .student-info {
            background-color: #e2e8f0;
            padding: 10px;
        }
        .dark .student-info {
            background-color: #4a5568;
        }
        .certificate-table tbody tr {
    background-color: #ffffff; /* Default white background for light mode */
}

.dark .certificate-table tbody tr {
    background-color: #2d3748; /* Darker background for dark mode */
}
        
        @media print {
            body {
                background: white !important;
                color: black !important;
            }
            .certificate-table {
                border: 2px solid #000 !important;
                width: 100% !important;
                max-width: 100% !important;
                margin: 0 !important;
                padding: 0 !important;
            }
            .certificate-header {
                background-color: #1a365d !important;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
            .student-info {
                background-color: #e2e8f0 !important;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
            .certificate-table th {
                background-color: #f0f0f0 !important;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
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
                    <p class="text-sm text-gray-500 dark:text-gray-400" x-text="studentInfo.program || 'N/A'">Computer Science</p>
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
                <a href="student_registration.php" class="flex items-center px-3 py-2 text-sm font-medium rounded-lg bg-primary-50 text-primary-700 dark:bg-gray-700 dark:text-white">
                    <i class="fas fa-file-alt mr-3 text-primary-600 dark:text-primary-400"></i>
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
            <div class="bg-white dark:bg-dark-800 rounded-lg shadow-sm p-6">
                <div class="flex flex-col md:flex-row md:items-center md:justify-between mb-6">
                    <h2 class="text-xl font-semibold dark:text-white">Registration Records</h2>
                    
                    <div class="flex flex-col sm:flex-row gap-3 mt-4 md:mt-0">
                        <div class="relative">
                            <select x-model="selectedSemester" class="block appearance-none w-full bg-gray-50 dark:bg-gray-700 border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-200 py-2 px-4 pr-8 rounded leading-tight focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                                <option value="">Select Semester</option>
                                <template x-for="semester in availableSemesters" :key="semester">
                                    <option x-text="semester" :value="semester"></option>
                                </template>
                            </select>
                            <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center px-2 text-gray-700 dark:text-gray-300">
                                <i class="fas fa-chevron-down"></i>
                            </div>
                        </div>
                        
                        <button @click="exportPDF" class="bg-primary-600 hover:bg-primary-700 text-white font-medium py-2 px-4 rounded flex items-center justify-center">
                            <i class="fas fa-file-pdf mr-2"></i> Export PDF
                        </button>
                    </div>
                </div>
                
                <!-- Certificate of Registration -->
                <div x-show="selectedSemester" x-transition class="mt-8">
                    <div id="certificate" class="certificate-table">
                        <!-- Header -->
                        <div class="certificate-header">
                            CERTIFICATE OF REGISTRATION
                        </div>
                        
                        <!-- Student Information -->
                        <div class="student-info p-4">
                            <div class="grid grid-cols-2 gap-4">
                                <div>
                                    <p><strong>Name:</strong> <span x-text="studentInfo.fullName || 'Loading...'"></span></p>
                                    <p><strong>Student ID:</strong> <span x-text="studentInfo.studentId || 'Loading...'"></span></p>
                                    <p><strong>Program:</strong> <span x-text="studentInfo.program || 'Loading...'"></span></p>
                                </div>
                                <div>
                                    <p><strong>Year Level:</strong> <span x-text="studentInfo.yearLevel || 'Loading...'"></span></p>
                                    <p><strong>Semester:</strong> <span x-text="selectedSemester"></span></p>
                                    <p><strong>Date:</strong> <span x-text="new Date().toLocaleDateString()"></span></p>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Course Table -->
                        <table class="w-full">
                            <thead>
                                <tr>
                                    <th class="w-1/12">No.</th>
                                    <th class="w-2/12">Course Code</th>
                                    <th class="w-4/12">Course Title</th>
                                    <th class="w-1/12">Units</th>
                                    <th class="w-2/12">Schedule</th>
                                    <th class="w-2/12">Instructor</th>
                                </tr>
                            </thead>
                            <tbody>
                                <template x-if="!registeredCourses.length">
                                    <tr>
                                        <td colspan="6" class="text-center py-4">
                                            <i class="fas fa-spinner fa-spin mr-2"></i>
                                            Loading courses...
                                        </td>
                                    </tr>
                                </template>

                                <template x-if="registeredCourses.length && selectedSemester && registeredCourses.filter(c => `${c.semester} ${c.year}` === selectedSemester).length === 0">
                                    <tr>
                                        <td colspan="6" class="text-center py-4">
                                            No courses found for the selected semester.
                                        </td>
                                    </tr>
                                </template>

                                <template x-for="(course, index) in registeredCourses.filter(c => `${c.semester} ${c.year}` === selectedSemester)" 
                                        :key="index">
                                    <tr>
                                        <td x-text="index + 1"></td>
                                        <td x-text="course.code"></td>
                                        <td x-text="course.name"></td>
                                        <td x-text="course.units"></td>
                                        <td>
                                            <template x-if="course.schedules">
                                                <template x-for="schedule in course.schedules" :key="`${schedule.day}-${schedule.time}`">
                                                    <div x-text="`${schedule.day} ${schedule.time}`"></div>
                                                </template>
                                            </template>
                                        </td>
                                        <td x-text="course.instructor?.fullName || 'Not assigned'"></td>
                                    </tr>
                                </template>
                                
                                <!-- Total Row -->
                                <tr>
                                    <td colspan="3" class="text-right font-bold">Total Units:</td>
                                    <td x-text="registeredCourses
                                        .filter(c => `${c.semester} ${c.year}` === selectedSemester)
                                        .reduce((sum, course) => sum + (course.units || 0), 0)"></td>
                                    <td colspan="2"></td>
                                </tr>
                            </tbody>
                        </table>
                        
                        <!-- Footer -->
                        <div class="p-4 border-t border-gray-200 dark:border-gray-700">
                            <div class="grid grid-cols-2 gap-4">
                                <div>
                                    <p class="text-center mb-8">_________________________</p>
                                    <p class="text-center">Student's Signature</p>
                                </div>
                                <div>
                                    <p class="text-center mb-8">_________________________</p>
                                    <p class="text-center">Registrar's Signature</p>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Print Button -->
                    <div class="mt-6 text-center">
                        <button @click="printCertificate" class="bg-primary-600 hover:bg-primary-700 text-white font-medium py-2 px-6 rounded inline-flex items-center">
                            <i class="fas fa-print mr-2"></i> Print Certificate
                        </button>
                    </div>
                </div>
                
                <!-- Empty State -->
                <div x-show="!selectedSemester" class="text-center py-12">
                    <i class="fas fa-file-alt text-4xl text-gray-400 mb-4"></i>
                    <h3 class="text-lg font-medium text-gray-500 dark:text-gray-400 mb-2">No Semester Selected</h3>
                    <p class="text-gray-500 dark:text-gray-400">Please select a semester from the dropdown to view your registration certificate.</p>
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
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js"></script>
</body>
</html>