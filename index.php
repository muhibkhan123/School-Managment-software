<?php
session_start();
// --- PHP BACKEND: DATABASE & AUTH ENGINE ---
$db_file = __DIR__ . '/index.db';
$lock_file = __DIR__ . '/activated.txt';
$activation_key = "RANA-786-PRO";

// 1. Handle Activation
if (isset($_GET['activate_api'])) {
    header('Content-Type: application/json');
    $input = json_decode(file_get_contents('php://input'), true);
    if ($input['key'] === $activation_key) {
        file_put_contents($lock_file, 'activated');
        echo json_encode(["status" => "success"]);
    } else {
        http_response_code(401);
        echo json_encode(["status" => "error"]);
    }
    exit;
}

// 2. Handle Login
if (isset($_GET['login_api'])) {
    header('Content-Type: application/json');
    $input = json_decode(file_get_contents('php://input'), true);
    $users = [
        ['user' => 'developer', 'pass' => 'dev123', 'role' => 'Developer'],
        ['user' => 'admin', 'pass' => 'admin123', 'role' => 'Admin']
    ];
    foreach ($users as $u) {
        if ($u['user'] === $input['username'] && $u['pass'] === $input['password']) {
            $_SESSION['logged_in'] = true;
            $_SESSION['role'] = $u['role'];
            echo json_encode(["status" => "success", "role" => $u['role']]);
            exit;
        }
    }
    http_response_code(401);
    exit;
}

// 3. Handle Logout
if (isset($_GET['logout'])) {
    session_destroy();
    header("Location: " . $_SERVER['PHP_SELF']);
    exit;
}

// 4. Existing Data API (Now Protected by Session)
if (isset($_GET['api'])) {
    if (!isset($_SESSION['logged_in'])) { http_response_code(403); exit; }
    header('Content-Type: application/json');
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $data = file_get_contents('php://input');
        file_put_contents($db_file, $data);
        echo json_encode(["status" => "success"]);
        exit;
    } else {
        if (file_exists($db_file)) {
            echo file_get_contents($db_file);
        } else {
            echo json_encode(["status" => "empty"]);
        }
        exit;
    }
}

