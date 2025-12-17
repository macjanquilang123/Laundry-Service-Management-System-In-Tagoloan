<?php
// FILE: manage_account.php
require_once "auth.php"; 
check_authentication(); 

date_default_timezone_set('Asia/Manila');

// Kunin ang user details
$userName = $_SESSION['user_name'] ?? 'Admin';
$userRole = $_SESSION['user_role'] ?? 'Administrator';
$avatarName = urlencode($userName);

// Dito ilalagay ang PHP logic para sa pag-update ng account
// Hal. if ($_SERVER['REQUEST_METHOD'] == 'POST') { handle_account_update(); }
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Account - Thirdy's Labada</title>
    <link rel="icon" type="image/png" href="images/washing_machine.png">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap');
        body { font-family: 'Poppins', sans-serif; }
        /* Paggamit ng Yellow/Gold accent color */
        :root { --color-primary: #007BFF; --color-accent: #FFD700; /* Yellow/Gold */ }
        .bg-primary { background-color: var(--color-primary); }
        .text-primary { color: var(--color-primary); }
        .text-accent { color: var(--color-accent); }
    </style>
</head>
<body class="bg-gray-100 text-slate-800 antialiased">

    <div class="flex h-screen overflow-hidden">
        
        <aside class="w-64 bg-primary text-white border-r border-gray-700 hidden md:flex flex-col justify-between shadow-xl">
            <div>
                <div class="h-20 flex items-center px-8 border-b border-blue-700">
                    <div class="flex items-center gap-2 text-white">
                        <div class="w-10 h-10 rounded-full bg-white text-primary flex items-center justify-center font-bold text-lg border-2 border-accent">TL</div>
                        <div><h1 class="font-black text-2xl tracking-tight leading-none text-accent">Thirdy's Labada</h1></div>
                    </div>
                </div>
                <nav class="mt-6 px-4 space-y-1">
                    <a href="dashboard.php" class="flex items-center gap-3 px-4 py-3 text-blue-100 hover:bg-blue-700 rounded-xl font-medium transition"><i class="fa-solid fa-chart-pie w-5"></i> Dashboard</a>
                    <a href="customers.php" class="flex items-center gap-3 px-4 py-3 text-blue-100 hover:bg-blue-700 rounded-xl font-medium transition"><i class="fa-solid fa-users w-5"></i> Customers</a>
                    <a href="orders.php" class="flex items-center gap-3 px-4 py-3 text-blue-100 hover:bg-blue-700 rounded-xl font-medium transition"><i class="fa-solid fa-basket-shopping w-5"></i> Laundry Orders</a>
                    <a href="payments.php" class="flex items-center gap-3 px-4 py-3 text-blue-100 hover:bg-blue-700 rounded-xl font-medium transition"><i class="fa-solid fa-credit-card w-5"></i> Payments</a>
                    <a href="inventory.php" class="flex items-center gap-3 px-4 py-3 text-blue-100 hover:bg-blue-700 rounded-xl font-medium transition"><i class="fa-solid fa-boxes-stacked w-5"></i> Inventory</a>
                    <a href="reports.php" class="flex items-center gap-3 px-4 py-3 text-blue-100 hover:bg-blue-700 rounded-xl font-medium transition"><i class="fa-solid fa-chart-line w-5"></i> Reports</a>
                    <a href="settings.php" class="flex items-center gap-3 px-4 py-3 bg-blue-800 text-white rounded-xl font-medium shadow-inner transition"><i class="fa-solid fa-gear w-5"></i> Settings</a>
                </nav>
            </div>
            <div class="p-4 border-t border-blue-700"><p class="text-xs text-center text-blue-300">© 2025 Thirdy's Labada Management</p></div>
        </aside>

        <main class="flex-1 flex flex-col h-full overflow-hidden">
            <header class="h-20 bg-white border-b border-gray-200 flex items-center justify-between px-8 shadow-sm">
                <h2 class="text-2xl font-bold text-gray-800">Manage Account</h2>
                
                 <div class="flex items-center gap-3">
                    <div class="relative pl-6 border-l border-gray-200">
                        <div id="profileToggle" class="flex items-center gap-3 cursor-pointer hover:opacity-80 transition" aria-haspopup="true" aria-expanded="false">
                            <div class="text-right hidden sm:block">
                                <p class="text-sm font-bold text-gray-800"><?php echo htmlspecialchars($userName); ?></p>
                                <p class="text-xs text-gray-500"><?php echo htmlspecialchars($userRole); ?></p>
                            </div>
                            <img src="https://ui-avatars.com/api/?name=<?php echo $avatarName; ?>&background=007BFF&color=fff" alt="Profile" class="w-10 h-10 rounded-full border-2 border-white shadow-sm cursor-pointer hover:shadow-md transition hover:scale-105">
                        </div>
                        
                        <div id="profileDropdown" class="absolute right-0 mt-3 w-48 bg-white rounded-xl shadow-2xl border border-gray-100 z-20 opacity-0 invisible transition-all duration-200 transform translate-y-1 origin-top-right scale-95" role="menu" aria-orientation="vertical" aria-labelledby="profileToggle" tabindex="-1">
                            <div class="p-3 border-b border-gray-50">
                                <p class="text-sm font-semibold text-gray-800"><?php echo htmlspecialchars($userName); ?></p>
                                <p class="text-xs text-gray-500"><?php echo htmlspecialchars($userRole); ?></p>
                            </div>
                            <a href="settings.php" class="flex items-center gap-2 px-3 py-2 text-sm text-gray-600 hover:bg-gray-50 transition" role="menuitem" tabindex="-1">
                                <i class="fa-solid fa-user-gear w-4"></i> Profile Settings
                            </a>
                            <div class="border-t border-gray-100"></div>
                            <a href="logout.php" class="flex items-center gap-2 px-3 py-2 text-sm text-red-500 hover:bg-red-50 transition rounded-b-xl font-medium" role="menuitem" tabindex="-1">
                                <i class="fa-solid fa-right-from-bracket w-4"></i> Logout
                            </a>
                        </div>
                    </div>
                </div>
                </header>

            <div class="flex-1 overflow-y-auto p-8">
                <div class="max-w-2xl mx-auto bg-white p-8 rounded-xl shadow-lg border border-gray-100">
                    <h3 class="text-xl font-bold text-gray-800 mb-6">Update Profile & Security</h3>
                    
                    <form action="manage_account.php" method="POST" class="space-y-4">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label for="username" class="block text-sm font-medium text-gray-700">Username</label>
                                <input type="text" id="username" name="username" value="<?php echo htmlspecialchars($userName); ?>" class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm p-2.5 focus:border-primary focus:ring-primary">
                            </div>
                            <div>
                                <label for="role" class="block text-sm font-medium text-gray-700">Role</label>
                                <input type="text" id="role" name="role" value="<?php echo htmlspecialchars($userRole); ?>" disabled class="mt-1 block w-full bg-gray-100 border border-gray-300 rounded-md shadow-sm p-2.5">
                            </div>
                        </div>
                        
                        <div class="pt-4 border-t mt-4">
                            <h4 class="text-lg font-semibold text-gray-800 mb-3">Change Password</h4>
                            <div>
                                <label for="new_password" class="block text-sm font-medium text-gray-700">New Password</label>
                                <input type="password" id="new_password" name="new_password" class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm p-2.5 focus:border-primary focus:ring-primary">
                            </div>
                            <div>
                                <label for="confirm_password" class="block text-sm font-medium text-gray-700 mt-3">Confirm New Password</label>
                                <input type="password" id="confirm_password" name="confirm_password" class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm p-2.5 focus:border-primary focus:ring-primary">
                            </div>
                        </div>

                        <div class="pt-6">
                            <button type="submit" class="w-full bg-primary text-white py-2.5 px-4 border border-transparent rounded-xl shadow-sm text-sm font-medium hover:bg-blue-600 transition">
                                <i class="fa-solid fa-floppy-disk mr-2"></i> Save Changes
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </main>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const profileToggle = document.getElementById('profileToggle');
            const profileDropdown = document.getElementById('profileDropdown');

            if (profileToggle && profileDropdown) {
                profileToggle.addEventListener('click', function () {
                    const isExpanded = profileToggle.getAttribute('aria-expanded') === 'true';
                    
                    if (isExpanded) {
                        // Close dropdown
                        profileDropdown.classList.add('opacity-0', 'invisible', 'scale-95', 'translate-y-1');
                        profileDropdown.classList.remove('opacity-100', 'visible', 'scale-100', 'translate-y-0');
                        profileToggle.setAttribute('aria-expanded', 'false');
                    } else {
                        // Open dropdown
                        profileDropdown.classList.remove('opacity-0', 'invisible', 'scale-95', 'translate-y-1');
                        profileDropdown.classList.add('opacity-100', 'visible', 'scale-100', 'translate-y-0');
                        profileToggle.setAttribute('aria-expanded', 'true');
                        profileDropdown.focus(); 
                    }
                });

                // Close dropdown if user clicks outside
                document.addEventListener('click', function (event) {
                    if (!profileToggle.contains(event.target) && !profileDropdown.contains(event.target)) {
                        profileDropdown.classList.add('opacity-0', 'invisible', 'scale-95', 'translate-y-1');
                        profileDropdown.classList.remove('opacity-100', 'visible', 'scale-100', 'translate-y-0');
                        profileToggle.setAttribute('aria-expanded', 'false');
                    }
                });

                // Close dropdown on Escape key
                profileDropdown.addEventListener('keydown', function (event) {
                    if (event.key === 'Escape') {
                        profileDropdown.classList.add('opacity-0', 'invisible', 'scale-95', 'translate-y-1');
                        profileDropdown.classList.remove('opacity-100', 'visible', 'scale-100', 'translate-y-0');
                        profileToggle.setAttribute('aria-expanded', 'false');
                        profileToggle.focus();
                    }
                });
            }
        });
    </script>
</body>
</html>