$is_activated = file_exists($lock_file);
$is_logged_in = isset($_SESSION['logged_in']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rana School Management System</title>
    <!-- Tailwind CSS for UI -->
    <script src="https://cdn.tailwindcss.com"></script>
    <!-- Vue 3 for Interactive State -->
    <script src="https://unpkg.com/vue@3/dist/vue.global.js"></script>
    <!-- Lucide Icons -->
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>
        .custom-scrollbar::-webkit-scrollbar { width: 6px; }
        .custom-scrollbar::-webkit-scrollbar-track { background: transparent; }
        .custom-scrollbar::-webkit-scrollbar-thumb { background: #374151; border-radius: 10px; }
        .custom-scrollbar::-webkit-scrollbar-thumb:hover { background: #4B5563; }
        .hide-scrollbar::-webkit-scrollbar { display: none; }
        .hide-scrollbar { -ms-overflow-style: none; scrollbar-width: none; }
        [v-cloak] { display: none; }
@media print {
            @page {
                size: landscape; /* Locks landscape PDF output */
                margin: 0;       /* Removes URL, Page numbers, and Date stamps */
            }
            body {
                margin: 0;
                padding: 0;
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
                background-color: white !important;
            }
            body * { visibility: hidden; }
            .print-block, .print-block * { visibility: visible !important; }
            /* Overwrites Tailwind's hidden class during active prints */
            .hidden.print-block, div.hidden.print-block { display: flex !important; }
            /* Enforces exact page boundaries for both single and bulk modes */
            .print-page, .print-block { 
                display: flex !important; 
                flex-direction: column !important;
                justify-content: space-between !important;
                width: 297mm !important; 
                height: 210mm !important; 
                box-sizing: border-box !important;
                padding: 2.5rem !important; /* Safe inner margin offset */
                page-break-after: always !important;
                break-after: page !important;
                position: relative !important;
            }
            .print-hidden { display: none !important; }
            .shadow-sm, .shadow-md, .shadow-lg { box-shadow: none !important; }
        }
    </style>
</head>
<body class="bg-gray-100 font-sans text-gray-800 overflow-hidden print-bg-white">

<div id="app" v-cloak class="flex h-screen w-full">

    <!-- SCREEN 1: ACTIVATION -->
    <div v-if="!isActivated" class="m-auto bg-white p-8 rounded-xl shadow-2xl border w-full max-w-md text-center">
        <lucide-icon name="shield-check" class="w-16 h-16 text-blue-600 mx-auto mb-4"></lucide-icon>
        <h2 class="text-2xl font-bold mb-2">Software Activation</h2>
        <p class="text-gray-500 text-sm mb-6">Enter your license key to activate the system.</p>
        <input type="text" v-model="authForm.key" placeholder="RANA-XXXX-XXXX" class="w-full p-3 border-2 rounded-lg mb-4 text-center font-mono">
        <button @click="handleActivation" class="w-full py-3 bg-blue-600 text-white rounded-lg font-bold">Activate Now</button>
    </div>

    <!-- SCREEN 2: LOGIN -->
    <div v-else-if="!isLoggedIn" class="m-auto bg-[#0a192f] p-10 rounded-2xl shadow-2xl border border-gray-700 w-full max-w-md">
        <div class="text-center mb-8">
            <h1 class="text-3xl font-black text-white">RANA SYSTEM</h1>
            <p class="text-blue-400 text-xs font-bold uppercase tracking-widest">School Management Login</p>
        </div>
        <div class="space-y-4">
            <input type="text" v-model="authForm.username" placeholder="Username" class="w-full p-3 bg-[#112240] border border-gray-700 rounded text-white outline-none focus:border-blue-500">
            <input type="password" v-model="authForm.password" placeholder="Password" class="w-full p-3 bg-[#112240] border border-gray-700 rounded text-white outline-none focus:border-blue-500">
            <button @click="handleLogin" class="w-full py-3 bg-blue-600 hover:bg-blue-700 text-white rounded font-bold transition-all">Sign In</button>
        </div>
    </div>
    
    <!-- SCREEN 3: MAIN SYSTEM -->
    <div v-else class="flex h-screen w-full">
        <!-- Sidebar -->
        <aside :class="['bg-[#0a192f] text-gray-300 transition-all duration-300 flex flex-col flex-shrink-0 z-20 print-hidden', sidebarOpen ? 'w-64' : 'w-20']">
            <div class="h-16 flex items-center px-4 bg-[#0d2340] border-b border-gray-700 justify-between shadow-md">
                <div v-if="sidebarOpen" class="flex flex-col">
                    <span class="text-white font-bold text-lg leading-tight truncate">{{ store.schoolConfig.name }}</span>
                    <span class="text-[10px] text-blue-400 uppercase font-bold">{{ userRole }} Access</span>
                </div>
                <button @click="sidebarOpen = !sidebarOpen" class="p-1 hover:bg-gray-700 rounded text-gray-400 hover:text-white">
                    <lucide-icon name="menu" class="w-5 h-5"></lucide-icon>
                </button>
            </div>
            
            <div class="flex-1 overflow-y-auto py-4 custom-scrollbar">
                <ul class="space-y-1">
                    <li v-for="module in filteredModules" :key="module.name" class="px-2">
                        <button @click="activeModule = module.name; updateIcons()" :class="['w-full flex items-center gap-3 px-3 py-2.5 rounded-md transition-colors', activeModule === module.name ? 'bg-blue-600 text-white font-medium shadow-md' : 'hover:bg-gray-800 hover:text-white']">
                            <lucide-icon :name="module.icon" :class="['w-5 h-5', activeModule === module.name ? 'text-white' : 'text-gray-400']"></lucide-icon>
                            <span v-if="sidebarOpen" class="flex-1 text-left text-sm whitespace-nowrap">{{ module.name }}</span>
                            <lucide-icon v-if="sidebarOpen && activeModule === module.name" name="chevron-right" class="w-4 h-4 opacity-50 ml-auto"></lucide-icon>
                        </button>
                    </li>
                </ul>
            </div>
            
            <div class="p-4 bg-[#0d2340] border-t border-gray-700">
                <button @click="confirmLogout" class="flex items-center gap-3 w-full text-left text-gray-400 hover:text-red-400 transition-colors">
                    <lucide-icon name="log-out" class="w-5 h-5"></lucide-icon>
                    <span v-if="sidebarOpen" class="text-sm font-medium">Logout</span>
                </button>
            </div>
        </aside>

        <!-- Main Content Area -->
        <div class="flex-1 flex flex-col min-w-0 overflow-hidden relative print-block">
            <header class="h-16 bg-white border-b border-gray-200 flex items-center justify-between px-6 flex-shrink-0 shadow-sm z-10 print-hidden">
                <div class="flex items-center gap-4"><h1 class="text-xl font-bold text-gray-800">{{ activeModule }}</h1></div>
                <div class="flex items-center gap-6">
                    <button class="relative p-2 text-gray-500 hover:bg-gray-100 rounded-full transition-colors">
                        <lucide-icon name="bell" class="w-5 h-5"></lucide-icon>
                        <span class="absolute top-1 right-1 w-2.5 h-2.5 bg-red-500 rounded-full border-2 border-white"></span>
                    </button>
                    <div class="flex items-center gap-3 border-l pl-6 border-gray-200 cursor-pointer">
                        <div class="bg-blue-100 text-blue-700 p-2 rounded-full"><lucide-icon name="user" class="w-5 h-5"></lucide-icon></div>
                        <div class="hidden sm:block"><p class="text-sm font-bold text-gray-700">{{ userRole }} User</p><p class="text-xs text-gray-500">Verified Session</p></div>
                    </div>
                </div>
            </header>

            <main class="flex-1 overflow-y-auto p-6 bg-gray-100/50 relative print:p-0 print-bg-white">
                <div class="max-w-7xl mx-auto h-full">

                    <!-- Global Success Message -->
                    <div v-if="sysMsg" class="mb-4 p-3 bg-green-50 text-green-700 border border-green-200 rounded flex items-center gap-2 print-hidden">
                        <lucide-icon name="check-circle-2" class="w-5 h-5"></lucide-icon><span class="font-medium">{{ sysMsg }}</span>
                    </div>

                    <!-- 1. DASHBOARD MODULE -->
                    <div v-show="activeModule === 'Dashboard'" class="space-y-6">
                        <div v-if="attendancePending > 0" class="bg-amber-50 border border-amber-200 p-4 rounded-lg flex items-start gap-4 shadow-sm">
                            <div class="bg-amber-200 p-2 rounded-full mt-1"><lucide-icon name="bell" class="w-4 h-4 text-amber-700"></lucide-icon></div>
                            <div>
                                <h4 class="font-semibold text-amber-800">Smart Alert: Student attendance pending for {{ today }}.</h4>
                                <p class="text-sm text-amber-700 mt-1">{{ attendancePending }} student(s) remain unmarked. Action required immediately.</p>
                            </div>
                        </div>

                        <div class="flex justify-between items-center bg-white p-4 rounded-lg shadow-sm border border-gray-100">
                            <div class="flex items-center gap-4">
                                <img v-if="store.schoolConfig.logo" :src="store.schoolConfig.logo" alt="Logo" class="w-12 h-12 object-contain rounded" />
                                <div>
                                    <h2 class="text-xl font-bold text-gray-800">{{ store.schoolConfig.name }}</h2>
                                    <p class="text-sm text-gray-500">Session: {{ store.schoolConfig.session }} | Status: <span class="text-green-600 font-bold">Online & Synced</span></p>
                                </div>
                            </div>
                            <div class="flex gap-2">
                                <button @click="activeModule = 'Attendance'; updateIcons()" class="px-4 py-2 text-sm bg-blue-600 text-white rounded-md font-medium hover:bg-blue-700 flex items-center gap-2"><lucide-icon name="zap" class="w-4 h-4"></lucide-icon> Mark Attendance</button>
                                <button @click="activeModule = 'Fee Management'; updateIcons()" class="px-4 py-2 text-sm bg-green-600 text-white rounded-md font-medium hover:bg-green-700 flex items-center gap-2"><lucide-icon name="credit-card" class="w-4 h-4"></lucide-icon> Collect Fee</button>
                            </div>
                        </div>

                        <div class="bg-white p-4 rounded-lg shadow-sm border border-gray-100">
                            <h3 class="text-sm font-bold text-gray-800 mb-3 uppercase tracking-wider">Quick Actions</h3>
                            <div class="grid grid-cols-2 md:grid-cols-6 gap-4">
                                <button @click="activeModule = 'Attendance'; updateIcons()" class="p-4 bg-gray-50 rounded-lg border hover:bg-blue-50 flex flex-col items-center gap-2"><lucide-icon name="calendar-check" class="w-6 h-6 text-blue-500"></lucide-icon><span class="text-sm font-bold">Attendance</span></button>
                                <button @click="activeModule = 'Fee Management'; updateIcons()" class="p-4 bg-gray-50 rounded-lg border hover:bg-green-50 flex flex-col items-center gap-2"><lucide-icon name="credit-card" class="w-6 h-6 text-green-500"></lucide-icon><span class="text-sm font-bold">Collect Fee</span></button>
                                <button @click="activeModule = 'Admissions & Families'; updateIcons()" class="p-4 bg-gray-50 rounded-lg border hover:bg-indigo-50 flex flex-col items-center gap-2"><lucide-icon name="user-plus" class="w-6 h-6 text-indigo-500"></lucide-icon><span class="text-sm font-bold">Add Student</span></button>
                                <button @click="activeModule = 'Accounting & Ledger'; updateIcons()" class="p-4 bg-gray-50 rounded-lg border hover:bg-red-50 flex flex-col items-center gap-2"><lucide-icon name="calculator" class="w-6 h-6 text-red-500"></lucide-icon><span class="text-sm font-bold">Add Expense</span></button>
                                <button @click="activeModule = 'Exam Management'; updateIcons()" class="p-4 bg-gray-50 rounded-lg border hover:bg-purple-50 flex flex-col items-center gap-2"><lucide-icon name="file-spreadsheet" class="w-6 h-6 text-purple-500"></lucide-icon><span class="text-sm font-bold">Exam Entry</span></button>
                                <button @click="activeModule = 'ID Cards'; updateIcons()" class="p-4 bg-gray-50 rounded-lg border hover:bg-orange-50 flex flex-col items-center gap-2"><lucide-icon name="id-card" class="w-6 h-6 text-orange-500"></lucide-icon><span class="text-sm font-bold">Print IDs</span></button>
                            </div>
                        </div>

                        <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-5 gap-4">
                            <div class="rounded-xl p-4 text-white shadow-sm flex flex-col justify-between h-32 bg-blue-500"><div class="flex justify-between items-start"><h3 class="uppercase text-xs font-bold opacity-80">Total Students</h3><lucide-icon name="users" class="w-5 h-5 opacity-50"></lucide-icon></div><div><h2 class="text-3xl font-bold truncate">{{ totalStudents }}</h2><p class="text-sm mt-1 opacity-90 truncate">{{ store.schoolConfig.classes.length }} Classes</p></div></div>
                            <div class="rounded-xl p-4 text-white shadow-sm flex flex-col justify-between h-32 bg-teal-500"><div class="flex justify-between items-start"><h3 class="uppercase text-xs font-bold opacity-80">Total Staff</h3><lucide-icon name="user-check" class="w-5 h-5 opacity-50"></lucide-icon></div><div><h2 class="text-3xl font-bold truncate">{{ store.staff.length }}</h2><p class="text-sm mt-1 opacity-90 truncate">Active profiles</p></div></div>
                            <div class="rounded-xl p-4 text-white shadow-sm flex flex-col justify-between h-32 bg-purple-600"><div class="flex justify-between items-start"><h3 class="uppercase text-xs font-bold opacity-80">Total Exams</h3><lucide-icon name="file-spreadsheet" class="w-5 h-5 opacity-50"></lucide-icon></div><div><h2 class="text-3xl font-bold truncate">{{ store.exams.length }}</h2><p class="text-sm mt-1 opacity-90 truncate">Scheduled assessments</p></div></div>
                            <div class="rounded-xl p-4 text-white shadow-sm flex flex-col justify-between h-32 bg-red-500"><div class="flex justify-between items-start"><h3 class="uppercase text-xs font-bold opacity-80">Total Expenses</h3><lucide-icon name="calculator" class="w-5 h-5 opacity-50"></lucide-icon></div><div><h2 class="text-3xl font-bold truncate">Rs {{ totalExpenses.toLocaleString() }}</h2><p class="text-sm mt-1 opacity-90 truncate">Expenses logged</p></div></div>
                            <div class="rounded-xl p-4 text-white shadow-sm flex flex-col justify-between h-32 bg-indigo-500"><div class="flex justify-between items-start"><h3 class="uppercase text-xs font-bold opacity-80">Net Income</h3><lucide-icon name="trending-up" class="w-5 h-5 opacity-50"></lucide-icon></div><div><h2 class="text-3xl font-bold truncate">Rs {{ collectedThisMonth.toLocaleString() }}</h2><p class="text-sm mt-1 opacity-90 truncate">Revenue collected</p></div></div>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div class="bg-white p-6 rounded-lg shadow-sm border border-gray-100">
                                <h3 class="font-bold text-lg mb-4 text-gray-800 border-b pb-2">Attendance Summary Today</h3>
                                <div class="flex justify-between items-center mb-2"><span class="text-gray-600">Present</span><span class="font-bold text-green-600">{{ presentTodayCount }}</span></div>
                                <div class="flex justify-between items-center mb-2"><span class="text-gray-600">Pending Mark</span><span class="font-bold text-orange-500">{{ attendancePending }}</span></div>
                                <div class="w-full bg-gray-200 rounded-full h-2.5 mt-4"><div class="bg-green-600 h-2.5 rounded-full" :style="{width: presentPercentage + '%'}"></div></div>
                            </div>
                            <div class="bg-white p-6 rounded-lg shadow-sm border border-gray-100">
                                <h3 class="font-bold text-lg mb-4 text-gray-800 border-b pb-2">Fee Summary</h3>
                                <div class="flex justify-between items-center mb-2"><span class="text-gray-600">Total Pending Dues</span><span class="font-bold text-red-600">Rs {{ pendingFees.toLocaleString() }}</span></div>
                                <div class="flex justify-between items-center mb-2"><span class="text-gray-600">Total Defaulters</span><span class="font-bold text-orange-500">{{ defaulters }} Students</span></div>
                            </div>
                        </div>
                        
                        <!-- GRAPHS SECTION -->
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div class="bg-white p-6 rounded-lg shadow-sm border border-gray-100">
                                <h3 class="font-bold text-lg mb-6 text-gray-800 border-b pb-2 flex items-center gap-2"><lucide-icon name="pie-chart" class="text-indigo-500 w-5 h-5"></lucide-icon> Financial Overview</h3>
                                <div class="space-y-5 mt-2">
                                    <div>
                                        <div class="flex justify-between text-sm font-bold text-gray-700 mb-1"><span>Net Income</span><span class="text-indigo-600">Rs {{ collectedThisMonth.toLocaleString() }}</span></div>
                                        <div class="w-full bg-gray-100 rounded-full h-3 overflow-hidden"><div class="bg-indigo-500 h-full rounded-full transition-all duration-1000" :style="{ width: Math.max(5, Math.min(100, (collectedThisMonth / ((collectedThisMonth + totalExpenses + pendingFees) || 1)) * 100)) + '%' }"></div></div>
                                    </div>
                                    <div>
                                        <div class="flex justify-between text-sm font-bold text-gray-700 mb-1"><span>Total Expenses</span><span class="text-red-500">Rs {{ totalExpenses.toLocaleString() }}</span></div>
                                        <div class="w-full bg-gray-100 rounded-full h-3 overflow-hidden"><div class="bg-red-500 h-full rounded-full transition-all duration-1000" :style="{ width: Math.max(5, Math.min(100, (totalExpenses / ((collectedThisMonth + totalExpenses + pendingFees) || 1)) * 100)) + '%' }"></div></div>
                                    </div>
                                    <div>
                                        <div class="flex justify-between text-sm font-bold text-gray-700 mb-1"><span>Total Outstanding (Pending)</span><span class="text-orange-500">Rs {{ pendingFees.toLocaleString() }}</span></div>
                                        <div class="w-full bg-gray-100 rounded-full h-3 overflow-hidden"><div class="bg-orange-500 h-full rounded-full transition-all duration-1000" :style="{ width: Math.max(5, Math.min(100, (pendingFees / ((collectedThisMonth + totalExpenses + pendingFees) || 1)) * 100)) + '%' }"></div></div>
                                    </div>
                                </div>
                            </div>

                            <div class="bg-white p-6 rounded-lg shadow-sm border border-gray-100">
                                <h3 class="font-bold text-lg mb-6 text-gray-800 border-b pb-2 flex items-center gap-2"><lucide-icon name="activity" class="text-blue-500 w-5 h-5"></lucide-icon> Population Distribution</h3>
                                <div class="flex h-36 items-end gap-8 justify-center mt-4">
                                    <div class="flex flex-col items-center gap-3 flex-1">
                                        <div class="w-full max-w-[80px] bg-blue-500 rounded-t-md relative shadow-sm transition-all duration-1000 flex justify-center" :style="{ height: Math.max(15, (totalStudents / ((totalStudents + store.staff.length) || 1)) * 100) + '%' }"><span class="absolute -top-6 font-bold text-gray-700 text-sm">{{ totalStudents }}</span></div>
                                        <span class="text-xs font-bold text-gray-500 uppercase text-center">Students</span>
                                    </div>
                                    <div class="flex flex-col items-center gap-3 flex-1">
                                        <div class="w-full max-w-[80px] bg-teal-500 rounded-t-md relative shadow-sm transition-all duration-1000 flex justify-center" :style="{ height: Math.max(15, (store.staff.length / ((totalStudents + store.staff.length) || 1)) * 100) + '%' }"><span class="absolute -top-6 font-bold text-gray-700 text-sm">{{ store.staff.length }}</span></div>
                                        <span class="text-xs font-bold text-gray-500 uppercase text-center">Staff</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- 2. SETTINGS MODULE -->
                    <div v-show="activeModule === 'Settings'" class="bg-white rounded-lg shadow-sm border border-gray-100 flex flex-col h-full overflow-hidden">
                        <div class="p-4 border-b border-gray-100 bg-gray-50/50 print-hidden flex justify-between items-center"><h2 class="text-xl font-bold text-gray-800">System Settings</h2></div>
                        <div class="flex overflow-x-auto border-b border-gray-200 hide-scrollbar bg-white shadow-sm z-10 print-hidden">
                            <button v-for="tab in ['Settings Overview', 'Core Management (Classes, Sections, Subjects, Exams)', 'Session Management', 'Fee Policy', 'Class Billing Rules', 'School Branding']" :key="tab" @click="setTab('Settings', tab)" :class="['px-4 py-3 text-sm font-medium whitespace-nowrap transition-colors border-b-2', tabs.Settings === tab ? 'border-blue-600 text-blue-600 bg-blue-50/50' : 'border-transparent text-gray-600 hover:bg-gray-50']">{{ tab }}</button>
                        </div>
                        <div class="p-6 flex-1 overflow-y-auto bg-gray-50/30">
                            <div v-show="tabs.Settings === 'Settings Overview'" class="bg-white p-6 rounded-lg border shadow-sm">
                                <h3 class="font-bold text-lg mb-4">System Overview</h3>
                                <p class="text-gray-600 mb-4">Manage global parameters for {{ store.schoolConfig.name }}. Use local storage persistence guarantees data is not lost on reload.</p>
                                <ul class="list-disc pl-5 space-y-2 text-sm text-gray-700">
                                    <li>Active Session: {{ store.schoolConfig.session }}</li>
                                    <li>Total Configured Classes: {{ store.schoolConfig.classes.length }}</li>
                                    <li>Total Configured Subjects: {{ store.schoolConfig.subjects.length }}</li>
                                </ul>
                            </div>
                            <div v-show="tabs.Settings === 'School Branding'" class="max-w-xl bg-white p-6 rounded-lg border shadow-sm space-y-4">
                                <div><label class="block font-bold text-sm text-gray-700 mb-1">School Logo URL</label><input class="border p-2 rounded w-full" v-model="store.schoolConfig.logo" /></div>
                                <div><label class="block font-bold text-sm text-gray-700 mb-1">School Name</label><input class="border p-2 rounded w-full" v-model="store.schoolConfig.name" /></div>
                                <div><label class="block font-bold text-sm text-gray-700 mb-1">Tagline</label><input class="border p-2 rounded w-full" v-model="store.schoolConfig.tagline" /></div>
                                <div><label class="block font-bold text-sm text-gray-700 mb-1">Contact Number</label><input class="border p-2 rounded w-full" v-model="store.schoolConfig.contact" /></div>
                                <div><label class="block font-bold text-sm text-gray-700 mb-1">Address</label><textarea class="border p-2 rounded w-full h-20" v-model="store.schoolConfig.address"></textarea></div>
                                <button @click="triggerSuccess('Branding saved'); saveState();" class="mt-4 px-6 py-2 bg-blue-600 text-white rounded font-bold flex items-center gap-2"><lucide-icon name="save" class="w-4 h-4"></lucide-icon> Save Branding</button>
                            </div>
                            <div v-show="tabs.Settings === 'Core Management (Classes, Sections, Subjects, Exams)'" class="grid grid-cols-1 md:grid-cols-3 gap-6">
                                <div class="bg-white p-6 rounded-lg border shadow-sm">
                                    <h3 class="font-bold text-lg mb-4 border-b pb-2">Classes</h3>
                                    <ul class="mb-4 space-y-2 max-h-40 overflow-y-auto"><li v-for="c in store.schoolConfig.classes" class="p-2 bg-gray-50 border rounded text-sm flex justify-between">{{ c }} <button @click="store.schoolConfig.classes = store.schoolConfig.classes.filter(x=>x!==c)" class="text-red-500">X</button></li></ul>
                                    <div class="flex gap-2"><input v-model="newClass" placeholder="New Class" class="border p-2 rounded flex-1 text-sm" /><button @click="if(newClass){ store.schoolConfig.classes.push(newClass); addSystemLog(`Added Class: ${newClass}`); newClass=''; }" class="px-3 bg-blue-600 text-white rounded">+</button></div>
                                </div>
                                <div class="bg-white p-6 rounded-lg border shadow-sm">
                                    <h3 class="font-bold text-lg mb-4 border-b pb-2">Sections</h3>
                                    <ul class="mb-4 space-y-2 max-h-40 overflow-y-auto"><li v-for="s in store.schoolConfig.sections" class="p-2 bg-gray-50 border rounded text-sm flex justify-between">{{ s }} <button @click="store.schoolConfig.sections = store.schoolConfig.sections.filter(x=>x!==s)" class="text-red-500">X</button></li></ul>
                                    <div class="flex gap-2"><input v-model="newSection" placeholder="New Section" class="border p-2 rounded flex-1 text-sm" /><button @click="if(newSection){ store.schoolConfig.sections.push(newSection); newSection=''; }" class="px-3 bg-blue-600 text-white rounded">+</button></div>
                                </div>
                                <div class="bg-white p-6 rounded-lg border shadow-sm">
                                    <h3 class="font-bold text-lg mb-4 border-b pb-2">Subjects</h3>
                                    <ul class="mb-4 space-y-2 max-h-40 overflow-y-auto"><li v-for="sub in store.schoolConfig.subjects" class="p-2 bg-gray-50 border rounded text-sm flex justify-between">{{ sub }} <button @click="store.schoolConfig.subjects = store.schoolConfig.subjects.filter(x=>x!==sub)" class="text-red-500">X</button></li></ul>
                                    <div class="flex gap-2"><input v-model="newSubject" placeholder="New Subject" class="border p-2 rounded flex-1 text-sm" /><button @click="if(newSubject){ store.schoolConfig.subjects.push(newSubject); newSubject=''; }" class="px-3 bg-blue-600 text-white rounded">+</button></div>
                                </div>
                            </div>
                            <div v-show="tabs.Settings === 'Session Management'" class="bg-white p-6 rounded-lg border shadow-sm max-w-md">
                                <label class="block font-bold text-sm text-gray-700 mb-2">Active Academic Session</label>
                                <select v-model="store.schoolConfig.session" @change="addSystemLog('Session Updated')" class="w-full p-2 border rounded focus:ring-2 focus:ring-blue-500"><option>2026-2027</option><option>2027-2028</option></select>
                            </div>
                            <div v-show="tabs.Settings === 'Fee Policy'" class="bg-white p-6 rounded-lg border shadow-sm max-w-lg">
                                <h3 class="font-bold text-lg mb-4">Global Fee Policies</h3>
                                <div class="space-y-4">
                                   <label class="flex items-center gap-2"><input type="checkbox" checked class="rounded" /> Apply Automatic Late Fine</label>
                                   <label class="flex items-center gap-2"><input type="checkbox" checked class="rounded" /> Enable Sibling Discount</label>
                                   <button @click="triggerSuccess('Policies Saved')" class="mt-4 px-4 py-2 bg-blue-600 text-white rounded font-bold">Save Policies</button>
                                </div>
                            </div>
                            <div v-show="tabs.Settings === 'Class Billing Rules'" class="bg-white border rounded-lg shadow-sm max-w-2xl">
                                <div class="p-4 bg-gray-50 border-b"><h3 class="font-bold text-gray-800">Set Monthly Default Fees per Class</h3></div>
                                <div class="p-6 space-y-4">
                                   <div v-for="c in store.schoolConfig.classes" :key="c" class="flex items-center justify-between border-b pb-2">
                                     <span class="font-medium text-gray-700">{{ c }}</span>
                                     <div class="flex items-center gap-2"><span class="text-gray-500 text-sm">Rs</span><input type="number" v-model="store.billingRules[c]" class="border rounded p-1 w-24 text-right font-bold" /></div>
                                   </div>
                                   <button @click="triggerSuccess('Billing Rules Saved')" class="mt-4 px-6 py-2 bg-blue-600 text-white rounded font-bold">Save Billing Rules</button>
                                </div>
                            </div>
                        </div>
                    </div>

<!-- 3. ADMISSIONS & FAMILIES MODULE -->
                    <div v-show="activeModule === 'Admissions & Families'" class="bg-white rounded-lg shadow-sm border border-gray-100 flex flex-col h-full overflow-hidden">
                        <div class="p-4 border-b border-gray-100 bg-gray-50/50 print-hidden flex justify-between items-center">
                            <h2 class="text-xl font-bold text-gray-800">Admissions & Student Directory</h2>
                        </div>
                        <div class="flex overflow-x-auto border-b border-gray-200 hide-scrollbar bg-white shadow-sm z-10 print-hidden">
                            <button v-for="tab in ['Add Student', 'All Students (View, Edit, Promote, Portal)', 'Families', 'Import Students', 'Certificates']" :key="tab" @click="setTab('Admissions', tab)" :class="['px-4 py-3 text-sm font-medium whitespace-nowrap transition-colors border-b-2', tabs.Admissions === tab ? 'border-blue-600 text-blue-600 bg-blue-50/50' : 'border-transparent text-gray-600 hover:bg-gray-50']">{{ tab }}</button>
                        </div>
                        <div class="p-6 flex-1 overflow-y-auto bg-gray-50/30 relative">
                            
                            <div v-show="tabs.Admissions === 'Add Student'" class="bg-white rounded-lg shadow-sm border border-gray-100 p-6 max-w-4xl mx-auto">
                                <form @submit.prevent="submitStudent" class="space-y-6">
                                    <div>
                                        <h3 class="text-lg font-bold border-b pb-2 mb-4 text-gray-800">Personal Information</h3>
                                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                                            <div><label class="block text-sm font-bold text-gray-700 mb-1">First Name</label><input required v-model="admForm.firstName" class="w-full p-2 border rounded" placeholder="First Name" /></div>
                                            <div><label class="block text-sm font-bold text-gray-700 mb-1">Last Name</label><input required v-model="admForm.lastName" class="w-full p-2 border rounded" placeholder="Last Name" /></div>
                                            <div><label class="block text-sm font-bold text-gray-700 mb-1">Father's Name</label><input required v-model="admForm.fatherName" class="w-full p-2 border rounded" placeholder="Father's Name" /></div>
                                            <div><label class="block text-sm font-bold text-gray-700 mb-1">Date of Birth</label><input type="date" v-model="admForm.dob" class="w-full p-2 border rounded" /></div>
                                            <div><label class="block text-sm font-bold text-gray-700 mb-1">Gender</label><select v-model="admForm.gender" class="w-full p-2 border rounded"><option>Male</option><option>Female</option></select></div>
                                            <div><label class="block text-sm font-bold text-gray-700 mb-1">Blood Group</label><select v-model="admForm.bloodGroup" class="w-full p-2 border rounded"><option>O+</option><option>A+</option><option>B+</option><option>AB+</option><option>O-</option><option>A-</option><option>B-</option><option>AB-</option></select></div>
                                        </div>
                                    </div>
                                    <div>
                                        <h3 class="text-lg font-bold border-b pb-2 mb-4 text-gray-800">Contact & Family Link</h3>
                                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                                            <div><label class="block text-sm font-bold text-gray-700 mb-1">Family Group</label><select v-model="admForm.familyId" class="w-full p-2 border rounded"><option value="">-- Auto-Create Family --</option><option v-for="f in store.families" :value="f.id">{{ f.guardianName }} ({{ f.primaryContact }})</option></select></div>
                                            <div><label class="block text-sm font-bold text-gray-700 mb-1">Primary Contact</label><input required v-model="admForm.contact" class="w-full p-2 border rounded" placeholder="03XXXXXXXXX" /></div>
                                            <div><label class="block text-sm font-bold text-gray-700 mb-1">Emergency Contact</label><input v-model="admForm.emergencyContact" class="w-full p-2 border rounded" placeholder="03XXXXXXXXX" /></div>
                                        </div>
                                    </div>
                                    <div>
                                        <h3 class="text-lg font-bold border-b pb-2 mb-4 text-gray-800">Academic & Financial Setup</h3>
                                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                                            <div><label class="block text-sm font-bold text-gray-700 mb-1">Class</label><select v-model="admForm.class" class="w-full p-2 border rounded"><option v-for="c in store.schoolConfig.classes">{{ c }}</option></select></div>
                                            <div><label class="block text-sm font-bold text-gray-700 mb-1">Section</label><select v-model="admForm.section" class="w-full p-2 border rounded"><option v-for="s in store.schoolConfig.sections">{{ s }}</option></select></div>
                                            <div><label class="block text-sm font-bold text-gray-700 mb-1">Roll Number</label><input required v-model="admForm.rollNo" class="w-full p-2 border rounded" placeholder="Roll No" /></div>
                                            <div><label class="block text-sm font-bold text-gray-700 mb-1">Admission Fee (Pending)</label><input type="number" min="0" v-model="admForm.pending" class="w-full p-2 border rounded" placeholder="e.g. 5000" /></div>
                                        </div>
                                    </div>
                                    <button type="submit" class="w-full py-3 bg-blue-600 text-white rounded font-bold hover:bg-blue-700 flex items-center justify-center gap-2"><lucide-icon name="user-plus" class="w-5 h-5"></lucide-icon> Enroll Student</button>
                                </form>
                            </div>

                            <div v-show="tabs.Admissions === 'All Students (View, Edit, Promote, Portal)'" class="bg-white border rounded-lg shadow-sm overflow-hidden">
                                <div class="p-4 bg-gray-50 border-b flex justify-between items-center">
                                    <h3 class="font-bold text-gray-800">Student Directory ({{ store.students.length }})</h3>
                                </div>
                                <table class="w-full text-left text-sm">
                                    <thead class="bg-gray-800 text-white uppercase text-xs"><tr><th class="p-3">Reg No</th><th class="p-3">Name</th><th class="p-3">Father Name</th><th class="p-3">Class/Sec</th><th class="p-3 text-right">Actions</th></tr></thead>
                                    <tbody class="divide-y divide-gray-200">
                                        <tr v-for="s in store.students" :key="s.id" class="hover:bg-gray-50">
                                            <td class="p-3 font-medium text-gray-500">{{ s.id }}</td><td class="p-3 font-bold text-gray-800">{{ s.name }}</td><td class="p-3 text-gray-600">{{ s.fatherName }}</td><td class="p-3">{{ s.class }} ({{ s.section }})</td>
                                            <td class="p-3 text-right space-x-3 whitespace-nowrap">
                                                <button @click="modals.viewStudent = s" class="text-gray-600 hover:text-blue-600 text-xs font-bold"><lucide-icon name="eye" class="w-4 h-4 inline mr-1"></lucide-icon>View</button>
                                                <button @click="modals.editStudent = JSON.parse(JSON.stringify(s))" class="text-blue-600 hover:underline text-xs font-bold"><lucide-icon name="edit" class="w-4 h-4 inline mr-1"></lucide-icon>Edit</button>
                                                <button @click="modals.promoteStudent = s; modals.promoteTo = ''" class="text-indigo-600 hover:underline text-xs font-bold"><lucide-icon name="trending-up" class="w-4 h-4 inline mr-1"></lucide-icon>Promote</button>
                                                <button @click="deleteStudent(s.id)" class="text-red-600 hover:underline text-xs font-bold"><lucide-icon name="trash-2" class="w-4 h-4 inline mr-1"></lucide-icon>Deactivate</button>
                                            </td>
                                        </tr>
                                        <tr v-if="store.students.length === 0"><td colspan="5" class="p-10 text-center text-gray-500">No students enrolled.</td></tr>
                                    </tbody>
                                </table>
                            </div>

                            <div v-show="tabs.Admissions === 'Families'" class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                 <div v-for="fam in familyGroupings" :key="fam.contact" class="border border-gray-200 p-5 rounded-lg shadow-sm bg-white flex flex-col relative">
                                    <div class="flex justify-between items-start mb-4">
                                        <div class="flex items-center gap-3">
                                            <div class="bg-blue-100 p-3 rounded-full text-blue-600"><lucide-icon name="users" class="w-5 h-5"></lucide-icon></div>
                                            <div><h3 class="font-bold text-lg text-gray-800">{{ fam.guardianName }}</h3><p class="text-sm text-gray-600 font-medium">Contact: {{ fam.contact }}</p></div>
                                        </div>
                                        <div class="text-right">
                                            <span class="block text-xs font-bold text-gray-500 uppercase">Family Dues</span>
                                            <span :class="['font-bold text-lg', fam.totalPending > 0 ? 'text-red-600' : 'text-green-600']">Rs {{ fam.totalPending.toLocaleString() }}</span>
                                        </div>
                                    </div>
                                    <div class="border-t border-gray-200 pt-3 mt-auto">
                                        <p class="text-xs font-bold text-gray-500 mb-2 uppercase">Linked Students ({{ fam.students.length }})</p>
                                        <div class="flex flex-wrap gap-2 mb-4">
                                            <span v-for="s in fam.students" :key="s.id" class="bg-gray-50 border px-2 py-1 rounded text-xs font-medium shadow-sm">{{ s.name }} ({{ s.class }})</span>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div v-show="tabs.Admissions === 'Import Students'" class="bg-white p-8 rounded-lg border shadow-sm max-w-3xl mx-auto mt-6 text-center">
                                <h3 class="font-bold text-lg mb-2 flex items-center justify-center gap-2"><lucide-icon name="upload" class="text-blue-500 w-5 h-5"></lucide-icon> Bulk Import Students (CSV)</h3>
                                <textarea v-model="csvText" placeholder="John Doe, Grade 5, Male, 2012-05-14, 03001234567" class="w-full h-48 p-4 border rounded font-mono text-sm mb-4"></textarea>
                                <button @click="processImport" class="px-8 py-3 bg-blue-600 text-white rounded font-bold hover:bg-blue-700">Process Import Data</button>
                            </div>

                            <!-- Interactive Certificates & Multi-Type Bulk/Single Generator -->
                            <div v-show="tabs.Admissions === 'Certificates'" class="space-y-6">
                                <!-- Control Frame (On-screen Selectors) -->
                                <div class="bg-white p-6 rounded-lg border shadow-sm print-hidden">
                                    <h3 class="font-bold text-lg mb-4 text-gray-800 border-b pb-2">Generate Specialized Certificates</h3>
                                    
                                    <!-- Mode Toggle Controls & Template Selector -->
                                    <div class="flex flex-wrap gap-4 items-center justify-between mb-6">
                                        <div class="flex gap-2">
                                            <button type="button" @click="admForm.certMode = 'single'; certStudent = ''; admForm.certClass = ''" 
                                                    :class="['px-4 py-2 rounded-md font-bold text-sm transition-all', (!admForm.certMode || admForm.certMode === 'single') ? 'bg-blue-600 text-white shadow' : 'bg-gray-100 hover:bg-gray-200 text-gray-700']">
                                                Single Student
                                            </button>
                                            <button type="button" @click="admForm.certMode = 'bulk'; certStudent = ''; admForm.certClass = store.schoolConfig.classes[0]" 
                                                    :class="['px-4 py-2 rounded-md font-bold text-sm transition-all', (admForm.certMode === 'bulk') ? 'bg-blue-600 text-white shadow' : 'bg-gray-100 hover:bg-gray-200 text-gray-700']">
                                                Bulk Grade Print
                                            </button>
                                        </div>

                                        <div class="flex flex-wrap items-center gap-4">
                                            <!-- Certificate Template Selector -->
                                            <div class="flex items-center gap-2">
                                                <span class="text-xs font-bold text-gray-500 uppercase">Template:</span>
                                                <select v-model="admForm.certType" class="p-2 border rounded font-bold text-xs bg-gray-50 focus:ring-2 focus:ring-blue-500">
                                                    <option value="promotion">Promotion Certificate</option>
                                                    <option value="leaving">School Leaving Certificate</option>
                                                    <option value="character">Character Certificate</option>
                                                </select>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Selection Controls -->
                                    <div class="flex flex-wrap gap-4 max-w-2xl items-end">
                                        <!-- Single Student Select -->
                                        <div v-if="!admForm.certMode || admForm.certMode === 'single'" class="flex-1 min-w-[250px]">
                                            <label class="block text-xs font-bold text-gray-500 uppercase mb-1">Select Student</label>
                                            <select v-model="certStudent" class="w-full p-2 border rounded focus:ring-2 focus:ring-blue-500">
                                                <option value="">-- Choose Student --</option>
                                                <option v-for="s in store.students" :value="s.id">{{ s.name }} ({{ s.class }})</option>
                                            </select>
                                        </div>

                                        <!-- Bulk Grade Select -->
                                        <div v-if="admForm.certMode === 'bulk'" class="flex-1 min-w-[250px]">
                                            <label class="block text-xs font-bold text-gray-500 uppercase mb-1">Select Class / Grade</label>
                                            <select v-model="admForm.certClass" class="w-full p-2 border rounded focus:ring-2 focus:ring-blue-500">
                                                <option value="">-- Choose Grade --</option>
                                                <option v-for="c in store.schoolConfig.classes" :value="c">{{ c }}</option>
                                            </select>
                                        </div>

                                        <!-- Print Trigger -->
                                        <button type="button" @click="printPage" 
                                                :disabled="(!certStudent && (!admForm.certClass || store.students.filter(s => s.class === admForm.certClass).length === 0))" 
                                                class="px-6 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded font-bold flex items-center gap-2 disabled:opacity-50 whitespace-nowrap h-10 transition-colors">
                                            <lucide-icon name="printer" class="w-4 h-4"></lucide-icon> 
                                            Print Landscape PDF
                                        </button>
                                    </div>
                                </div>

                                <!-- ============================================== -->
                                <!-- ON-SCREEN STYLED LANDSCAPE ASPECT PREVIEWS     -->
                                <!-- ============================================== -->

                                <!-- Layout 1: Single Student Preview with Left/Right Theme Change Buttons -->
                                <div v-if="(!admForm.certMode || admForm.certMode === 'single') && certStudent" class="bg-gray-100 p-8 rounded-lg border shadow-inner flex flex-col items-center justify-center print-hidden">
                                    <h4 class="text-xs font-bold text-gray-500 uppercase tracking-widest mb-4">Certificate Landscape Preview</h4>
                                    
                                    <div class="relative w-full max-w-[850px] flex items-center">
                                        <!-- LEFT BUTTON: Changes Theme to Previous style -->
                                        <button type="button" 
                                                @click="admForm.certTheme = (!admForm.certTheme || admForm.certTheme === 'classic') ? 'emerald' : (admForm.certTheme === 'emerald' ? 'modern' : (admForm.certTheme === 'modern' ? 'gold' : 'classic'))"
                                                class="absolute -left-6 top-1/2 -translate-y-1/2 z-10 bg-white p-3 rounded-full shadow-lg border hover:bg-gray-100 transition-all flex items-center justify-center">
                                            <lucide-icon name="chevron-left" class="w-6 h-6 text-gray-700"></lucide-icon>
                                        </button>

                                        <!-- Aspect landscape ratio preview box -->
                                        <div :class="['w-full aspect-[1.414/1] p-10 shadow-2xl relative flex flex-col justify-between transition-all duration-300', 
                                            (!admForm.certTheme || admForm.certTheme === 'classic') ? 'border-[12px] border-double border-[#0f2d59] bg-white text-[#112240]' : 
                                            (admForm.certTheme === 'gold' ? 'border-[12px] border-double border-[#bfa35a] bg-[#FCFBF7] text-[#423215]' : 
                                            (admForm.certTheme === 'modern' ? 'border-4 border-[#222222] p-1 ring-4 ring-neutral-300 bg-white text-neutral-900' : 
                                            'border-[12px] border-double border-[#124d35] bg-white text-[#133224]'))]">
                                            
                                            <div class="text-center">
                                                <h1 :class="['text-4xl font-extrabold uppercase tracking-widest', (!admForm.certTheme || admForm.certTheme === 'classic') ? 'text-blue-900' : (admForm.certTheme === 'gold' ? 'text-amber-800' : (admForm.certTheme === 'modern' ? 'text-black' : 'text-emerald-800'))]">{{ store.schoolConfig.name }}</h1>
                                                <!-- Dynamic Title -->
                                                <h2 class="text-lg font-bold opacity-80 mt-2 uppercase tracking-wider border-b pb-2 mx-24">
                                                    {{ !admForm.certType || admForm.certType === 'promotion' ? 'Certificate of Promotion' : (admForm.certType === 'leaving' ? 'School Leaving Certificate' : 'Character Certificate') }}
                                                </h2>
                                            </div>
                                            
                                            <!-- Dynamic Content Body -->
                                            <div class="text-center text-md leading-relaxed px-6 my-auto text-gray-700">
                                                This is to certify that <br/>
                                                <span class="text-3xl font-black border-b-2 border-gray-800 px-8 inline-block mt-2 mb-2 text-gray-900">
                                                    {{ store.students.find(s => s.id === certStudent)?.name }}
                                                </span><br/>
                                                Son/Daughter of <strong class="text-gray-900">{{ store.students.find(s => s.id === certStudent)?.fatherName }}</strong>, Registration Number <strong class="text-blue-900 font-mono">{{ certStudent }}</strong>.
                                                
                                                <!-- Promotion Text -->
                                                <p v-if="!admForm.certType || admForm.certType === 'promotion'" class="mt-4">
                                                    has successfully completed the prescribed curriculum courses of 
                                                    <strong class="text-gray-900">{{ store.students.find(s => s.id === certStudent)?.class }}</strong> at our institution 
                                                    and is officially promoted to the next grade class level of 
                                                    <strong class="text-blue-900">{{ store.schoolConfig.classes[store.schoolConfig.classes.indexOf(store.students.find(s => s.id === certStudent)?.class) + 1] || 'Higher Grade Level' }}</strong>.
                                                </p>
                                                <!-- Leaving Text -->
                                                <p v-else-if="admForm.certType === 'leaving'" class="mt-4">
                                                    was a regular student of our school inside class <strong class="text-gray-900">{{ store.students.find(s => s.id === certStudent)?.class }}</strong>. 
                                                    They have completed their curriculum, cleared all due accounts, and officially left this educational academy on 
                                                    <strong class="text-blue-900">{{ today }}</strong> with exemplary behavior.
                                                </p>
                                                <!-- Character Text -->
                                                <p v-else-if="admForm.certType === 'character'" class="mt-4">
                                                    has studied under our supervision within class <strong class="text-gray-900">{{ store.students.find(s => s.id === certStudent)?.class }}</strong>. 
                                                    During their stay, they displayed an outstanding moral character, showing obedience, diligence, and respectful cooperative teamwork.
                                                </p>
                                            </div>
                                            
                                            <div class="flex justify-between items-end text-[10px] text-gray-400 px-6">
                                                <div><p class="border-t border-gray-300 w-32 text-center pt-1">Date Issued: {{ today }}</p></div>
                                                <div><p class="border-t border-gray-300 w-32 text-center pt-1">Principal Signature</p></div>
                                            </div>
                                        </div>

                                        <!-- RIGHT BUTTON: Changes Theme to Next style -->
                                        <button type="button" 
                                                @click="admForm.certTheme = (!admForm.certTheme || admForm.certTheme === 'classic') ? 'gold' : (admForm.certTheme === 'gold' ? 'modern' : (admForm.certTheme === 'modern' ? 'emerald' : 'classic'))"
                                                class="absolute -right-6 top-1/2 -translate-y-1/2 z-10 bg-white p-3 rounded-full shadow-lg border hover:bg-gray-100 transition-all flex items-center justify-center">
                                            <lucide-icon name="chevron-right" class="w-6 h-6 text-gray-700"></lucide-icon>
                                        </button>
                                    </div>
                                </div>

                                <!-- Layout 2: Bulk Grade Preview Loop (Now also featuring arrow-button cyclers on each grid box!) -->
                                <div v-if="admForm.certMode === 'bulk' && admForm.certClass" class="space-y-6 print-hidden">
                                    <div class="bg-gray-100 p-6 rounded-lg border shadow-inner">
                                        <div class="flex justify-between items-center mb-6">
                                            <h4 class="text-xs font-bold text-gray-500 uppercase tracking-widest">
                                                Bulk Landscape Previews: {{ admForm.certClass }} (Total: {{ store.students.filter(s => s.class === admForm.certClass).length }} Students)
                                            </h4>
                                            <span class="text-xs bg-blue-100 text-blue-800 font-bold px-3 py-1 rounded-full shadow-sm font-mono">Bulk Cycle Canvas</span>
                                        </div>
                                        
                                        <div class="grid grid-cols-1 xl:grid-cols-2 gap-8 justify-items-center">
                                            <div v-for="s in store.students.filter(st => st.class === admForm.certClass)" :key="s.id" class="relative w-full max-w-[700px] flex items-center">
                                                <!-- Left Cycle Trigger -->
                                                <button type="button" 
                                                        @click="admForm.certTheme = (!admForm.certTheme || admForm.certTheme === 'classic') ? 'emerald' : (admForm.certTheme === 'emerald' ? 'modern' : (admForm.certTheme === 'modern' ? 'gold' : 'classic'))"
                                                        class="absolute -left-4 top-1/2 -translate-y-1/2 z-10 bg-white p-2 rounded-full shadow border hover:bg-gray-100 transition-all flex items-center justify-center">
                                                    <lucide-icon name="chevron-left" class="w-4 h-4 text-gray-600"></lucide-icon>
                                                </button>

                                                <div :class="['w-full aspect-[1.414/1] p-8 shadow-lg relative overflow-hidden flex flex-col justify-between transition-transform duration-300', 
                                                    (!admForm.certTheme || admForm.certTheme === 'classic') ? 'border-[10px] border-double border-[#0f2d59] bg-white text-[#112240]' : 
                                                    (admForm.certTheme === 'gold' ? 'border-[10px] border-double border-[#bfa35a] bg-[#FCFBF7] text-[#423215]' : 
                                                    (admForm.certTheme === 'modern' ? 'border-4 border-[#222222] p-1 ring-4 ring-neutral-200 bg-white text-neutral-900' : 
                                                    'border-[10px] border-double border-[#124d35] bg-white text-[#133224]'))]">
                                                    
                                                    <div class="text-center">
                                                        <h1 :class="['text-2xl font-extrabold uppercase tracking-widest', (!admForm.certTheme || admForm.certTheme === 'classic') ? 'text-blue-900' : (admForm.certTheme === 'gold' ? 'text-amber-800' : (admForm.certTheme === 'modern' ? 'text-black' : 'text-emerald-800'))]">{{ store.schoolConfig.name }}</h1>
                                                        <h2 class="text-xs font-bold opacity-80 mt-1 uppercase tracking-widest border-b pb-1 mx-12">
                                                            {{ !admForm.certType || admForm.certType === 'promotion' ? 'Certificate of Promotion' : (admForm.certType === 'leaving' ? 'School Leaving Certificate' : 'Character Certificate') }}
                                                        </h2>
                                                    </div>
                                                    
                                                    <div class="text-center text-xs leading-relaxed px-4 my-auto text-gray-700">
                                                        This is to certify that <br/>
                                                        <span class="text-xl font-black border-b-2 border-gray-800 px-6 inline-block mt-1 mb-1 text-gray-900">{{ s.name }}</span><br/>
                                                        Son/Daughter of <strong class="text-gray-900">{{ s.fatherName }}</strong>, Registration Number <strong class="text-blue-900 font-mono">{{ s.id }}</strong>.
                                                        
                                                        <!-- Promotion Text -->
                                                        <p v-if="!admForm.certType || admForm.certType === 'promotion'" class="mt-2 text-xs">
                                                            has completed the prescribed courses of <strong class="text-gray-900">{{ s.class }}</strong> 
                                                            and is promoted to <strong class="text-blue-900">{{ store.schoolConfig.classes[store.schoolConfig.classes.indexOf(s.class) + 1] || 'Higher Class' }}</strong>.
                                                        </p>
                                                        <!-- Leaving Text -->
                                                        <p v-else-if="admForm.certType === 'leaving'" class="mt-2 text-xs">
                                                            was a student of class <strong class="text-gray-900">{{ s.class }}</strong>. 
                                                            They left this educational academy on <strong class="text-blue-900">{{ today }}</strong> after clearing all institutional dues.
                                                        </p>
                                                        <!-- Character Text -->
                                                        <p v-else-if="admForm.certType === 'character'" class="mt-2 text-xs">
                                                            conducted themselves with outstanding moral character, diligence, and cooperation during their studies inside class <strong class="text-gray-900">{{ s.class }}</strong>.
                                                        </p>
                                                    </div>
                                                    
                                                    <div class="flex justify-between items-end text-[9px] text-gray-400 px-4">
                                                        <div><p class="border-t border-gray-300 w-24 text-center pt-0.5">Date Issued: {{ today }}</p></div>
                                                        <div><p class="border-t border-gray-300 w-24 text-center pt-0.5">Principal Signature</p></div>
                                                    </div>
                                                </div>

                                                <!-- Right Cycle Trigger -->
                                                <button type="button" 
                                                        @click="admForm.certTheme = (!admForm.certTheme || admForm.certTheme === 'classic') ? 'gold' : (admForm.certTheme === 'gold' ? 'modern' : (admForm.certTheme === 'modern' ? 'emerald' : 'classic'))"
                                                        class="absolute -right-4 top-1/2 -translate-y-1/2 z-10 bg-white p-2 rounded-full shadow border hover:bg-gray-100 transition-all flex items-center justify-center">
                                                    <lucide-icon name="chevron-right" class="w-4 h-4 text-gray-600"></lucide-icon>
                                                </button>
                                            </div>
                                        </div>
                                        <div v-slot v-if="store.students.filter(s => s.class === admForm.certClass).length === 0" class="text-center text-gray-500 py-12 bg-white rounded border">
                                            No students currently enrolled in {{ admForm.certClass }}.
                                        </div>
                                    </div>
                                </div>


                                <!-- ============================================== -->
                                <!-- STYLED HARD-COPY PRINT LAYOUTS ( print-block ) -->
                                <!-- ============================================== -->

                                <!-- Single Print Page Layout (Aspect landscape bounds lock) -->
                                <div v-if="(!admForm.certMode || admForm.certMode === 'single') && certStudent" 
                                     :class="['hidden print-block w-full aspect-[1.414/1] p-12 bg-white relative flex flex-col justify-between', 
                                        (!admForm.certTheme || admForm.certTheme === 'classic') ? 'border-[12px] border-double border-[#0f2d59] text-[#112240]' : 
                                        (admForm.certTheme === 'gold' ? 'border-[12px] border-double border-[#bfa35a] bg-[#FCFBF7] text-[#423215]' : 
                                        (admForm.certTheme === 'modern' ? 'border-4 border-[#222222] p-1 ring-4 ring-neutral-300 bg-white text-neutral-900' : 
                                        'border-[12px] border-double border-[#124d35] text-[#133224]'))]">
                                    
                                    <div class="text-center">
                                        <h1 :class="['text-5xl font-extrabold uppercase tracking-widest', (!admForm.certTheme || admForm.certTheme === 'classic') ? 'text-blue-900' : (admForm.certTheme === 'gold' ? 'text-amber-800' : (admForm.certTheme === 'modern' ? 'text-black' : 'text-emerald-800'))]">{{ store.schoolConfig.name }}</h1>
                                        <h2 class="text-2xl font-bold opacity-80 mt-2 uppercase tracking-widest border-b pb-4 mx-32">
                                            {{ !admForm.certType || admForm.certType === 'promotion' ? 'Certificate of Promotion' : (admForm.certType === 'leaving' ? 'School Leaving Certificate' : 'Character Certificate') }}
                                        </h2>
                                    </div>
                                    
                                    <div class="text-center text-xl leading-loose px-10 text-gray-800 my-auto">
                                        This is to certify that <br/>
                                        <span class="text-4xl font-bold border-b-2 border-gray-800 px-10 inline-block mt-4 mb-4 text-gray-900">
                                            {{ store.students.find(s => s.id === certStudent)?.name }}
                                        </span><br/>
                                        Son/Daughter of <strong class="text-gray-900">{{ store.students.find(s => s.id === certStudent)?.fatherName }}</strong>, Registration Number <strong class="text-blue-900 font-mono">{{ certStudent }}</strong>.
                                        
                                        <!-- Promotion print -->
                                        <p v-if="!admForm.certType || admForm.certType === 'promotion'" class="mt-8">
                                            has successfully completed the prescribed curriculum courses of 
                                            <strong>{{ store.students.find(s => s.id === certStudent)?.class }}</strong> at our institution 
                                            and is officially promoted to the next grade class level of 
                                            <strong>{{ store.schoolConfig.classes[store.schoolConfig.classes.indexOf(store.students.find(s => s.id === certStudent)?.class) + 1] || 'Higher Grade Level' }}</strong>.
                                        </p>
                                        <!-- Leaving print -->
                                        <p v-else-if="admForm.certType === 'leaving'" class="mt-8">
                                            was a regular student of our school inside class <strong>{{ store.students.find(s => s.id === certStudent)?.class }}</strong>. 
                                            They have completed their curriculum, cleared all due accounts, and officially left this educational academy on 
                                            <strong>{{ today }}</strong> with exemplary behavior.
                                        </p>
                                        <!-- Character print -->
                                        <p v-else-if="admForm.certType === 'character'" class="mt-8">
                                            has studied under our supervision within class <strong>{{ store.students.find(s => s.id === certStudent)?.class }}</strong>. 
                                            During their stay, they displayed an outstanding moral character, showing obedience, diligence, and respectful cooperative teamwork.
                                        </p>
                                    </div>
                                    
                                    <div class="flex justify-between items-end text-sm text-gray-500 px-12 pb-6">
                                        <div><p class="border-t border-gray-400 w-48 text-center pt-2">Date Issued: {{ today }}</p></div>
                                        <div><p class="border-t border-gray-400 w-48 text-center pt-2">Principal Signature</p></div>
                                    </div>
                                </div>

                                <!-- Bulk Print Page Loop (Page breaks seamlessly for each child loop inside aspect landscape boundaries) -->
                                <div v-if="admForm.certMode === 'bulk' && admForm.certClass" class="hidden print-block w-full">
                                    <div v-for="s in store.students.filter(st => st.class === admForm.certClass)" :key="s.id" 
                                         :class="['w-full aspect-[1.414/1] p-12 bg-white relative flex flex-col justify-between break-after-page mb-8 print:mb-0', 
                                            (!admForm.certTheme || admForm.certTheme === 'classic') ? 'border-[12px] border-double border-[#0f2d59] text-[#112240]' : 
                                            (admForm.certTheme === 'gold' ? 'border-[12px] border-double border-[#bfa35a] bg-[#FCFBF7] text-[#423215]' : 
                                            (admForm.certTheme === 'modern' ? 'border-4 border-[#222222] p-1 ring-4 ring-neutral-300 bg-white text-neutral-900' : 
                                            'border-[12px] border-double border-[#124d35] text-[#133224]'))]">
                                        <div class="text-center">
                                            <h1 :class="['text-5xl font-extrabold uppercase tracking-widest', (!admForm.certTheme || admForm.certTheme === 'classic') ? 'text-blue-900' : (admForm.certTheme === 'gold' ? 'text-amber-800' : (admForm.certTheme === 'modern' ? 'text-black' : 'text-emerald-800'))]">{{ store.schoolConfig.name }}</h1>
                                            <h2 class="text-2xl font-bold opacity-80 mt-2 uppercase tracking-widest border-b pb-4 mx-32">
                                                {{ !admForm.certType || admForm.certType === 'promotion' ? 'Certificate of Promotion' : (admForm.certType === 'leaving' ? 'School Leaving Certificate' : 'Character Certificate') }}
                                            </h2>
                                        </div>
                                        
                                        <div class="text-center text-xl leading-loose px-10 text-gray-800 my-auto">
                                            This is to certify that <br/>
                                            <span class="text-4xl font-bold border-b-2 border-gray-800 px-10 inline-block mt-4 mb-4 text-gray-900">
                                                {{ s.name }}
                                            </span><br/>
                                            Son/Daughter of <strong class="text-gray-900">{{ s.fatherName }}</strong>, Registration Number <strong class="text-blue-900 font-mono">{{ s.id }}</strong>.
                                            
                                            <!-- Promotion print loop -->
                                            <p v-if="!admForm.certType || admForm.certType === 'promotion'" class="mt-8">
                                                has successfully completed the prescribed curriculum courses of 
                                                <strong>{{ s.class }}</strong> at our institution 
                                                and is officially promoted to the next grade class level of 
                                                <strong>{{ store.schoolConfig.classes[store.schoolConfig.classes.indexOf(s.class) + 1] || 'Higher Grade Level' }}</strong>.
                                            </p>
                                            <!-- Leaving print loop -->
                                            <p v-else-if="admForm.certType === 'leaving'" class="mt-8">
                                                was a regular student of our school inside class <strong>{{ s.class }}</strong>. 
                                                They have completed their curriculum, cleared all due accounts, and officially left this educational academy on 
                                                <strong>{{ today }}</strong> with exemplary behavior.
                                            </p>
                                            <!-- Character print loop -->
                                            <p v-else-if="admForm.certType === 'character'" class="mt-8">
                                                has studied under our supervision within class <strong>{{ s.class }}</strong>. 
                                                During their stay, they displayed an outstanding moral character, showing obedience, diligence, and respectful cooperative teamwork.
                                            </p>
                                        </div>
                                        
                                        <div class="flex justify-between items-end text-sm text-gray-500 px-12 pb-6">
                                            <div><p class="border-t border-gray-400 w-48 text-center pt-2">Date Issued: {{ today }}</p></div>
                                            <div><p class="border-t border-gray-400 w-48 text-center pt-2">Principal Signature</p></div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- MODALS -->
                            <div v-if="modals.viewStudent" class="fixed inset-0 bg-black bg-opacity-50 z-50 flex items-center justify-center p-4 print-hidden">
                                <div class="bg-white rounded-xl shadow-lg max-w-md w-full p-6 relative">
                                    <button @click="modals.viewStudent = null" class="absolute top-4 right-4 text-gray-400 hover:text-gray-800 font-bold text-xl">&times;</button>
                                    <h3 class="text-2xl font-bold text-gray-800 mb-4 border-b pb-2">Student Profile</h3>
                                    <div class="space-y-3 text-sm">
                                        <div class="flex justify-between"><span class="text-gray-500 font-bold">Name:</span> <span class="font-medium">{{ modals.viewStudent.name }}</span></div>
                                        <div class="flex justify-between"><span class="text-gray-500 font-bold">Registration No:</span> <span class="font-medium text-blue-600 font-mono">{{ modals.viewStudent.id }}</span></div>
                                        <div class="flex justify-between"><span class="text-gray-500 font-bold">Father's Name:</span> <span class="font-medium">{{ modals.viewStudent.fatherName }}</span></div>
                                        <div class="flex justify-between"><span class="text-gray-500 font-bold">Class & Section:</span> <span class="font-medium">{{ modals.viewStudent.class }} ({{ modals.viewStudent.section }})</span></div>
                                        <div class="flex justify-between"><span class="text-gray-500 font-bold">Date of Birth:</span> <span class="font-medium">{{ modals.viewStudent.dob }}</span></div>
                                        <div class="flex justify-between"><span class="text-gray-500 font-bold">Gender:</span> <span class="font-medium">{{ modals.viewStudent.gender }}</span></div>
                                        <div class="flex justify-between"><span class="text-gray-500 font-bold">Blood Group:</span> <span class="font-medium text-red-500">{{ modals.viewStudent.bloodGroup }}</span></div>
                                        <div class="flex justify-between"><span class="text-gray-500 font-bold">Primary Contact:</span> <span class="font-medium">{{ modals.viewStudent.contact }}</span></div>
                                        <div class="flex justify-between"><span class="text-gray-500 font-bold">Emergency Contact:</span> <span class="font-medium">{{ modals.viewStudent.emergencyContact || 'N/A' }}</span></div>
                                        <div class="flex justify-between"><span class="text-gray-500 font-bold">Admission Date:</span> <span class="font-medium">{{ modals.viewStudent.admissionDate }}</span></div>
                                        <div class="flex justify-between border-t pt-3 mt-3"><span class="text-gray-800 font-black">Pending Dues:</span> <span class="font-black text-red-600 text-lg">Rs {{ modals.viewStudent.pending }}</span></div>
                                    </div>
                                </div>
                            </div>

                            <div v-if="modals.editStudent" class="fixed inset-0 bg-black bg-opacity-50 z-50 flex items-center justify-center p-4 print-hidden">
                                <div class="bg-white rounded-xl shadow-lg max-w-2xl w-full p-6 relative max-h-[90vh] overflow-y-auto">
                                    <h3 class="text-xl font-bold mb-4 border-b pb-2">Edit Student Profile</h3>
                                    <form @submit.prevent="updateStudent" class="space-y-4">
                                        <div class="grid grid-cols-2 gap-4">
                                            <div><label class="block text-sm font-bold mb-1">Full Name</label><input required v-model="modals.editStudent.name" class="w-full p-2 border rounded" /></div>
                                            <div><label class="block text-sm font-bold mb-1">Father's Name</label><input required v-model="modals.editStudent.fatherName" class="w-full p-2 border rounded" /></div>
                                            <div><label class="block text-sm font-bold mb-1">Class</label><select v-model="modals.editStudent.class" class="w-full p-2 border rounded"><option v-for="c in store.schoolConfig.classes">{{ c }}</option></select></div>
                                            <div><label class="block text-sm font-bold mb-1">Section</label><select v-model="modals.editStudent.section" class="w-full p-2 border rounded"><option v-for="s in store.schoolConfig.sections">{{ s }}</option></select></div>
                                            <div><label class="block text-sm font-bold mb-1">Contact</label><input required v-model="modals.editStudent.contact" class="w-full p-2 border rounded" /></div>
                                            <div><label class="block text-sm font-bold mb-1">Emergency Contact</label><input v-model="admForm.emergencyContact" class="w-full p-2 border rounded" /></div>
                                            <div><label class="block text-sm font-bold mb-1">Date of Birth</label><input type="date" v-model="modals.editStudent.dob" class="w-full p-2 border rounded" /></div>
                                            <div><label class="block text-sm font-bold mb-1">Blood Group</label><select v-model="modals.editStudent.bloodGroup" class="w-full p-2 border rounded"><option>O+</option><option>A+</option><option>B+</option><option>AB+</option><option>O-</option><option>A-</option><option>B-</option><option>AB-</option></select></div>
                                            <div class="md:col-span-2"><label class="block text-sm font-bold mb-1">Pending Fees (Rs)</label><input type="number" v-model.number="modals.editStudent.pending" class="w-full p-2 border rounded text-red-600 font-bold bg-red-50" /></div>
                                        </div>
                                        <div class="flex justify-end gap-3 mt-6"><button type="button" @click="modals.editStudent = null" class="px-6 py-2 bg-gray-200 rounded font-bold">Cancel</button><button type="submit" class="px-6 py-2 bg-blue-600 text-white rounded font-bold">Save</button></div>
                                    </form>
                                </div>
                            </div>

                            <div v-if="modals.promoteStudent" class="fixed inset-0 bg-black bg-opacity-50 z-50 flex items-center justify-center p-4 print-hidden">
                                <div class="bg-white rounded-xl shadow-lg max-w-sm w-full p-6 relative">
                                    <h3 class="text-xl font-bold mb-2 border-b pb-2">Promote Student</h3>
                                    <p class="text-sm text-gray-600 mb-4 mt-4">Promoting <strong>{{ modals.promoteStudent.name }}</strong> from {{ modals.promoteStudent.class }}.</p>
                                    <select v-model="modals.promoteTo" class="w-full p-2 border rounded mb-6"><option value="">-- Choose Class --</option><option v-for="c in store.schoolConfig.classes">{{ c }}</option></select>
                                    <div class="flex justify-end gap-3"><button @click="modals.promoteStudent = null" class="px-4 py-2 bg-gray-200 rounded font-bold">Cancel</button><button @click="executePromote" :disabled="!modals.promoteTo" class="px-4 py-2 bg-indigo-600 text-white rounded font-bold disabled:opacity-50">Confirm</button></div>
                                </div>
                            </div>

                        </div>
                    </div>
                    <!-- 4. ATTENDANCE MODULE -->
                    <div v-show="activeModule === 'Attendance'" class="bg-white rounded-lg shadow-sm border border-gray-100 flex flex-col h-full overflow-hidden">
                        <div class="p-4 border-b border-gray-100 bg-gray-50/50 print-hidden flex justify-between items-center"><h2 class="text-xl font-bold text-gray-800">Attendance Management</h2></div>
                        <div class="flex overflow-x-auto border-b border-gray-200 hide-scrollbar bg-white shadow-sm z-10 print-hidden">
                            <button v-for="tab in ['Student Attendance', 'Staff Attendance', 'School Calendar', 'Attendance History']" :key="tab" @click="setTab('Attendance', tab)" :class="['px-4 py-3 text-sm font-medium whitespace-nowrap transition-colors border-b-2', tabs.Attendance === tab ? 'border-blue-600 text-blue-600 bg-blue-50/50' : 'border-transparent text-gray-600 hover:bg-gray-50']">{{ tab }}</button>
                        </div>
                        <div class="p-6 flex-1 overflow-y-auto bg-gray-50/30">
                            <div v-show="tabs.Attendance === 'Student Attendance'" class="bg-white rounded-lg shadow-sm border flex flex-col">
                                <div class="p-4 border-b bg-gray-50/50 flex flex-wrap gap-4 justify-between items-center">
                                    <div class="flex gap-4">
                                        <div><label class="block text-xs font-bold text-gray-600 mb-1">CLASS</label><select v-model="attendanceClass" class="w-full p-2 border rounded-md font-bold"><option v-for="c in store.schoolConfig.classes" :value="c">{{ c }}</option></select></div>
                                        <div><label class="block text-xs font-bold text-gray-600 mb-1">DATE</label><input type="date" v-model="attendanceDate" class="w-full p-2 border rounded-md font-bold" /></div>
                                    </div>
                                    <button @click="markStudentAttendance" class="bg-blue-600 text-white px-6 py-2 rounded-md font-bold hover:bg-blue-700 flex items-center gap-2"><lucide-icon name="save" class="w-4 h-4"></lucide-icon> Save Attendance</button>
                                </div>
                                <div class="p-0 flex-1 overflow-auto">
                                    <table class="w-full text-left">
                                        <thead class="bg-gray-100 text-gray-600 text-xs uppercase"><tr class="border-b"><th class="p-4">Reg No</th><th class="p-4">Student Name</th><th class="p-4 text-right">Status (Default: Present)</th></tr></thead>
                                        <tbody class="divide-y divide-gray-100">
                                            <tr v-for="s in store.students.filter(x=>x.class === attendanceClass)" :key="s.id" class="hover:bg-gray-50">
                                                <td class="p-4 text-sm text-gray-500 font-bold">{{ s.id }}</td><td class="p-4 font-bold text-gray-800">{{ s.name }}</td>
                                                <td class="p-4 text-right">
                                                    <select v-model="localStatus[s.id]" :class="['p-2 border rounded text-sm w-32 font-bold cursor-pointer', localStatus[s.id] === 'present' ? 'border-green-400 text-green-800 bg-green-50' : localStatus[s.id] === 'absent' ? 'border-red-400 text-red-800 bg-red-50' : 'border-amber-400 text-amber-800 bg-amber-50']">
                                                        <option value="present">Present</option><option value="absent">Absent</option><option value="leave">Leave</option>
                                                    </select>
                                                </td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>

                            <div v-show="tabs.Attendance === 'Staff Attendance'" class="bg-white rounded-lg shadow-sm border flex flex-col">
                                <div class="p-4 border-b bg-gray-50/50 flex justify-between items-center">
                                    <div><label class="block text-xs font-bold text-gray-600 mb-1">DATE</label><input type="date" v-model="attendanceDate" class="p-2 border rounded-md font-bold" /></div>
                                    <button @click="markStaffAttendance" class="bg-indigo-600 text-white px-6 py-2 rounded-md font-bold hover:bg-indigo-700">Save Staff Attendance</button>
                                </div>
                                <table class="w-full text-left">
                                    <thead class="bg-gray-100 text-xs uppercase"><tr class="border-b"><th class="p-4">Staff ID</th><th class="p-4">Name</th><th class="p-4">Role</th><th class="p-4 text-right">Status</th></tr></thead>
                                    <tbody class="divide-y">
                                        <tr v-for="st in store.staff" :key="st.id" class="hover:bg-gray-50">
                                            <td class="p-4 font-bold text-gray-500">{{ st.id }}</td><td class="p-4 font-bold">{{ st.name }}</td><td class="p-4 text-sm">{{ st.role }}</td>
                                            <td class="p-4 text-right"><select v-model="localStaffStatus[st.id]" :class="['p-2 border rounded text-sm w-32 font-bold cursor-pointer', localStaffStatus[st.id] === 'present' ? 'bg-green-50 text-green-800 border-green-400' : 'bg-red-50 text-red-800 border-red-400']"><option value="present">Present</option><option value="absent">Absent</option><option value="leave">Leave</option></select></td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>

                            <div v-show="tabs.Attendance === 'School Calendar'" class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                 <div class="bg-white p-6 rounded-lg border shadow-sm">
                                   <h3 class="font-bold text-lg mb-4">Add Event</h3>
                                   <form @submit.prevent="handleAddEvent" class="space-y-4">
                                     <div><label class="block text-sm font-bold mb-1">Date</label><input required type="date" v-model="newEvent.date" class="w-full p-2 border rounded" /></div>
                                     <div><label class="block text-sm font-bold mb-1">Event Title</label><input required v-model="newEvent.title" class="w-full p-2 border rounded" /></div>
                                     <button class="w-full py-2 bg-blue-600 text-white rounded font-bold">Add to Calendar</button>
                                   </form>
                                 </div>
                                 <div class="bg-white p-6 rounded-lg border shadow-sm">
                                   <h3 class="font-bold text-lg mb-4 flex items-center gap-2"><lucide-icon name="calendar-days" class="text-blue-500 w-5 h-5"></lucide-icon> Upcoming Events</h3>
                                   <div class="space-y-3">
                                     <div v-for="ev in store.calendarEvents" :key="ev.id" class="flex justify-between items-center p-4 bg-gray-50 border rounded-lg">
                                        <span class="font-bold text-gray-800 text-lg">{{ ev.title }}</span><span class="font-bold text-blue-600 bg-blue-50 px-3 py-1 rounded-full">{{ ev.date }}</span>
                                     </div>
                                   </div>
                                 </div>
                            </div>

                            <div v-show="tabs.Attendance === 'Attendance History'" class="bg-white p-6 rounded-lg border shadow-sm">
                                 <h3 class="font-bold text-lg mb-4">Date-wise Logs</h3>
                                 <ul class="space-y-2">
                                   <li v-for="date in Object.keys(store.attendance).sort().reverse()" :key="date" class="p-4 bg-gray-50 border rounded-lg font-medium flex justify-between items-center">
                                     <div><span class="font-bold text-lg text-gray-800">{{ date }}</span> <span class="text-sm text-gray-500 ml-2">({{ Object.keys(store.attendance[date]).length }} marked)</span></div>
                                   </li>
                                 </ul>
                            </div>
                        </div>
                    </div>

                    <!-- 5. FEE MANAGEMENT MODULE -->
                    <div v-show="activeModule === 'Fee Management'" class="bg-white rounded-lg shadow-sm border border-gray-100 flex flex-col h-full overflow-hidden">
                        <div class="p-4 border-b border-gray-100 bg-gray-50/50 print-hidden flex justify-between items-center"><h2 class="text-xl font-bold text-gray-800">Fee Management</h2></div>
                        <div class="flex overflow-x-auto border-b border-gray-200 hide-scrollbar bg-white shadow-sm z-10 print-hidden">
                            <button v-for="tab in ['Collect Fee', 'Generate Fees', 'Family Accounts', 'Fee Records', 'Reconcile Old', 'Defaulters', 'Vouchers']" :key="tab" @click="setTab('Fees', tab)" :class="['px-4 py-3 text-sm font-medium whitespace-nowrap transition-colors border-b-2', tabs.Fees === tab ? 'border-blue-600 text-blue-600 bg-blue-50/50' : 'border-transparent text-gray-600 hover:bg-gray-50']">{{ tab }}</button>
                        </div>
                        <div class="p-6 flex-1 overflow-y-auto bg-gray-50/30 print:p-0 print-bg-white">
                            
                            <div v-show="tabs.Fees === 'Collect Fee'" class="bg-white rounded-lg shadow-sm border border-gray-100 p-6 print-hidden">
                                <h2 class="text-lg font-bold text-gray-800 border-b pb-2 mb-6">Individual Fee Collection</h2>
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                                    <div class="space-y-4">
                                        <div><label class="block text-sm font-bold text-gray-700 mb-2">Select Student</label><select v-model="feeForm.studentId" class="w-full p-2 border rounded-md"><option value="">-- Choose --</option><option v-for="s in store.students" :value="s.id">{{ s.name }} (Rs {{ s.pending }} pending)</option></select></div>
                                        <div v-if="selectedFeeStudent" class="p-4 bg-red-50 border border-red-200 rounded text-red-900"><span class="block text-xs font-bold uppercase mb-1">Total Outstanding Dues</span><span class="text-3xl font-black">Rs {{ selectedFeeStudent.pending.toLocaleString() }}</span></div>
                                    </div>
                                    <div class="space-y-4 bg-gray-50 p-4 border rounded-lg">
                                        <h3 class="font-bold text-sm text-gray-700 border-b pb-2">Process Payment</h3>
                                        <div class="flex items-center gap-2">
                                            <div class="flex-1"><label class="block text-xs font-bold text-gray-500 mb-1">Extra Expense Title</label><input v-model="feeForm.extraTitle" :disabled="!selectedFeeStudent" placeholder="e.g. Fine" class="w-full p-2 border text-sm rounded disabled:opacity-50" /></div>
                                            <div class="w-24"><label class="block text-xs font-bold text-gray-500 mb-1">Amount</label><input type="number" v-model="feeForm.extraAmount" :disabled="!selectedFeeStudent" placeholder="Rs" class="w-full p-2 border text-sm rounded disabled:opacity-50" /></div>
                                        </div>
                                        <div><label class="block text-xs font-bold text-gray-500 mb-1 mt-2">Amount Receiving Now</label><input type="number" min="1" v-model="feeForm.receiving" :disabled="!selectedFeeStudent" class="w-full p-3 border rounded-md font-bold text-green-700 text-lg disabled:opacity-50" placeholder="Rs" /></div>
                                        <button @click="processFee" :disabled="!selectedFeeStudent || !feeForm.receiving" class="w-full mt-4 py-3 bg-blue-600 text-white rounded-md font-bold hover:bg-blue-700 disabled:opacity-50">Receive & Sync to Ledger</button>
                                    </div>
                                </div>
                            </div>

                            <div v-show="tabs.Fees === 'Generate Fees'" class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                <div class="bg-white p-6 rounded-lg border shadow-sm text-center flex flex-col justify-center">
                                    <lucide-icon name="calculator" class="mx-auto text-blue-500 mb-4 w-12 h-12"></lucide-icon>
                                    <h3 class="font-bold text-lg mb-2">Auto-Generate using Billing Rules</h3>
                                    <p class="text-sm text-gray-500 mb-6">Instantly apply the monthly default fees configured in Settings to all students based on their class.</p>
                                    <button @click="handleAutoGenerate" class="px-6 py-3 bg-gray-800 text-white font-bold rounded hover:bg-gray-900 mx-auto w-full max-w-xs">Run Auto-Billing</button>
                                </div>
                            </div>

                            <div v-show="tabs.Fees === 'Family Accounts'" class="bg-white border rounded-lg shadow-sm p-6 max-w-3xl">
                                <h3 class="font-bold text-lg mb-4 border-b pb-2">Family Bulk Payment</h3>
                                <div class="space-y-4">
                                    <label class="block font-bold text-sm mb-1">Select Family</label>
                                    <select v-model="famFeeForm.contact" class="w-full border p-2 rounded">
                                        <option value="">-- Choose Family --</option>
                                        <option v-for="(f, contact) in familyGroupings" v-show="f.totalPending > 0" :value="contact">{{ f.guardianName }} - Total Dues: Rs {{ f.totalPending }}</option>
                                    </select>
                                    <div v-if="famFeeForm.contact" class="p-4 bg-gray-50 border rounded mt-4">
                                        <ul class="text-sm text-gray-600 space-y-1 mb-4 border-b pb-4">
                                            <li v-for="s in familyGroupings[famFeeForm.contact].students" class="flex justify-between"><span>{{ s.name }} ({{ s.class }})</span> <span class="text-red-500 font-bold">Rs {{ s.pending }}</span></li>
                                        </ul>
                                        <label class="block font-bold text-sm mb-1">Combined Family Payment (Rs)</label>
                                        <input type="number" min="1" v-model="famFeeForm.receiving" class="w-full border p-3 rounded text-lg font-bold text-green-700" />
                                        <button @click="processFamilyFee" :disabled="!famFeeForm.receiving" class="mt-4 w-full py-3 bg-green-600 text-white font-bold rounded disabled:opacity-50">Distribute Payment Across Siblings</button>
                                    </div>
                                </div>
                            </div>

                            <div v-show="tabs.Fees === 'Defaulters'" class="bg-white border rounded-lg shadow-sm">
                               <div class="p-4 bg-red-50 border-b border-red-100 flex justify-between items-center"><h3 class="font-bold text-red-800">Fee Defaulters List</h3> <span class="font-bold text-red-800">Total: Rs {{ pendingFees.toLocaleString() }}</span></div>
                               <table class="w-full text-left text-sm">
                                 <thead class="bg-gray-100 text-xs uppercase"><tr><th class="p-3">Student</th><th class="p-3">Class</th><th class="p-3">Contact</th><th class="p-3 text-right">Pending Amount</th></tr></thead>
                                 <tbody class="divide-y">
                                   <tr v-for="s in store.students.filter(x=>x.pending>0).sort((a,b)=>b.pending-a.pending)" class="hover:bg-red-50/30">
                                       <td class="p-3 font-bold">{{ s.name }}</td><td class="p-3">{{ s.class }}</td><td class="p-3">{{ s.contact }}</td><td class="p-3 text-right font-bold text-red-600">Rs {{ s.pending }}</td>
                                   </tr>
                                 </tbody>
                               </table>
                            </div>
                            
                            <div v-show="tabs.Fees === 'Fee Records'" class="bg-white border rounded-lg shadow-sm">
                               <div class="p-4 bg-gray-50 border-b flex justify-between items-center"><h3 class="font-bold text-gray-800">Master Fee Collection Records</h3></div>
                               <table class="w-full text-left text-sm">
                                 <thead class="bg-gray-800 text-white text-xs uppercase"><tr><th class="p-3">Date</th><th class="p-3">Receipt ID</th><th class="p-3">Student Ref</th><th class="p-3 text-right">Amount Received</th></tr></thead>
                                 <tbody class="divide-y">
                                   <tr v-for="t in store.transactions" :key="t.id" class="hover:bg-gray-50">
                                       <td class="p-3">{{ t.date }}</td><td class="p-3 font-mono text-xs text-gray-500">{{ t.id }}</td><td class="p-3 font-bold">{{ t.studentName }}</td><td class="p-3 text-right font-bold text-green-600">Rs {{ t.amount }}</td>
                                   </tr>
                                 </tbody>
                               </table>
                            </div>
                            
                            <div v-show="tabs.Fees === 'Reconcile Old'" class="bg-white border rounded-lg shadow-sm overflow-hidden">
                               <div class="p-4 bg-gray-50 border-b"><h3 class="font-bold text-gray-800">Waive / Discount Outstanding Dues</h3></div>
                               <table class="w-full text-left text-sm">
                                 <thead class="bg-gray-100 text-xs uppercase"><tr><th class="p-3">Student</th><th class="p-3">Class</th><th class="p-3 text-right">Current Dues</th><th class="p-3 text-center">Action</th></tr></thead>
                                 <tbody class="divide-y">
                                   <tr v-for="s in store.students.filter(x=>x.pending>0)" :key="s.id" class="hover:bg-gray-50">
                                     <td class="p-3 font-bold">{{ s.name }}</td><td class="p-3">{{ s.class }}</td><td class="p-3 text-right font-bold text-red-600">Rs {{ s.pending }}</td>
                                     <td class="p-3 text-center"><button @click="applyDiscount(s)" class="bg-gray-800 text-white px-3 py-1 rounded text-xs font-bold">Apply Discount</button></td>
                                   </tr>
                                 </tbody>
                               </table>
                            </div>

                            <div v-show="tabs.Fees === 'Vouchers'" class="space-y-6">
                                <div class="bg-white p-6 rounded-lg border shadow-sm print-hidden">
                                   <h3 class="font-bold text-lg mb-4 flex items-center gap-2"><lucide-icon name="receipt" class="text-blue-600 w-5 h-5"></lucide-icon> Generate Monthly Fee Vouchers</h3>
                                   <div class="flex gap-4 max-w-lg">
                                     <select v-model="voucherStudentId" class="w-full p-2 border rounded flex-1 focus:ring-2 focus:ring-blue-500">
                                       <option value="">-- Select Student to Print Voucher --</option>
                                       <option v-for="s in store.students" :value="s.id">{{ s.name }}</option>
                                     </select>
                                     <button onclick="window.print()" :disabled="!voucherStudentId" class="px-6 py-2 bg-gray-800 text-white rounded font-bold flex items-center gap-2 disabled:opacity-50 whitespace-nowrap"><lucide-icon name="printer" class="w-4 h-4"></lucide-icon> Print</button>
                                   </div>
                                </div>

                                <div v-if="voucherStudentId" class="hidden print-flex flex-col gap-8 w-full mt-4">
                                   <div v-for="copyType in ['Bank Copy', 'School Copy', 'Student/Family Copy']" class="border-2 border-gray-800 p-6 flex flex-col relative w-full h-[320px]">
                                      <div class="absolute top-0 right-0 bg-gray-800 text-white px-4 py-1 font-bold text-sm rounded-bl-lg uppercase">{{ copyType }}</div>
                                      <div class="text-center border-b-2 border-gray-800 pb-4 mb-4">
                                         <h2 class="text-2xl font-black uppercase tracking-widest">{{ store.schoolConfig.name }}</h2>
                                         <p class="text-xs font-bold uppercase mt-1">{{ store.schoolConfig.address }} | Ph: {{ store.schoolConfig.contact }}</p>
                                         <p class="text-xs font-bold uppercase mt-1">Official Fee Deposit Voucher</p>
                                      </div>
                                      <div class="grid grid-cols-2 gap-4 flex-1 text-sm font-medium">
                                         <div class="space-y-2">
                                           <div class="flex"><span class="w-24 text-gray-500">Student Ref:</span> <span class="font-bold border-b border-black flex-1">{{ voucherStudentId }}</span></div>
                                           <div class="flex"><span class="w-24 text-gray-500">Name:</span> <span class="font-bold border-b border-black flex-1">{{ store.students.find(s=>s.id===voucherStudentId)?.name }}</span></div>
                                           <div class="flex"><span class="w-24 text-gray-500">Class:</span> <span class="font-bold border-b border-black flex-1">{{ store.students.find(s=>s.id===voucherStudentId)?.class }}</span></div>
                                         </div>
                                         <div class="space-y-2 border-l-2 border-gray-300 pl-4">
                                           <div class="flex justify-between"><span class="text-gray-500">Due Date:</span> <span class="font-bold">10th of Current Month</span></div>
                                           <div class="flex justify-between mt-4"><span class="text-gray-500 font-bold uppercase text-lg">Total Due:</span> <span class="font-black text-2xl text-black">Rs {{ store.students.find(s=>s.id===voucherStudentId)?.pending }}</span></div>
                                         </div>
                                      </div>
                                   </div>
                                </div>
                            </div>

                        </div>
                    </div>

                    <!-- 6. ACCOUNTING & LEDGER -->
                    <div v-show="activeModule === 'Accounting & Ledger'" class="bg-white rounded-lg shadow-sm border border-gray-100 flex flex-col h-full overflow-hidden">
                        <div class="p-4 border-b border-gray-100 bg-gray-50/50 print-hidden flex justify-between items-center"><h2 class="text-xl font-bold text-gray-800">Accounting & Finance</h2></div>
                        <div class="flex overflow-x-auto border-b border-gray-200 hide-scrollbar bg-white shadow-sm z-10 print-hidden">
                            <button v-for="tab in ['Reports', 'Income', 'Expenses', 'Bad Debts', 'Stationery', 'Inventory']" :key="tab" @click="setTab('Accounting', tab)" :class="['px-4 py-3 text-sm font-medium whitespace-nowrap transition-colors border-b-2', tabs.Accounting === tab ? 'border-blue-600 text-blue-600 bg-blue-50/50' : 'border-transparent text-gray-600 hover:bg-gray-50']">{{ tab }}</button>
                        </div>
                        <div class="p-6 flex-1 overflow-y-auto bg-gray-50/30 print:p-0 print-bg-white">
                            
                            <div v-show="tabs.Accounting === 'Reports'" class="space-y-6">
                                <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                                    <div class="rounded-xl p-4 text-white shadow-sm flex flex-col justify-between h-32 bg-green-600"><div><h3 class="uppercase text-xs font-bold opacity-80">Total Fee Income</h3></div><div><h2 class="text-3xl font-bold">Rs {{ collectedThisMonth.toLocaleString() }}</h2></div></div>
                                    <div class="rounded-xl p-4 text-white shadow-sm flex flex-col justify-between h-32 bg-red-600"><div><h3 class="uppercase text-xs font-bold opacity-80">Total Expenses</h3></div><div><h2 class="text-3xl font-bold">Rs {{ totalExpenses.toLocaleString() }}</h2></div></div>
                                    <div :class="['rounded-xl p-4 text-white shadow-sm flex flex-col justify-between h-32', (collectedThisMonth - totalExpenses) >= 0 ? 'bg-indigo-600' : 'bg-orange-600']"><div><h3 class="uppercase text-xs font-bold opacity-80">Net Profit/Loss</h3></div><div><h2 class="text-3xl font-bold">Rs {{ (collectedThisMonth - totalExpenses).toLocaleString() }}</h2></div></div>
                                </div>
                            </div>

                            <div v-show="tabs.Accounting === 'Income'" class="bg-white border rounded-lg shadow-sm p-6 max-w-4xl">
                              <h3 class="font-bold text-lg mb-4 border-b pb-2">Fee Income Ledger</h3>
                              <table class="w-full text-left">
                                <thead class="bg-gray-800 text-white text-xs uppercase"><tr><th class="p-3">Date</th><th class="p-3">Student Ref</th><th class="p-3 text-right">Amount Received</th></tr></thead>
                                <tbody class="divide-y divide-gray-200">
                                  <tr v-for="t in store.transactions" :key="t.id" class="hover:bg-gray-50"><td class="p-3 text-sm">{{ t.date }}</td><td class="p-3 font-medium">{{ t.studentName }} <span class="text-xs text-gray-500">({{ t.studentId }})</span></td><td class="p-3 text-right font-bold text-green-600">+Rs {{ t.amount.toLocaleString() }}</td></tr>
                                </tbody>
                              </table>
                            </div>

                            <div v-show="tabs.Accounting === 'Expenses'" class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                                <div class="lg:col-span-1 bg-white p-6 border rounded-lg shadow-sm h-fit">
                                    <h3 class="font-bold text-lg mb-4 border-b pb-2">Record Expense</h3>
                                    <form @submit.prevent="handleAddExpense" class="space-y-4">
                                        <div><label class="block text-sm font-bold mb-1">Expense Title</label><input required v-model="expForm.title" class="w-full p-2 border rounded" placeholder="e.g. Utility Bills" /></div>
                                        <div><label class="block text-sm font-bold mb-1">Amount (Rs)</label><input required type="number" min="1" v-model="expForm.amount" class="w-full p-2 border rounded" /></div>
                                        <div><label class="block text-sm font-bold mb-1">Date</label><input required type="date" v-model="expForm.date" class="w-full p-2 border rounded" /></div>
                                        <button class="w-full py-2 bg-red-600 text-white font-bold rounded hover:bg-red-700">Add Expense</button>
                                    </form>
                                </div>
                                <div class="lg:col-span-2 bg-white border rounded-lg shadow-sm flex flex-col">
                                    <div class="p-4 bg-gray-50 border-b font-bold text-gray-700">Expense Ledger</div>
                                    <table class="w-full text-left">
                                        <thead class="bg-gray-800 text-white text-xs uppercase"><tr><th class="p-3">Date</th><th class="p-3">Description</th><th class="p-3 text-right">Amount</th></tr></thead>
                                        <tbody class="divide-y divide-gray-200">
                                            <tr v-for="e in store.expenses" :key="e.id" class="hover:bg-gray-50"><td class="p-3 text-sm">{{ e.date }}</td><td class="p-3 font-medium">{{ e.title }}</td><td class="p-3 text-right font-bold text-red-600">-Rs {{ e.amount.toLocaleString() }}</td></tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>

                            <div v-show="tabs.Accounting === 'Bad Debts'" class="bg-white border rounded-lg shadow-sm">
                               <div class="p-4 bg-red-50 border-b border-red-100"><h3 class="font-bold text-red-800">Critical Bad Debts (Dues > Rs 5000)</h3></div>
                               <table class="w-full text-left text-sm">
                                 <thead class="bg-gray-100 text-xs uppercase"><tr><th class="p-3">Student</th><th class="p-3">Contact</th><th class="p-3 text-right">Severe Pending Amount</th></tr></thead>
                                 <tbody class="divide-y">
                                   <tr v-for="s in store.students.filter(x=>x.pending>5000).sort((a,b)=>b.pending-a.pending)" class="bg-red-50/20">
                                       <td class="p-3 font-bold">{{ s.name }}</td><td class="p-3">{{ s.contact }}</td><td class="p-3 text-right font-black text-red-600">Rs {{ s.pending }}</td>
                                   </tr>
                                 </tbody>
                               </table>
                            </div>

                            <div v-show="tabs.Accounting === 'Stationery'" class="bg-white p-6 rounded-lg border shadow-sm text-center py-10">
                              <lucide-icon name="calculator" class="mx-auto text-blue-500 mb-4 w-12 h-12"></lucide-icon>
                              <h3 class="font-bold text-xl mb-2">Stationery Point-of-Sale (POS)</h3>
                              <p class="text-gray-500 text-sm max-w-md mx-auto">This module allows you to deduct items from 'Inventory' and directly add the cost to a student's 'Pending Fees' automatically.</p>
                              <button @click="setTab('Accounting', 'Inventory')" class="mt-6 px-6 py-2 border border-blue-600 text-blue-600 rounded font-bold hover:bg-blue-50">Manage Stock First</button>
                            </div>

                            <div v-show="tabs.Accounting === 'Inventory'" class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                              <div class="lg:col-span-1 bg-white p-6 border rounded-lg shadow-sm h-fit">
                                <h3 class="font-bold text-lg mb-4 border-b pb-2 flex items-center gap-2"><lucide-icon name="package" class="text-blue-500 w-5 h-5"></lucide-icon> Add Stock</h3>
                                <form @submit.prevent="handleAddInventory" class="space-y-4">
                                  <div><label class="block text-sm font-bold mb-1">Item Name</label><input required v-model="invForm.item" class="w-full p-2 border rounded" placeholder="e.g. School Badge" /></div>
                                  <div><label class="block text-sm font-bold mb-1">Quantity Added</label><input required type="number" min="1" v-model="invForm.qty" class="w-full p-2 border rounded" /></div>
                                  <div><label class="block text-sm font-bold mb-1">Unit Selling Price (Rs)</label><input required type="number" min="0" v-model="invForm.price" class="w-full p-2 border rounded" /></div>
                                  <button class="w-full py-2 bg-blue-600 text-white font-bold rounded hover:bg-blue-700">Add to Inventory</button>
                                </form>
                              </div>
                              <div class="lg:col-span-2 bg-white border rounded-lg shadow-sm flex flex-col">
                                <div class="p-4 bg-gray-50 border-b font-bold text-gray-700">Current Stock Levels</div>
                                <div class="flex-1 overflow-auto p-0">
                                   <table class="w-full text-left">
                                      <thead class="bg-gray-800 text-white text-xs uppercase"><tr><th class="p-3">Item ID</th><th class="p-3">Item Description</th><th class="p-3 text-center">In Stock</th><th class="p-3 text-right">Unit Price</th></tr></thead>
                                      <tbody class="divide-y divide-gray-200">
                                        <tr v-for="i in store.inventory" :key="i.id" class="hover:bg-gray-50"><td class="p-3 text-xs text-gray-500 font-mono">INV-{{ i.id.toString().slice(-4) }}</td><td class="p-3 font-bold">{{ i.item }}</td><td class="p-3 text-center font-black text-indigo-600">{{ i.qty }}</td><td class="p-3 text-right font-medium">Rs {{ i.price }}</td></tr>
                                      </tbody>
                                   </table>
                                </div>
                              </div>
                            </div>

                        </div>
                    </div>

                    <!-- 7. EXAM MANAGEMENT -->
                    <div v-show="activeModule === 'Exam Management'" class="bg-white rounded-lg shadow-sm border border-gray-100 flex flex-col h-full overflow-hidden">
                        <div class="p-4 border-b border-gray-100 bg-gray-50/50 print-hidden flex justify-between items-center"><h2 class="text-xl font-bold text-gray-800">Exam Management</h2></div>
                        <div class="flex overflow-x-auto border-b border-gray-200 hide-scrollbar bg-white shadow-sm z-10 print-hidden">
                            <button v-for="tab in ['Date Sheet', 'Grading', 'Exam Entry', 'Result Sheet', 'Tabulation', 'Merit List', 'Honorable']" :key="tab" @click="setTab('Exams', tab)" :class="['px-4 py-3 text-sm font-medium whitespace-nowrap transition-colors border-b-2', tabs.Exams === tab ? 'border-blue-600 text-blue-600 bg-blue-50/50' : 'border-transparent text-gray-600 hover:bg-gray-50']">{{ tab }}</button>
                        </div>
                        <div class="p-6 flex-1 overflow-y-auto bg-gray-50/30 print:p-0 print-bg-white">
                            
                            <div v-show="tabs.Exams === 'Date Sheet'" class="grid grid-cols-1 md:grid-cols-3 gap-6">
                                <div class="bg-white p-6 border rounded-lg shadow-sm h-fit">
                                    <h3 class="font-bold text-lg mb-4">Schedule Exam</h3>
                                    <form @submit.prevent="handleAddExam" class="space-y-4">
                                        <div><label class="block text-sm font-bold mb-1">Subject</label><select required v-model="examForm.subject" class="w-full p-2 border rounded"><option v-for="s in store.schoolConfig.subjects">{{ s }}</option></select></div>
                                        <div><label class="block text-sm font-bold mb-1">Class</label><select v-model="examForm.class" class="w-full p-2 border rounded"><option v-for="c in store.schoolConfig.classes">{{ c }}</option></select></div>
                                        <div><label class="block text-sm font-bold mb-1">Date</label><input required type="date" v-model="examForm.date" class="w-full p-2 border rounded" /></div>
                                        <button class="w-full py-2 bg-blue-600 text-white font-bold rounded hover:bg-blue-700">Add to Date Sheet</button>
                                    </form>
                                </div>
                                <div class="md:col-span-2 bg-white border rounded-lg shadow-sm p-6">
                                    <h3 class="font-bold text-lg mb-4">Upcoming Exams</h3>
                                    <div class="space-y-3">
                                        <div v-for="ex in store.exams" :key="ex.id" class="flex justify-between items-center p-4 border border-blue-100 bg-blue-50 rounded-lg">
                                            <div><h4 class="font-bold text-blue-900 text-lg">{{ ex.subject }}</h4><p class="text-sm text-blue-700 font-medium">Class: {{ ex.class }}</p></div>
                                            <div class="text-right"><div class="text-sm text-gray-500 font-bold uppercase">Date</div><div class="font-bold text-gray-800">{{ ex.date }}</div></div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div v-show="tabs.Exams === 'Exam Entry'" class="bg-white border rounded-lg shadow-sm flex flex-col max-w-4xl mx-auto">
                                <div class="p-4 bg-gray-50 border-b flex gap-4 items-center">
                                    <label class="font-bold text-sm text-gray-700 whitespace-nowrap">Select Exam:</label>
                                    <select v-model="activeExamId" class="p-2 border rounded flex-1">
                                        <option value="">-- Choose Exam --</option><option v-for="e in store.exams" :value="e.id">{{ e.subject }} ({{ e.class }})</option>
                                    </select>
                                    <button v-if="activeExamId" @click="handleSaveGrades" class="ml-auto px-6 py-2 bg-green-600 text-white font-bold rounded hover:bg-green-700">Save Grades</button>
                                </div>
                                <div class="p-6">
                                    <div v-if="!activeExamId" class="text-center text-gray-400 py-10">Select an exam to enter marks.</div>
                                    <table v-if="activeExamId" class="w-full text-left">
                                        <thead class="bg-gray-100 text-xs uppercase border-b"><tr><th class="p-3">Student</th><th class="p-3 text-right">Marks (Out of 100)</th></tr></thead>
                                        <tbody>
                                            <tr v-for="s in studentsInExamClass" :key="s.id" class="border-b"><td class="p-3 font-medium">{{ s.name }}</td><td class="p-3 text-right"><input type="number" min="0" max="100" v-model="localGrades[s.id]" class="border p-2 rounded w-24 text-center font-bold" /></td></tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>

                            <div v-show="tabs.Exams === 'Grading' || tabs.Exams === 'Result Sheet'" class="bg-white border rounded-lg shadow-sm p-6">
                               <h3 class="font-bold text-lg mb-4 border-b pb-2">Result Sheets by Exam</h3>
                               <div class="space-y-6">
                                   <div v-for="ex in store.exams" :key="ex.id" class="border border-gray-200 rounded-lg overflow-hidden">
                                     <div v-if="store.grades[ex.id]">
                                       <div class="bg-indigo-50 p-3 border-b flex justify-between items-center"><h4 class="font-bold text-indigo-900">{{ ex.subject }} <span class="text-indigo-600 text-sm font-normal">({{ ex.class }})</span></h4><span class="text-sm font-medium text-indigo-800">{{ ex.date }}</span></div>
                                       <table class="w-full text-left text-sm">
                                         <tbody>
                                             <tr v-for="(marks, studentId) in store.grades[ex.id]" :key="studentId" class="border-b last:border-0"><td class="p-3 w-1/3 font-bold">{{ store.students.find(s=>s.id===studentId)?.name }}</td><td class="p-3 font-bold">{{ marks }} / 100</td><td class="p-3 text-right"><span :class="['px-2 py-1 rounded text-xs font-bold', marks >= 40 ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800']">{{ marks >= 40 ? 'PASS' : 'FAIL' }}</span></td></tr>
                                         </tbody>
                                       </table>
                                     </div>
                                   </div>
                               </div>
                            </div>

                            <div v-show="tabs.Exams === 'Tabulation'" class="bg-white border rounded-lg shadow-sm overflow-hidden">
                                <div class="p-4 bg-gray-50 border-b"><h3 class="font-bold text-gray-800">Master Tabulation Sheet</h3></div>
                                <div class="overflow-x-auto p-4">
                                    <table class="w-full text-left text-sm">
                                        <thead class="bg-gray-800 text-white text-xs uppercase">
                                            <tr><th class="p-3">Student</th><th class="p-3">Class</th><th v-for="e in store.exams" class="p-3 text-center whitespace-nowrap">{{ e.subject }}</th><th class="p-3 text-right">Grand Total</th></tr>
                                        </thead>
                                        <tbody class="divide-y divide-gray-200">
                                            <tr v-for="st in studentTotals" :key="st.id" class="hover:bg-gray-50">
                                                <td class="p-3 font-bold">{{ st.name }}</td><td class="p-3">{{ st.class }}</td>
                                                <td v-for="e in store.exams" class="p-3 text-center font-medium">{{ store.grades[e.id] ? store.grades[e.id][st.id] : '-' }}</td>
                                                <td class="p-3 text-right font-bold text-blue-600">{{ st.totalMarks }}</td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>

                            <div v-show="tabs.Exams === 'Merit List'" class="bg-white border rounded-lg shadow-sm p-6">
                               <div class="flex items-center gap-3 mb-6"><lucide-icon name="award" class="text-amber-500 w-8 h-8"></lucide-icon><h3 class="font-bold text-xl">Top Performers Merit List</h3></div>
                               <table class="w-full text-left text-sm">
                                 <thead class="bg-gray-800 text-white uppercase text-xs"><tr><th class="p-3">Rank</th><th class="p-3">Student</th><th class="p-3">Class</th><th class="p-3 text-right">Total Aggregate Marks</th></tr></thead>
                                 <tbody class="divide-y">
                                   <tr v-for="(st, i) in studentTotals" :key="st.id" :class="i < 3 ? 'bg-amber-50/50' : ''">
                                     <td class="p-3 font-bold text-gray-500">#{{ i + 1 }}</td><td class="p-3 font-bold">{{ st.name }}</td><td class="p-3">{{ st.class }}</td><td class="p-3 text-right font-bold text-green-600">{{ st.totalMarks }}</td>
                                   </tr>
                                 </tbody>
                               </table>
                            </div>

                            <div v-show="tabs.Exams === 'Honorable'" class="flex flex-col items-center justify-center p-10 bg-white rounded-lg border shadow-sm h-full">
                               <lucide-icon name="star" class="text-yellow-400 mb-6 w-16 h-16 fill-current"></lucide-icon>
                               <h2 class="text-3xl font-extrabold text-gray-800 mb-8 uppercase tracking-widest">Roll of Honor</h2>
                               <div class="grid grid-cols-1 md:grid-cols-3 gap-8 w-full max-w-4xl">
                                 <div v-for="(st, i) in studentTotals.slice(0, 3)" :key="st.id" :class="['p-6 border-2 rounded-xl text-center shadow-lg relative', i === 0 ? 'border-yellow-400 bg-yellow-50 transform scale-110 z-10' : (i === 1 ? 'border-gray-300 bg-gray-50' : 'border-orange-300 bg-orange-50')]">
                                   <div class="w-12 h-12 rounded-full absolute -top-6 left-1/2 transform -translate-x-1/2 flex items-center justify-center font-bold text-white shadow-md text-xl" :style="{ backgroundColor: i === 0 ? '#facc15' : (i === 1 ? '#9ca3af' : '#fb923c') }">{{ i + 1 }}</div>
                                   <h3 class="font-bold text-xl mt-4">{{ st.name }}</h3>
                                   <p class="text-gray-600 font-medium">{{ st.class }}</p>
                                   <div class="mt-4 pt-4 border-t border-gray-200">
                                     <span class="block text-xs uppercase text-gray-500 font-bold mb-1">Aggregate Score</span>
                                     <span class="text-3xl font-black text-gray-800">{{ st.totalMarks }}</span>
                                   </div>
                                 </div>
                               </div>
                            </div>
                        </div>
                    </div>

                    <!-- 8. STAFF DIRECTORY -->
                    <div v-show="activeModule === 'Staff & Staff Directory'" class="bg-white rounded-lg shadow-sm border border-gray-100 flex flex-col h-full overflow-hidden">
                        <div class="p-4 border-b border-gray-100 bg-gray-50/50 print-hidden flex justify-between items-center"><h2 class="text-xl font-bold text-gray-800">Staff Management</h2></div>
                        <div class="flex overflow-x-auto border-b border-gray-200 hide-scrollbar bg-white shadow-sm z-10 print-hidden">
                            <button v-for="tab in ['Staff Directory', 'Add Staff']" :key="tab" @click="setTab('Staff', tab)" :class="['px-4 py-3 text-sm font-medium whitespace-nowrap transition-colors border-b-2', tabs.Staff === tab ? 'border-blue-600 text-blue-600 bg-blue-50/50' : 'border-transparent text-gray-600 hover:bg-gray-50']">{{ tab }}</button>
                        </div>
                        <div class="p-6 flex-1 overflow-y-auto bg-gray-50/30">
                            
                            <div v-show="tabs.Staff === 'Staff Directory' && !selectedStaff" class="bg-white border rounded-lg shadow-sm overflow-hidden">
                              <table class="w-full text-left">
                                <thead class="bg-gray-800 text-white text-xs uppercase"><tr><th class="p-3">ID</th><th class="p-3">Name</th><th class="p-3">Role</th><th class="p-3">Contact</th><th class="p-3 text-right">Action</th></tr></thead>
                                <tbody class="divide-y divide-gray-200">
                                  <tr v-for="st in store.staff" :key="st.id" @click="selectedStaff = st" class="hover:bg-gray-50 cursor-pointer">
                                    <td class="p-3 text-sm font-bold text-gray-500">{{ st.id }}</td><td class="p-3 font-medium text-gray-800">{{ st.name }}</td><td class="p-3 text-sm"><span class="bg-blue-100 text-blue-800 px-2 py-1 rounded text-xs">{{ st.role }}</span> {{ st.department }}</td><td class="p-3 text-sm">{{ st.contact }}</td>
                                    <td class="p-3 text-right"><span class="text-blue-600 text-xs font-bold hover:underline">View Profile</span></td>
                                  </tr>
                                </tbody>
                              </table>
                            </div>

                            <div v-if="tabs.Staff === 'Staff Directory' && selectedStaff" class="bg-white border rounded-lg shadow-sm p-6">
                               <button @click="selectedStaff = null" class="mb-6 text-blue-600 font-bold hover:underline text-sm flex items-center gap-2">← Back to Directory</button>
                               <div class="flex items-center gap-6 border-b pb-6 mb-6">
                                  <div class="w-20 h-20 bg-blue-100 rounded-full flex items-center justify-center text-blue-600 text-3xl font-black">{{ selectedStaff.name.charAt(0) }}</div>
                                  <div><h2 class="text-3xl font-bold text-gray-800">{{ selectedStaff.name }}</h2><p class="text-gray-500 text-lg">{{ selectedStaff.role }} - {{ selectedStaff.department }}</p></div>
                               </div>
                               <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                                  <div class="bg-gray-50 p-6 rounded-lg border border-gray-100">
                                     <h3 class="font-bold text-gray-800 text-lg mb-4 border-b pb-2">Personal Information</h3>
                                     <div class="space-y-3 text-sm">
                                        <div class="flex justify-between"><span class="text-gray-500">Contact:</span><span class="font-bold">{{ selectedStaff.contact }}</span></div>
                                        <div class="flex justify-between"><span class="text-gray-500">CNIC:</span><span class="font-bold">{{ selectedStaff.cnic }}</span></div>
                                        <div class="flex justify-between"><span class="text-gray-500">Date of Birth:</span><span class="font-bold">{{ selectedStaff.dob }}</span></div>
                                        <div class="flex justify-between"><span class="text-gray-500">Address:</span><span class="font-bold">{{ selectedStaff.address }}</span></div>
                                     </div>
                                  </div>
                                  <div class="bg-gray-50 p-6 rounded-lg border border-gray-100">
                                     <h3 class="font-bold text-gray-800 text-lg mb-4 border-b pb-2">HR & Payroll Status</h3>
                                     <div class="space-y-3 text-sm">
                                        <div class="flex justify-between"><span class="text-gray-500">Employee ID:</span><span class="font-bold">{{ selectedStaff.id }}</span></div>
                                        <div class="flex justify-between"><span class="text-gray-500">Joining Date:</span><span class="font-bold">{{ selectedStaff.joiningDate }}</span></div>
                                        <div class="flex justify-between"><span class="text-gray-500">Basic Salary:</span><span class="font-bold text-green-600">Rs {{ selectedStaff.salary.toLocaleString() }}</span></div>
                                     </div>
                                  </div>
                               </div>
                            </div>

                            <form v-show="tabs.Staff === 'Add Staff'" @submit.prevent="handleAddStaff" class="max-w-4xl mx-auto space-y-6 bg-white p-8 rounded-lg border shadow-sm">
                              <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                <div><label class="block text-sm font-bold mb-1">Full Name</label><input required v-model="staffForm.name" class="w-full p-2 border rounded" /></div>
                                <div><label class="block text-sm font-bold mb-1">CNIC Number</label><input required v-model="staffForm.cnic" class="w-full p-2 border rounded" placeholder="XXXXX-XXXXXXX-X" /></div>
                                <div><label class="block text-sm font-bold mb-1">Role / Designation</label><select v-model="staffForm.role" class="w-full p-2 border rounded"><option>Teacher</option><option>Admin</option><option>Accountant</option><option>Support Staff</option></select></div>
                                <div><label class="block text-sm font-bold mb-1">Department</label><input required v-model="staffForm.department" class="w-full p-2 border rounded" placeholder="e.g. Science / Management" /></div>
                                <div><label class="block text-sm font-bold mb-1">Date of Birth</label><input required type="date" v-model="staffForm.dob" class="w-full p-2 border rounded" /></div>
                                <div><label class="block text-sm font-bold mb-1">Contact Number</label><input required v-model="staffForm.contact" class="w-full p-2 border rounded" /></div>
                                <div><label class="block text-sm font-bold mb-1">Basic Monthly Salary (Rs)</label><input required type="number" min="0" v-model="staffForm.salary" class="w-full p-2 border rounded" /></div>
                                <div><label class="block text-sm font-bold mb-1">Joining Date</label><input required type="date" v-model="staffForm.joiningDate" class="w-full p-2 border rounded" /></div>
                              </div>
                              <button type="submit" class="w-full py-3 bg-blue-600 text-white rounded font-bold hover:bg-blue-700 flex justify-center gap-2"><lucide-icon name="user-check" class="w-5 h-5"></lucide-icon> Hire Staff Member</button>
                            </form>
                        </div>
                    </div>

                    <!-- 9. COMMUNICATION -->
                    <div v-show="activeModule === 'Communication'" class="bg-white rounded-lg shadow-sm border border-gray-100 flex flex-col h-full overflow-hidden">
                        <div class="p-4 border-b border-gray-100 bg-gray-50/50 print-hidden flex justify-between items-center"><h2 class="text-xl font-bold text-gray-800">Communication Center</h2></div>
                        <div class="flex overflow-x-auto border-b border-gray-200 hide-scrollbar bg-white shadow-sm z-10 print-hidden">
                            <button v-for="tab in ['Messaging Workspace', 'Broadcast History']" :key="tab" @click="setTab('Communication', tab)" :class="['px-4 py-3 text-sm font-medium whitespace-nowrap transition-colors border-b-2', tabs.Communication === tab ? 'border-blue-600 text-blue-600 bg-blue-50/50' : 'border-transparent text-gray-600 hover:bg-gray-50']">{{ tab }}</button>
                        </div>
                        <div class="p-6 flex-1 overflow-y-auto bg-gray-50/30">
                            <div v-show="tabs.Communication === 'Messaging Workspace'" class="bg-white rounded-lg shadow-sm border p-6 flex flex-col max-w-4xl mx-auto">
                              <h2 class="text-xl font-bold mb-6 border-b pb-4 flex items-center gap-2"><lucide-icon name="message-square" class="w-6 h-6 text-blue-600"></lucide-icon> Compose Broadcast</h2>
                              <form @submit.prevent="handleSend" class="space-y-6">
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                  <div class="space-y-4 border-r pr-6">
                                    <div><h3 class="font-bold text-sm text-gray-700 mb-2">1. Select Channel</h3><select v-model="channel" class="w-full p-2 border rounded"><option>SMS</option><option>WhatsApp</option></select></div>
                                    <div><h3 class="font-bold text-sm text-gray-700 mb-2">2. Target Audience</h3><select v-model="commForm.target" class="w-full p-2 border rounded"><option>All Parents</option><option>All Staff</option><option>Fee Defaulters</option></select></div>
                                    <div><h3 class="font-bold text-sm text-gray-700 mb-2 mt-4">3. Quick Templates</h3><select v-model="template" @change="applyTemplate" class="w-full p-2 border rounded text-sm"><option value="">-- Choose Template --</option><option value="Fee">Fee Reminder</option><option value="Holiday">Holiday Announcement</option><option value="Exam">Exam Schedule</option></select></div>
                                  </div>
                                  <div class="space-y-4">
                                    <div><label class="block text-sm font-bold mb-1">Subject</label><input required v-model="commForm.subject" class="w-full p-2 border rounded" placeholder="e.g. Holiday Notice" /></div>
                                    <div class="flex-1 flex flex-col"><label class="block text-sm font-bold mb-1">Message Body</label><textarea required v-model="commForm.body" class="w-full p-3 border rounded h-40 resize-none" placeholder="Type your message here..."></textarea></div>
                                  </div>
                                </div>
                                <button type="submit" class="w-full py-3 bg-blue-600 text-white rounded font-bold hover:bg-blue-700 flex justify-center gap-2"><lucide-icon name="send" class="w-5 h-5"></lucide-icon> Send Broadcast</button>
                              </form>
                            </div>
                            <div v-show="tabs.Communication === 'Broadcast History'" class="bg-white rounded-lg shadow-sm border p-6 flex flex-col">
                              <h2 class="text-xl font-bold mb-4 border-b pb-4">Broadcast History</h2>
                              <div class="space-y-4">
                                  <div v-for="msg in store.messages" :key="msg.id" class="p-4 border rounded-lg bg-gray-50"><div class="flex justify-between items-start mb-2"><div class="space-x-2"><span class="bg-blue-100 text-blue-800 text-xs font-bold px-2 py-1 rounded uppercase">{{ msg.channel }}</span><span class="bg-gray-200 text-gray-800 text-xs font-bold px-2 py-1 rounded uppercase">Target: {{ msg.target }}</span></div><span class="text-xs text-gray-500">{{ msg.date }}</span></div><h4 class="font-bold text-gray-800 mb-1">{{ msg.subject }}</h4><p class="text-sm text-gray-600">{{ msg.body }}</p></div>
                              </div>
                            </div>
                        </div>
                    </div>

                    <!-- 10. BIRTHDAYS -->
                    <div v-show="activeModule === 'Birthdays'" class="bg-white rounded-lg shadow-sm border border-gray-100 flex flex-col h-full overflow-hidden">
                        <div class="p-4 border-b border-gray-100 bg-gray-50/50 print-hidden flex justify-between items-center"><h2 class="text-xl font-bold text-gray-800">Birthdays</h2></div>
                        <div class="flex overflow-x-auto border-b border-gray-200 hide-scrollbar bg-white shadow-sm z-10 print-hidden">
                            <button v-for="tab in ['Upcoming Birthdays']" :key="tab" @click="setTab('Birthdays', tab)" :class="['px-4 py-3 text-sm font-medium whitespace-nowrap transition-colors border-b-2', tabs.Birthdays === tab ? 'border-blue-600 text-blue-600 bg-blue-50/50' : 'border-transparent text-gray-600 hover:bg-gray-50']">{{ tab }}</button>
                        </div>
                        <div class="p-6 flex-1 overflow-y-auto bg-gray-50/30">
                            <div v-show="tabs.Birthdays === 'Upcoming Birthdays'" class="bg-white rounded-lg shadow-sm border p-6">
                                <div class="flex items-center gap-3 mb-6 border-b pb-4"><lucide-icon name="cake" class="w-8 h-8 text-pink-500"></lucide-icon><h2 class="text-2xl font-bold">Upcoming Birthdays (Students & Staff)</h2></div>
                                <div class="space-y-3">
                                    <div v-for="p in upcomingBirthdays" :key="p.id" class="flex justify-between items-center p-4 border border-pink-100 bg-pink-50 rounded-lg shadow-sm">
                                        <div><div class="flex items-center gap-2"><h3 class="font-bold text-gray-800 text-lg">{{ p.name }}</h3><span :class="['text-[10px] px-2 py-0.5 rounded-full font-bold uppercase', p.entity==='Staff' ? 'bg-indigo-200 text-indigo-800' : 'bg-green-200 text-green-800']">{{ p.entity }}</span></div><p class="text-sm text-gray-600 font-medium">{{ p.class || p.role }} • DOB: <span class="text-pink-600 font-bold">{{ p.dob }}</span></p></div>
                                        <button class="bg-white px-4 py-2 rounded text-sm font-bold border border-pink-200 text-pink-600 shadow-sm hover:bg-pink-100">Send Wish</button>
                                    </div>
                                    <p v-if="upcomingBirthdays.length === 0" class="text-gray-500 py-10">No upcoming birthdays this month.</p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- 11. SCHOOL GROWTH -->
                    <div v-show="activeModule === 'School Growth'" class="bg-white rounded-lg shadow-sm border border-gray-100 flex flex-col h-full overflow-hidden">
                        <div class="p-4 border-b border-gray-100 bg-gray-50/50 print-hidden flex justify-between items-center"><h2 class="text-xl font-bold text-gray-800">School Growth & Analytics</h2></div>
                        <div class="flex overflow-x-auto border-b border-gray-200 hide-scrollbar bg-white shadow-sm z-10 print-hidden">
                            <button v-for="tab in ['Principal Summary', 'Forecasts', 'Trends & Alerts', 'Operational Health', 'Fee Recovery Board', 'Risk Watchlist', 'Class Insights']" :key="tab" @click="setTab('Growth', tab)" :class="['px-4 py-3 text-sm font-medium whitespace-nowrap transition-colors border-b-2', tabs.Growth === tab ? 'border-blue-600 text-blue-600 bg-blue-50/50' : 'border-transparent text-gray-600 hover:bg-gray-50']">{{ tab }}</button>
                        </div>
                        <div class="p-6 flex-1 overflow-y-auto bg-gray-50/30">
                            <div v-show="tabs.Growth === 'Principal Summary'">
                              <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
                                <div class="p-6 border border-indigo-100 rounded-xl bg-indigo-50/50 shadow-sm"><h3 class="text-sm font-bold text-indigo-800 uppercase mb-2">System Growth Score</h3><p class="text-4xl font-bold text-indigo-600">85/100</p></div>
                                <div class="p-6 border border-green-100 rounded-xl bg-green-50/50 shadow-sm"><h3 class="text-sm font-bold text-green-800 uppercase mb-2">Active Students</h3><p class="text-4xl font-bold text-green-600">{{ totalStudents }}</p></div>
                                <div class="p-6 border border-blue-100 rounded-xl bg-blue-50/50 shadow-sm"><h3 class="text-sm font-bold text-blue-800 uppercase mb-2">Total Collections</h3><p class="text-4xl font-bold text-blue-600">{{ store.transactions.length }}</p></div>
                              </div>
                              <div class="p-6 border border-gray-200 rounded-xl bg-white"><h3 class="font-bold text-gray-800 mb-4 text-lg">System Recommendations</h3><ul class="list-disc pl-5 text-gray-700 space-y-3 font-medium"><li>{{ defaulters }} student(s) with pending dues. Check Fee Recovery Board.</li><li>Check the Risk Watchlist for chronic absentees.</li></ul></div>
                            </div>

                            <div v-show="tabs.Growth === 'Forecasts'" class="bg-white p-6 border rounded-lg shadow-sm">
                              <h3 class="font-bold text-lg mb-4">Financial & Growth Projections</h3>
                              <div class="grid grid-cols-2 gap-6">
                                 <div class="p-4 border rounded"><h4 class="font-bold text-gray-700 mb-2 border-b pb-2">Next Month Projected Revenue</h4><p class="text-3xl font-black text-green-600">Rs {{ (totalStudents * 3000).toLocaleString() }}</p><p class="text-xs text-gray-500 mt-1">Based on active enrollment x average fee</p></div>
                                 <div class="p-4 border rounded"><h4 class="font-bold text-gray-700 mb-2 border-b pb-2">End of Year Enrollment Target</h4><p class="text-3xl font-black text-indigo-600">{{ totalStudents + 15 }}</p><p class="text-xs text-gray-500 mt-1">Based on current trajectory</p></div>
                              </div>
                            </div>

                            <div v-show="tabs.Growth === 'Trends & Alerts'" class="bg-white p-6 border rounded-lg shadow-sm">
                              <h3 class="font-bold text-lg mb-4 flex items-center gap-2"><lucide-icon name="activity" class="text-red-500 w-5 h-5"></lucide-icon> Critical System Alerts</h3>
                              <div class="space-y-3">
                                 <div class="p-4 bg-red-50 text-red-800 rounded font-medium border border-red-200">Alert: You have {{ defaulters }} active fee defaulters dragging down revenue.</div>
                                 <div class="p-4 bg-orange-50 text-orange-800 rounded font-medium border border-orange-200">Warning: Attendance marking is inconsistent for staff profiles.</div>
                              </div>
                            </div>

                            <div v-show="tabs.Growth === 'Operational Health'" class="bg-white p-6 border rounded-lg shadow-sm max-w-lg">
                               <h3 class="font-bold text-lg mb-4">Metric Checks</h3>
                               <div class="space-y-4">
                                 <div class="flex justify-between border-b pb-2"><span class="font-bold text-gray-600">Student to Staff Ratio</span><span class="font-bold text-blue-600">{{ Math.round(totalStudents / (store.staff.length||1)) }}:1</span></div>
                                 <div class="flex justify-between border-b pb-2"><span class="font-bold text-gray-600">Database Consistency</span><span class="font-bold text-green-600">100% Synced</span></div>
                               </div>
                            </div>

                            <div v-show="tabs.Growth === 'Fee Recovery Board'" class="bg-white border rounded-lg shadow-sm overflow-x-auto">
                              <table class="w-full text-left text-sm">
                                 <thead class="bg-gray-800 text-white uppercase text-xs"><tr><th class="p-3">Student</th><th class="p-3">Pending Dues</th><th class="p-3">Recovery Status</th><th class="p-3 text-right">Action</th></tr></thead>
                                 <tbody class="divide-y">
                                   <tr v-for="s in store.students.filter(x=>x.pending>0)" :key="s.id" class="hover:bg-gray-50">
                                     <td class="p-3 font-bold">{{ s.name }}</td><td class="p-3 font-bold text-red-600">Rs {{ s.pending }}</td>
                                     <td class="p-3"><select class="border p-1 rounded text-xs font-bold"><option>Stage 1: SMS Sent</option><option>Stage 2: Call Made</option><option>Stage 3: Final Warning</option></select></td>
                                     <td class="p-3 text-right"><button @click="alert('Activity Logged for Collection Tracking.')" class="bg-gray-800 hover:bg-black text-white px-3 py-1 rounded text-xs font-bold">Log Activity</button></td>
                                   </tr>
                                   <tr v-if="store.students.filter(x=>x.pending>0).length === 0"><td colspan="4" class="p-6 text-center text-gray-500">No pending recoveries!</td></tr>
                                 </tbody>
                              </table>
                            </div>

                            <div v-show="tabs.Growth === 'Risk Watchlist'" class="bg-white p-6 border rounded-lg shadow-sm text-center py-10">
                               <lucide-icon name="alert-triangle" class="mx-auto text-red-500 mb-4 w-12 h-12"></lucide-icon>
                               <h3 class="font-bold text-xl mb-2">Dropout Risk Watchlist</h3>
                               <p class="text-gray-500 text-sm max-w-md mx-auto">This engine tracks chronic absenteeism crossed with high fee defaults to flag students at high risk of dropping out.</p>
                               <div v-if="store.students.filter(s=>s.pending > 6000).length > 0" class="mt-6 text-left max-w-md mx-auto">
                                 <h4 class="font-bold text-red-800 mb-2">High Risk Flagged:</h4>
                                 <div v-for="s in store.students.filter(s=>s.pending > 6000)" class="p-3 bg-red-50 border border-red-200 rounded mb-2 font-bold">{{ s.name }} - High Dues (Rs {{ s.pending }})</div>
                               </div>
                               <p v-else class="text-green-600 font-bold mt-4">All students are currently low risk.</p>
                            </div>

                            <div v-show="tabs.Growth === 'Class Insights'" class="bg-white border rounded-lg shadow-sm overflow-hidden">
                              <div class="p-4 bg-gray-50 border-b"><h3 class="font-bold text-gray-800">Analytics by Class</h3></div>
                              <table class="w-full text-left text-sm">
                                 <thead class="bg-gray-800 text-white uppercase text-xs"><tr><th class="p-3">Class</th><th class="p-3 text-center">Total Strength</th><th class="p-3 text-right">Total Pending Dues</th><th class="p-3 text-center">Health Indicator</th></tr></thead>
                                 <tbody class="divide-y divide-gray-200">
                                   <tr v-for="c in store.schoolConfig.classes" :key="c" class="hover:bg-gray-50">
                                     <td class="p-3 font-bold text-gray-800">{{ c }}</td>
                                     <td class="p-3 text-center font-bold text-blue-600">{{ store.students.filter(s => s.class === c).length }}</td>
                                     <td class="p-3 text-right font-bold text-red-600">Rs {{ store.students.filter(s => s.class === c).reduce((acc, s) => acc + Number(s.pending), 0).toLocaleString() }}</td>
                                     <td class="p-3 text-center"><span :class="['px-2 py-1 rounded text-xs font-bold', (store.students.filter(s => s.class === c).reduce((acc, s) => acc + Number(s.pending), 0) < 10000 && store.students.filter(s => s.class === c).length > 0) ? 'bg-green-100 text-green-800' : 'bg-orange-100 text-orange-800']">{{ (store.students.filter(s => s.class === c).reduce((acc, s) => acc + Number(s.pending), 0) < 10000 && store.students.filter(s => s.class === c).length > 0) ? 'Healthy' : 'Needs Review' }}</span></td>
                                   </tr>
                                 </tbody>
                              </table>
                            </div>
                        </div>
                    </div>

                    <!-- 12. LEDGER -->
                    <div v-show="activeModule === 'Ledger'" class="bg-white rounded-lg shadow-sm border border-gray-100 flex flex-col h-full overflow-hidden">
                        <div class="p-4 border-b border-gray-100 bg-gray-50 flex justify-between items-center"><h2 class="text-xl font-bold">Auto-Synced Ledger (Double-Entry)</h2><span class="font-bold text-indigo-600 bg-indigo-50 px-3 py-1 rounded border border-indigo-200 shadow-sm">Closing Balance: Rs {{ ledgerBalance.toLocaleString() }}</span></div>
                        <div class="flex-1 overflow-auto p-4">
                          <table class="w-full text-left">
                            <thead class="bg-gray-800 text-white text-xs uppercase"><tr><th class="p-3">Date</th><th class="p-3">Source / Description</th><th class="p-3">Credit (In)</th><th class="p-3">Debit (Out)</th><th class="p-3 text-right">Running Balance</th></tr></thead>
                            <tbody class="divide-y divide-gray-200">
                              <tr v-for="entry in ledgerEntries" :key="entry.id" class="hover:bg-gray-50">
                                 <td class="p-3 text-sm text-gray-600">{{ entry.date }}</td><td class="p-3 font-medium text-gray-800">{{ entry.type === 'in' ? `Fee Payment - ${entry.studentName}` : entry.title }}</td>
                                 <td class="p-3 text-sm font-bold text-green-600">{{ entry.type === 'in' ? `+Rs ${entry.amount}` : '-' }}</td><td class="p-3 text-sm font-bold text-red-500">{{ entry.type === 'out' ? `-Rs ${entry.amount}` : '-' }}</td>
                                 <td :class="['p-3 text-sm text-right font-black', entry.runningBal >= 0 ? 'text-indigo-600' : 'text-orange-600']">Rs {{ entry.runningBal.toLocaleString() }}</td>
                              </tr>
                              <tr v-if="ledgerEntries.length === 0"><td colspan="5" class="p-10 text-center text-gray-400">No ledger entries exist.</td></tr>
                            </tbody>
                          </table>
                        </div>
                    </div>

                    <!-- 13. ADDITIONAL TOOLS -->
                    <div v-show="activeModule === 'Additional Tools'" class="bg-white rounded-lg shadow-sm border border-gray-100 flex flex-col h-full overflow-hidden">
                        <div class="p-4 border-b border-gray-100 bg-gray-50/50 print-hidden flex justify-between items-center"><h2 class="text-xl font-bold text-gray-800">Additional Tools</h2></div>
                        <div class="flex overflow-x-auto border-b border-gray-200 hide-scrollbar bg-white shadow-sm z-10 print-hidden">
                            <button v-for="tab in ['Data Extractor', 'Request a Feature', 'Our Services', 'Developer Info']" :key="tab" @click="setTab('Tools', tab)" :class="['px-4 py-3 text-sm font-medium whitespace-nowrap transition-colors border-b-2', tabs.Tools === tab ? 'border-blue-600 text-blue-600 bg-blue-50/50' : 'border-transparent text-gray-600 hover:bg-gray-50']">{{ tab }}</button>
                        </div>
                        <div class="p-6 flex-1 overflow-y-auto bg-gray-50/30">
                            <div v-show="tabs.Tools === 'Data Extractor'" class="space-y-6">
                                <div class="bg-white p-6 border rounded-lg shadow-sm print-hidden">
                                    <h3 class="font-bold text-lg mb-4">Export Engine</h3>
                                    <div class="flex gap-4 mb-6">
                                      <label v-for="(val, k) in cols" :key="k" class="flex items-center gap-2 text-sm font-medium text-gray-700 bg-gray-50 px-3 py-1.5 border rounded cursor-pointer hover:bg-gray-100">
                                        <input type="checkbox" v-model="cols[k]" class="rounded" /> <span class="uppercase">{{ k }}</span>
                                      </label>
                                    </div>
                                    <div class="flex gap-4">
                                       <button @click="handleExportStudentsCSV" class="px-6 py-2 bg-green-600 hover:bg-green-700 text-white rounded font-bold flex items-center gap-2"><lucide-icon name="download" class="w-4 h-4"></lucide-icon> Export Students</button>
                                       <button @click="handleExportStaffCSV" class="px-6 py-2 bg-indigo-600 hover:bg-indigo-700 text-white rounded font-bold flex items-center gap-2"><lucide-icon name="download" class="w-4 h-4"></lucide-icon> Export Staff</button>
                                       <button @click="printPage" class="px-6 py-2 bg-red-600 hover:bg-red-700 text-white rounded font-bold flex items-center gap-2"><lucide-icon name="printer" class="w-4 h-4"></lucide-icon> Print / Save PDF</button>
                                    </div>
                                </div>
                                <div class="border rounded-lg overflow-x-auto shadow-sm bg-white print-block">
                                   <table class="w-full text-left text-sm">
                                      <thead class="bg-gray-800 text-white uppercase text-xs"><tr>
                                        <th v-if="cols.id" class="p-3">Reg No</th>
                                        <th v-if="cols.name" class="p-3">Name</th>
                                        <th v-if="cols.fatherName" class="p-3">Father Name</th>
                                        <th v-if="cols.class" class="p-3">Class (Sec)</th>
                                        <th v-if="cols.gender" class="p-3">Gender</th>
                                        <th v-if="cols.dob" class="p-3">DOB</th>
                                        <th v-if="cols.bloodGroup" class="p-3">Blood Grp</th>
                                        <th v-if="cols.contact" class="p-3">Contact</th>
                                        <th v-if="cols.pending" class="p-3">Pending Fee</th>
                                      </tr></thead>
                                      <tbody class="divide-y divide-gray-200">
                                        <tr v-for="s in store.students" :key="s.id" class="hover:bg-gray-50">
                                            <td v-if="cols.id" class="p-3 font-medium text-gray-500">{{ s.id }}</td>
                                            <td v-if="cols.name" class="p-3 font-bold text-gray-800">{{ s.name }}</td>
                                            <td v-if="cols.fatherName" class="p-3 text-gray-600">{{ s.fatherName }}</td>
                                            <td v-if="cols.class" class="p-3">{{ s.class }} ({{ s.section }})</td>
                                            <td v-if="cols.gender" class="p-3">{{ s.gender }}</td>
                                            <td v-if="cols.dob" class="p-3">{{ s.dob }}</td>
                                            <td v-if="cols.bloodGroup" class="p-3">{{ s.bloodGroup }}</td>
                                            <td v-if="cols.contact" class="p-3">{{ s.contact }}</td>
                                            <td v-if="cols.pending" class="p-3 text-red-600 font-bold">Rs {{ s.pending }}</td>
                                        </tr>
                                      </tbody>
                                   </table>
                                </div>
                            </div>

                            <div v-show="tabs.Tools === 'Request a Feature' || tabs.Tools === 'Our Services' || tabs.Tools === 'Developer Info'" class="bg-[#0a192f] text-white p-10 rounded-lg shadow-sm text-center max-w-3xl mx-auto mt-10">
                              <lucide-icon name="database" class="mx-auto text-blue-400 mb-4 w-16 h-16"></lucide-icon>
                              <h3 class="font-bold text-3xl mb-4">{{ tabs.Tools }}</h3>
                              <p class="text-blue-200 text-lg leading-relaxed">Rana School Management System is a specialized Single File Vue architecture designed to handle large-scale in-memory state tracking for dynamic school administration on XAMPP/PHP.</p>
                              <div class="mt-8 pt-8 border-t border-blue-800">
                                 <button class="px-6 py-2 border border-blue-400 text-blue-400 hover:bg-blue-400 hover:text-white rounded font-bold transition-colors">Submit Inquiry</button>
                              </div>
                            </div>
                        </div>
                    </div>

                    <!-- 14. ID CARDS -->
                    <div v-show="activeModule === 'ID Cards'" class="bg-white rounded-lg shadow-sm border border-gray-100 h-full flex flex-col">
                      <div class="p-4 border-b border-gray-100 flex justify-between bg-gray-50 print-hidden items-center">
                        <div class="flex items-center gap-4">
                          <h2 class="text-xl font-bold">Student ID Cards</h2>
                          <select v-model="idCardClass" class="p-2 border rounded text-sm font-bold"><option value="">All Classes</option><option v-for="c in store.schoolConfig.classes" :value="c">{{ c }}</option></select>
                        </div>
                        <button @click="printPage" class="px-4 py-2 bg-gray-800 hover:bg-gray-900 text-white rounded-md text-sm flex items-center gap-2"><lucide-icon name="printer" class="w-4 h-4"></lucide-icon> Print Visible Cards</button>
                      </div>
                      <div class="p-6 grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8 overflow-y-auto print:p-0 print:grid-cols-3 print:gap-4">
                        <div v-for="s in displayedStudentsForID" :key="s.id" class="border-2 border-blue-900 rounded-xl overflow-hidden shadow-md flex flex-col h-[400px] print:h-[350px] bg-white relative">
                          <div class="bg-blue-900 text-white p-4 text-center">
                            <img v-if="store.schoolConfig.logo" :src="store.schoolConfig.logo" alt="Logo" class="h-8 mx-auto mb-2" />
                            <h3 class="font-black text-lg tracking-wider uppercase">{{ store.schoolConfig.name }}</h3>
                            <p class="text-[10px] opacity-80 uppercase tracking-widest">{{ store.schoolConfig.tagline || 'Excellence in Education' }}</p>
                          </div>
                          <div class="p-6 flex flex-col items-center flex-1 bg-white relative">
                            <div class="w-24 h-24 bg-gray-100 rounded-full border-4 border-white shadow-lg mb-2 flex items-center justify-center text-gray-300 absolute -top-12 z-10"><lucide-icon name="user" class="w-12 h-12"></lucide-icon></div>
                            <div class="mt-12 text-center w-full relative z-0">
                              <h2 class="text-xl font-black text-gray-800 uppercase">{{ s.name }}</h2>
                              <span class="inline-block bg-red-600 text-white text-[10px] px-2 py-0.5 rounded-full font-bold tracking-widest uppercase mb-3 mt-1">Student Identity Card</span>
                              <div class="grid grid-cols-2 text-left text-xs space-y-1 mt-2 border-t pt-3 border-gray-200 bg-gray-50/50 rounded p-2">
                                <div class="col-span-2 flex justify-between"><span class="text-gray-500 font-bold">REG NO:</span> <span class="font-bold text-gray-800">{{ s.id }}</span></div>
                                <div class="flex flex-col"><span class="text-gray-500 font-bold">CLASS</span> <span class="font-bold text-gray-800">{{ s.class }} ({{ s.section }})</span></div>
                                <div class="flex flex-col text-right"><span class="text-gray-500 font-bold">BLOOD GRP</span> <span class="font-bold text-red-600">{{ s.bloodGroup }}</span></div>
                              </div>
                            </div>
                          </div>
                          <div class="bg-blue-900 text-white p-2 text-center text-[9px] uppercase font-bold tracking-widest">{{ store.schoolConfig.address }} | Ph: {{ store.schoolConfig.contact }}</div>
                        </div>
                      </div>
                    </div>

                    <!-- 15. SYSTEM ADMIN -->
                    <div v-show="activeModule === 'System Admin'" class="bg-white rounded-lg shadow-sm border border-gray-100 flex flex-col h-full overflow-hidden">
                        <div class="p-4 border-b border-gray-100 bg-gray-50/50 print-hidden flex justify-between items-center"><h2 class="text-xl font-bold text-gray-800">System Administration</h2></div>
                        <div class="flex overflow-x-auto border-b border-gray-200 hide-scrollbar bg-white shadow-sm z-10 print-hidden">
                            <button v-for="tab in ['System Logs', 'Database Backup', 'Bulk Operations', 'Erase All Data', 'Old Data', 'Logout']" :key="tab" @click="setTab('Admin', tab)" :class="['px-4 py-3 text-sm font-medium whitespace-nowrap transition-colors border-b-2', tabs.Admin === tab ? 'border-blue-600 text-blue-600 bg-blue-50/50' : 'border-transparent text-gray-600 hover:bg-gray-50']">{{ tab }}</button>
                        </div>
                        <div class="p-6 flex-1 overflow-y-auto bg-gray-50/30">
                            <div v-show="tabs.Admin === 'System Logs'" class="bg-white border rounded-lg shadow-sm overflow-hidden">
                              <div class="p-4 bg-gray-50 border-b flex justify-between items-center"><h3 class="font-bold text-gray-800">Audit Trail (Read-Only)</h3></div>
                              <table class="w-full text-left text-sm">
                                 <thead class="bg-gray-800 text-white uppercase text-xs"><tr><th class="p-3">Log ID</th><th class="p-3">Timestamp</th><th class="p-3">Action Description</th></tr></thead>
                                 <tbody class="divide-y">
                                   <tr v-for="log in store.systemLogs" :key="log.id" class="hover:bg-gray-50"><td class="p-3 text-xs font-mono text-gray-500">{{ log.id }}</td><td class="p-3 font-medium">{{ log.time }}</td><td class="p-3 text-gray-800 font-bold">{{ log.text }}</td></tr>
                                 </tbody>
                              </table>
                            </div>
                            <div v-show="tabs.Admin === 'Database Backup'" class="bg-white p-6 border rounded-lg shadow-sm max-w-lg">
                               <h3 class="font-bold text-lg mb-4 border-b pb-2">Database Backup Manager</h3>
                               <button @click="downloadJSON(store, 'RanaSchool_FullBackup.json')" class="w-full p-5 text-left border-2 border-blue-200 hover:bg-blue-50 rounded-xl flex items-center justify-between group mb-4"><div><h3 class="font-bold text-blue-900 text-lg">Download Database (.JSON DUMP)</h3><p class="text-sm text-blue-600 mt-1">Export full session state</p></div><div class="bg-blue-100 p-3 rounded-full"><lucide-icon name="download" class="text-blue-600 w-6 h-6"></lucide-icon></div></button>
                            </div>
                            <div v-show="tabs.Admin === 'Bulk Operations'" class="bg-white p-6 border rounded-lg shadow-sm max-w-3xl">
                               <h3 class="font-bold text-lg mb-4 border-b pb-2">Execute Bulk Actions</h3>
                               <div class="space-y-4">
                                 <div class="flex justify-between items-center p-4 bg-gray-50 border rounded-lg">
                                   <div><h4 class="font-bold text-gray-800">Promote All Students</h4><p class="text-sm text-gray-600">Move all active students up by one grade level.</p></div>
                                   <button @click="promoteAllStudents" class="px-4 py-2 bg-indigo-600 text-white rounded font-bold">Run Promote</button>
                                 </div>
                                 <div class="flex justify-between items-center p-4 bg-gray-50 border rounded-lg">
                                   <div><h4 class="font-bold text-gray-800">Apply Late Fine to All Defaulters</h4><p class="text-sm text-gray-600">Adds Rs 100 late fine to everyone with pending dues.</p></div>
                                   <button @click="applyLateFine" class="px-4 py-2 bg-red-600 text-white rounded font-bold">Apply Fine</button>
                                 </div>
                               </div>
                            </div>
                            <div v-show="tabs.Admin === 'Erase All Data'" class="bg-white p-6 border border-red-200 rounded-lg shadow-sm max-w-lg text-center">
                               <lucide-icon name="shield-alert" class="mx-auto text-red-500 mb-4 w-12 h-12"></lucide-icon>
                               <h3 class="font-bold text-xl text-red-800 mb-2">Truncate Database</h3>
                               <p class="text-sm text-red-600 mb-6 font-medium">This will irreversibly drop data from students, staff, attendance, grades, and fee records from the active session.</p>
                               <button @click="handleFactoryReset" class="w-full py-3 bg-red-600 hover:bg-red-700 text-white rounded font-bold text-lg flex items-center justify-center gap-2"><lucide-icon name="trash-2" class="w-5 h-5"></lucide-icon> Delete Entire Database</button>
                            </div>
                            <div v-show="tabs.Admin === 'Old Data'" class="bg-white border rounded-lg shadow-sm overflow-hidden max-w-3xl">
                              <div class="p-4 bg-gray-50 border-b"><h3 class="font-bold text-gray-800">Past Academic Sessions Archive</h3></div>
                              <table class="w-full text-left text-sm">
                                 <thead class="bg-gray-800 text-white uppercase text-xs"><tr><th class="p-3">Session Year</th><th class="p-3">Total Students</th><th class="p-3 text-right">Action</th></tr></thead>
                                 <tbody class="divide-y">
                                   <tr class="hover:bg-gray-50"><td class="p-3 font-bold">2024 - 2025</td><td class="p-3">342</td><td class="p-3 text-right"><button class="text-blue-600 font-bold hover:underline">View Read-Only</button></td></tr>
                                   <tr class="hover:bg-gray-50"><td class="p-3 font-bold">2023 - 2024</td><td class="p-3">280</td><td class="p-3 text-right"><button class="text-blue-600 font-bold hover:underline">View Read-Only</button></td></tr>
                                 </tbody>
                              </table>
                            </div>
                            <div v-show="tabs.Admin === 'Logout'" class="bg-white p-10 border rounded-lg shadow-sm max-w-lg text-center mx-auto mt-10">
                               <lucide-icon name="log-out" class="mx-auto text-gray-400 mb-4 w-12 h-12"></lucide-icon>
                               <h3 class="font-bold text-xl mb-4">Securely Log Out</h3>
                               <button @click="confirmLogout" class="px-8 py-3 bg-gray-800 text-white rounded font-bold text-lg hover:bg-gray-900">Logout</button>
                            </div>
                        </div>
                    </div>

                </div>
            </main>
        </div>
    </div>
</div>

<script>
    const { createApp, ref, reactive, computed, watch, onMounted, nextTick } = Vue;

    const LucideIcon = {
        props: ['name'],
        template: `<span v-bind="$attrs" class="inline-flex items-center justify-center" v-html="svg"></span>`,
        computed: {
            svg() {
                if (window.lucide && window.lucide.icons[this.name]) {
                    return window.lucide.icons[this.name].toSvg({ width: '100%', height: '100%', class: 'stroke-current' });
                }
                return '';
            }
        }
    };

    const app = createApp({
        setup() {
            // AUTH STATE
            const isActivated = ref(<?php echo $is_activated ? 'true' : 'false'; ?>);
            const isLoggedIn = ref(<?php echo $is_logged_in ? 'true' : 'false'; ?>);
            const userRole = ref('<?php echo $_SESSION['role'] ?? ""; ?>');
            const authForm = reactive({ username: '', password: '', key: '' });

            const activeModule = ref('Dashboard');
            const sidebarOpen = ref(true);
            const today = new Date().toISOString().split('T')[0];
            const sysMsg = ref('');

            const tabs = reactive({
                Settings: 'Settings Overview',
                Admissions: 'Add Student',
                Fees: 'Collect Fee',
                Accounting: 'Reports',
                Attendance: 'Student Attendance',
                Exams: 'Date Sheet',
                Staff: 'Staff Directory',
                Communication: 'Messaging Workspace',
                Birthdays: 'Upcoming Birthdays',
                Growth: 'Principal Summary',
                Tools: 'Data Extractor',
                Admin: 'System Logs'
            });

            const setTab = (module, tab) => { tabs[module] = tab; };

            const store = reactive({
                schoolConfig: { name: 'Rana School', tagline: 'Excellence in Education', contact: '0300-1234567', address: 'Islamabad, Pakistan', logo: '', session: '2026-2027', classes: ['Grade 1', 'Grade 5', 'Grade 8'], subjects: ['Mathematics', 'English', 'Science'], sections: ['A', 'B', 'C'] },
                billingRules: { 'Grade 1': 2000, 'Grade 5': 3500, 'Grade 8': 4000 },
                families: [], students: [], staff: [],
                attendance: {}, staffAttendance: {}, calendarEvents: [{ date: '2026-06-01', title: 'Summer Vacations Begin', id: 1 }],
                transactions: [], expenses: [], inventory: [{ id: 1, item: 'School Badge', qty: 150, price: 50 }],
                exams: [], grades: {}, messages: [], systemLogs: []
            });

            const admForm = reactive({ firstName: '', lastName: '', fatherName: '', class: 'Grade 1', section: 'A', contact: '', emergencyContact: '', pending: 0, gender: 'Male', dob: '', bloodGroup: 'O+', rollNo: '', admissionDate: today, familyId: '' });
            const feeForm = reactive({ studentId: '', receiving: '', extraTitle: '', extraAmount: '' });
            const famFeeForm = reactive({ contact: '', receiving: '' });
            const staffForm = reactive({ name: '', role: 'Teacher', department: '', contact: '', cnic: '', address: '', salary: '', joiningDate: today, dob: '' });
            const examForm = reactive({ subject: 'Mathematics', class: 'Grade 1', date: '' });
            const expForm = reactive({ title: '', amount: '', date: today });
            const commForm = reactive({ target: 'All Parents', subject: '', body: '' });
            const invForm = reactive({ item: '', qty: '', price: '' });
            const newEvent = reactive({ date: '', title: '' });
            const cols = reactive({ id: true, name: true, fatherName: true, class: true, gender: true, dob: true, bloodGroup: true, contact: true, pending: true });

            const modals = reactive({ viewStudent: null, editStudent: null, promoteStudent: null, promoteTo: '' });
            const selectedStaff = ref(null);
            
            const voucherStudentId = ref('');
            const certStudent = ref('');
            const csvText = ref('');
            const idCardClass = ref('');
            
            const attendanceDate = ref(today);
            const attendanceClass = ref('Grade 1');
            const localStatus = reactive({});
            const localStaffStatus = reactive({});
            const activeExamId = ref('');
            const localGrades = reactive({});
            
            const channel = ref('SMS');
            const template = ref('');
            
            const genClass = ref('Grade 1');
            const genAmount = ref('');
            const genSuccess = ref('');

            const updateIcons = () => { /* Natively handled */ };

            const loadState = async () => {
                try {
                    const res = await fetch('?api=1&action=load');
                    const data = await res.json();
                    if (data && data.status !== 'empty') {
                        Object.assign(store, data);
                    } else {
                        const initFam = [
                          { id: 'FAM-1001', guardianName: 'Hassan Raza', primaryContact: '03001112233', address: 'Block A, LHR' },
                          { id: 'FAM-1002', guardianName: 'Tariq Khan', primaryContact: '03223334455', address: 'Block B, LHR' }
                        ];
                        store.families.push(...initFam);
                        store.students.push(
                          { id: 'RS-2026-0001', familyId: 'FAM-1001', name: 'Ali Raza', fatherName: 'Hassan Raza', class: 'Grade 1', section: 'A', rollNo: '101', contact: '03001112233', pending: 4750, dob: '2018-05-14', gender: 'Male', bloodGroup: 'O+' },
                          { id: 'RS-2026-0002', familyId: 'FAM-1001', name: 'Ayesha Raza', fatherName: 'Hassan Raza', class: 'Grade 5', section: 'A', rollNo: '501', contact: '03001112233', pending: 7500, dob: '2014-08-22', gender: 'Female', bloodGroup: 'A+' }
                        );
                        store.staff.push({ id: 'STF-001', name: 'Ahmed Ali', role: 'Teacher', department: 'Science', contact: '03001234567', cnic: '35202-1111111-1', address: 'Block A, LHR', salary: 45000, joiningDate: '2022-03-15', dob: '1985-04-12' });
                        store.systemLogs.push({ id: Date.now(), text: "System Booted & DB Loaded", time: new Date().toLocaleString() });
                    }
                } catch(e) { console.error("DB Load failed", e); }
            };

            // AUTO SAVE
            watch(store, async () => { 
                if(isLoggedIn.value) {
                    await fetch('?api=1', { method: 'POST', body: JSON.stringify(store) }); 
                }
            }, { deep: true });

            onMounted(() => { if(isLoggedIn.value) loadState(); });

            // AUTH METHODS
            const handleActivation = async () => {
                const res = await fetch('?activate_api=1', { method: 'POST', body: JSON.stringify({ key: authForm.key }) });
                if (res.ok) { isActivated.value = true; alert("Activated!"); }
                else alert("Invalid Key");
            };

            const handleLogin = async () => {
                const res = await fetch('?login_api=1', { method: 'POST', body: JSON.stringify({ username: authForm.username, password: authForm.password }) });
                if (res.ok) { 
                    const data = await res.json();
                    isLoggedIn.value = true;
                    userRole.value = data.role;
                    loadState();
                } else alert("Invalid Login");
            };

            const confirmLogout = () => { if(confirm("Log out?")) window.location.href = '?logout=1'; };

            // Computed Helpers
            const totalStudents = computed(() => store.students.length);
            const pendingFees = computed(() => store.students.reduce((sum, s) => sum + Number(s.pending), 0));
            const collectedThisMonth = computed(() => store.transactions.reduce((sum, t) => sum + Number(t.amount), 0));
            const totalExpenses = computed(() => store.expenses.reduce((sum, e) => sum + Number(e.amount), 0));
            const defaulters = computed(() => store.students.filter(s => s.pending > 0).length);
            
            const todaysAttendance = computed(() => store.attendance[today] || {});
            const presentTodayCount = computed(() => Object.values(todaysAttendance.value).filter(s => s === 'present').length);
            const attendancePending = computed(() => totalStudents.value - Object.keys(todaysAttendance.value).length);
            const presentPercentage = computed(() => Object.keys(todaysAttendance.value).length > 0 ? Math.round((presentTodayCount.value / Object.keys(todaysAttendance.value).length) * 100) : 0);

            const familyGroupings = computed(() => {
                const fams = {};
                store.students.forEach(s => {
                    if(!fams[s.contact]) fams[s.contact] = { contact: s.contact, guardianName: s.fatherName, students: [], totalPending: 0 };
                    fams[s.contact].students.push(s);
                    fams[s.contact].totalPending += Number(s.pending);
                });
                return fams;
            });

            const selectedFeeStudent = computed(() => store.students.find(s => s.id === feeForm.studentId));
            
            const ledgerEntries = computed(() => {
                let bal = 0;
                return [...store.transactions.map(t => ({...t, type:'in'})), ...store.expenses.map(e => ({...e, type:'out'}))]
                    .sort((a,b) => new Date(a.date) - new Date(b.date))
                    .map(entry => { bal += entry.type === 'in' ? entry.amount : -entry.amount; return { ...entry, runningBal: bal }; })
                    .reverse();
            });
            const ledgerBalance = computed(() => ledgerEntries.value.length > 0 ? ledgerEntries.value[0].runningBal : 0);

            const activeExam = computed(() => store.exams.find(e => e.id === activeExamId.value));
            const studentsInExamClass = computed(() => activeExam.value ? store.students.filter(s => s.class === activeExam.value.class) : []);
            const studentTotals = computed(() => {
                const totals = {};
                store.students.forEach(s => totals[s.id] = { ...s, totalMarks: 0, examsTaken: 0 });
                Object.values(store.grades).forEach(examGrades => {
                    Object.entries(examGrades).forEach(([sId, marks]) => { if(totals[sId]) { totals[sId].totalMarks += Number(marks); totals[sId].examsTaken++; } });
                });
                return Object.values(totals).filter(st => st.examsTaken > 0).sort((a,b) => b.totalMarks - a.totalMarks);
            });

            const displayedStudentsForID = computed(() => idCardClass.value ? store.students.filter(s => s.class === idCardClass.value) : store.students);

            const upcomingBirthdays = computed(() => {
                const curMonth = new Date().getMonth() + 1;
                return [...store.students.map(s=>({...s, entity:'Student'})), ...store.staff.map(s=>({...s, entity:'Staff'}))]
                    .filter(p => { if(!p.dob) return false; const m = parseInt(p.dob.split('-')[1]); return m === curMonth || m === (curMonth % 12) + 1; })
                    .sort((a,b) => new Date(a.dob) - new Date(b.dob));
            });

            const filteredModules = computed(() => {
                const list = [
                  { name: 'Dashboard', icon: 'layout-dashboard' }, { name: 'Admissions & Families', icon: 'user-plus' },
                  { name: 'Attendance', icon: 'calendar-check' }, { name: 'Fee Management', icon: 'credit-card' },
                  { name: 'Settings', icon: 'settings' }, { name: 'Communication', icon: 'message-square' },
                  { name: 'Staff & Staff Directory', icon: 'user-check' }, { name: 'Exam Management', icon: 'file-spreadsheet' }, 
                  { name: 'Accounting & Ledger', icon: 'calculator' }, { name: 'School Growth', icon: 'trending-up' },
                  { name: 'ID Cards', icon: 'id-card' }, { name: 'Birthdays', icon: 'cake' },
                  { name: 'Ledger', icon: 'book-open' }, { name: 'Additional Tools', icon: 'more-horizontal' }, 
                  { name: 'System Admin', icon: 'database' }
                ];
                if(userRole.value === 'Admin') return list.filter(m => m.name !== 'System Admin');
                return list;
            });

            watch([attendanceClass, attendanceDate], () => {
                const classStudents = store.students.filter(s => s.class === attendanceClass.value);
                const dayData = store.attendance[attendanceDate.value] || {};
                classStudents.forEach(s => { localStatus[s.id] = dayData[s.id] || 'present'; });
                const dayStaffData = store.staffAttendance[attendanceDate.value] || {};
                store.staff.forEach(s => { localStaffStatus[s.id] = dayStaffData[s.id] || 'present'; });
            }, { immediate: true });

            watch(activeExamId, (val) => {
                const existing = store.grades[val] || {};
                for(let key in localGrades) delete localGrades[key];
                Object.assign(localGrades, existing);
            });

            // Original Core Methods
            const addSystemLog = (txt) => store.systemLogs.unshift({ id: Date.now(), text: txt, time: new Date().toLocaleString() });
            const triggerSuccess = (msg) => { sysMsg.value = msg; setTimeout(() => sysMsg.value = '', 3000); };

            const submitStudent = () => {
                const newId = `RS-${new Date().getFullYear()}-${String(store.students.length + 1).padStart(4, '0')}`;
                let finalFamilyId = admForm.familyId;
                if (!finalFamilyId) {
                   const existingFam = store.families.find(f => f.primaryContact === admForm.contact);
                   if (existingFam) finalFamilyId = existingFam.id;
                   else {
                     finalFamilyId = `FAM-${Date.now()}`;
                     store.families.push({ id: finalFamilyId, guardianName: admForm.fatherName, primaryContact: admForm.contact, address: 'Pending' });
                   }
                }
                store.students.push({ id: newId, familyId: finalFamilyId, name: `${admForm.firstName} ${admForm.lastName}`, fatherName: admForm.fatherName, class: admForm.class, section: admForm.section, contact: admForm.contact, pending: Number(admForm.pending), gender: admForm.gender, dob: admForm.dob, bloodGroup: admForm.bloodGroup });
                addSystemLog(`Admitted: ${admForm.firstName}`); triggerSuccess("Student Enrolled!"); tabs.Admissions = 'All Students (View, Edit, Promote, Portal)';
            };

            const processImport = () => {
                if(!csvText.value) return;
                const lines = csvText.value.split('\n');
                let imported = [];
                lines.forEach((line, idx) => {
                    const parts = line.split(',');
                    if(parts.length >= 2) {
                        imported.push({ id: `RS-IMP-${Date.now()}-${idx}`, familyId: 'FAM-IMPORT', name: parts[0].trim(), fatherName: 'Unknown', class: parts[1].trim(), section: 'A', gender: parts[2]?.trim() || 'Male', dob: parts[3]?.trim() || '', contact: parts[4]?.trim() || '', emergencyContact: '', pending: 0, admissionDate: today, bloodGroup: 'Unknown' });
                    }
                });
                store.students.push(...imported);
                alert(`Successfully imported ${imported.length} students!`);
                csvText.value = '';
            };

            const deleteStudent = (id) => {
                if(confirm("Deactivate student?")) { store.students = store.students.filter(s => s.id !== id); addSystemLog(`Deactivated: ${id}`); }
            };

            const updateStudent = () => {
                const idx = store.students.findIndex(s => s.id === modals.editStudent.id);
                if(idx !== -1) store.students[idx] = modals.editStudent;
                modals.editStudent = null; triggerSuccess("Updated");
            };

            const executePromote = () => {
                const idx = store.students.findIndex(s => s.id === modals.promoteStudent.id);
                if(idx !== -1) store.students[idx].class = modals.promoteTo;
                modals.promoteStudent = null; triggerSuccess("Promoted");
            };

            const promoteAllStudents = () => {
                store.students.forEach(s => {
                    const currentIndex = store.schoolConfig.classes.indexOf(s.class);
                    if(currentIndex >= 0 && currentIndex < store.schoolConfig.classes.length - 1) s.class = store.schoolConfig.classes[currentIndex + 1];
                });
                alert('All students promoted!');
            };

            const applyLateFine = () => {
                store.students.forEach(s => { if(s.pending > 0) s.pending += 100; });
                alert('Late fine applied!');
            };

            const processFee = () => {
                let dues = selectedFeeStudent.value.pending + (Number(feeForm.extraAmount)||0);
                const rcv = Number(feeForm.receiving);
                store.transactions.unshift({ id: Date.now().toString(), date: today, studentId: selectedFeeStudent.value.id, studentName: selectedFeeStudent.value.name, amount: rcv, type: 'in' });
                const idx = store.students.findIndex(s => s.id === selectedFeeStudent.value.id);
                store.students[idx].pending = Math.max(0, dues - rcv);
                feeForm.receiving = ''; feeForm.extraTitle = ''; feeForm.extraAmount = ''; triggerSuccess("Saved to Ledger");
            };

            const processFamilyFee = () => {
                let rem = Number(famFeeForm.receiving);
                familyGroupings.value[famFeeForm.contact].students.forEach(fs => {
                    if(rem > 0 && fs.pending > 0) {
                        const pay = Math.min(fs.pending, rem); rem -= pay;
                        store.transactions.unshift({ id: Date.now()+Math.random(), date: today, studentId: fs.id, studentName: fs.name, amount: pay, type: 'in' });
                        const idx = store.students.findIndex(s => s.id === fs.id); store.students[idx].pending -= pay;
                    }
                });
                famFeeForm.receiving = ''; alert("Distributed");
            };
            
            const handleAutoGenerate = () => {
                store.students.forEach(s => {
                    const defaultFee = store.billingRules[s.class];
                    if(defaultFee) s.pending += Number(defaultFee);
                });
                triggerSuccess("Applied default billing rules!");
            };

            const markStudentAttendance = () => {
                if(!store.attendance[attendanceDate.value]) store.attendance[attendanceDate.value] = {};
                store.students.filter(s => s.class === attendanceClass.value).forEach(s => {
                    store.attendance[attendanceDate.value][s.id] = localStatus[s.id];
                });
                alert(`Saved for ${attendanceClass.value}`);
            };

            const markStaffAttendance = () => {
                if(!store.staffAttendance[attendanceDate.value]) store.staffAttendance[attendanceDate.value] = {};
                store.staff.forEach(s => { store.staffAttendance[attendanceDate.value][s.id] = localStaffStatus[s.id]; });
                triggerSuccess(`Staff attendance saved`);
            };

            const handleAddStaff = () => {
                const newId = `STF-${String(store.staff.length + 1).padStart(3, '0')}`;
                store.staff.push({ ...staffForm, id: newId, salary: Number(staffForm.salary) });
                Object.assign(staffForm, { name: '', role: 'Teacher', department: '', contact: '', cnic: '', address: '', salary: '', joiningDate: today, dob: '' });
                tabs.Staff = 'Staff Directory';
            };

            const handleAddExam = () => { store.exams.push({ ...examForm, id: Date.now().toString() }); triggerSuccess("Exam Added"); };
            const handleSaveGrades = () => { store.grades[activeExamId.value] = { ...localGrades }; triggerSuccess("Grades Saved!"); };
            const handleAddExpense = () => { store.expenses.unshift({ ...expForm, id: Date.now(), amount: Number(expForm.amount), type: 'out' }); triggerSuccess("Expense Added"); };
            const handleAddInventory = () => {
                store.inventory.push({ ...invForm, id: Date.now(), qty: Number(invForm.qty), price: Number(invForm.price) });
                invForm.item = ''; invForm.qty = ''; invForm.price = ''; triggerSuccess('Added');
            };
            
            const handleAddEvent = () => {
                store.calendarEvents.push({ ...newEvent, id: Date.now() });
                store.calendarEvents.sort((a,b) => new Date(a.date) - new Date(b.date));
                newEvent.date = ''; newEvent.title = ''; triggerSuccess('Event Added');
            };

            const handleSend = () => { store.messages.unshift({ id: Date.now(), date: new Date().toLocaleString(), channel: channel.value, target: commForm.target, subject: commForm.subject, body: commForm.body }); triggerSuccess("Sent"); };
            const applyTemplate = (e) => {
                if(e.target.value === 'Fee') { commForm.subject = 'Fee Reminder'; commForm.body = 'Dear Parent, fee is pending.'; }
                if(e.target.value === 'Holiday') { commForm.subject = 'Holiday Announcement'; commForm.body = 'Dear Parents, tomorrow is a public holiday.'; }
                if(e.target.value === 'Exam') { commForm.subject = 'Exam Schedule'; commForm.body = 'Dear Students & Parents, exams begin next Monday.'; }
            };

            const handleFactoryReset = () => {
                const conf = window.prompt("Type 'ERASE ALL' to confirm:");
                if(conf === 'ERASE ALL') {
                    store.students = []; store.staff = []; store.attendance = {}; store.transactions = []; store.expenses = []; store.exams = []; store.grades = {}; store.messages = []; store.systemLogs = []; store.families = [];
                    alert("Database Truncated");
                }
            };

            const downloadJSON = (data, filename) => {
                const blob = new Blob([JSON.stringify(data, null, 2)], { type: 'application/json' });
                const url = window.URL.createObjectURL(blob);
                const a = document.createElement('a'); a.href = url; a.download = filename; a.click();
            };

            const handleExportStudentsCSV = () => {
                const headers = "Reg No,Name,Father Name,Class,Gender,DOB,Blood Grp,Contact,Pending Fee";
                const rows = store.students.map(s => `"${s.id}","${s.name}","${s.fatherName}","${s.class} (${s.section})","${s.gender}","${s.dob}","${s.bloodGroup}","${s.contact}","Rs ${s.pending}"`).join('\n');
                const blob = new Blob([`${headers}\n${rows}`], { type: 'text/csv' });
                const url = window.URL.createObjectURL(blob);
                const a = document.createElement('a'); a.href = url; a.download = 'Students.csv'; a.click();
            };

            const printPage = () => window.print();

            return {
                isActivated, isLoggedIn, userRole, authForm, handleActivation, handleLogin, confirmLogout, filteredModules,
                activeModule, sidebarOpen, today, tabs, setTab, store, admForm, feeForm, famFeeForm, voucherStudentId, certStudent, csvText, modals, attendanceDate, attendanceClass, localStatus, localStaffStatus, activeExamId, localGrades, examForm, expForm, commForm, channel, template, sysMsg, idCardClass, staffForm, selectedStaff, invForm, newEvent, cols, genClass, genAmount, genSuccess,
                totalStudents, pendingFees, collectedThisMonth, totalExpenses, defaulters, attendancePending, presentTodayCount, presentPercentage, familyGroupings, selectedFeeStudent, ledgerEntries, ledgerBalance, activeExam, studentsInExamClass, studentTotals, displayedStudentsForID, upcomingBirthdays,
                submitStudent, processImport, deleteStudent, updateStudent, executePromote, promoteAllStudents, applyLateFine, processFee, processFamilyFee, handleAutoGenerate, markStudentAttendance, markStaffAttendance, handleAddEvent, handleAddStaff, handleAddExam, handleSaveGrades, handleAddExpense, handleAddInventory, handleSend, applyTemplate, handleFactoryReset, updateIcons, downloadJSON, handleExportStudentsCSV, printPage
            };
        }
    });

    app.component('lucide-icon', LucideIcon);
    app.mount('#app');
</script>
</body>
</html>