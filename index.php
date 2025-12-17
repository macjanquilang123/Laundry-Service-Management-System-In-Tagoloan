<!DOCTYPE html>
<html lang="en" class="scroll-smooth"> 
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Thirdy's Labada - Laundry Service Management System</title>
    
    <link rel="icon" type="image/png" href="images/washing_machine.png">

    <script src="https://cdn.tailwindcss.com"></script>
    
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap');
        body { font-family: 'Poppins', sans-serif; }
        
        /* Custom Colors based on "Thirdy's Labada" Logo */
        :root {
            --color-primary: #007BFF;   /* Bright Blue - Main Brand Color */
            --color-accent: #FFD700;    /* Bright Yellow - Highlights */
        }
        
        .text-brand { color: var(--color-primary); } 
        .bg-brand { background-color: var(--color-primary); }
        .border-brand { border-color: var(--color-primary); }
        .hover-bg-brand:hover { background-color: #0056b3; } /* Darker Primary Blue */
        .text-accent { color: var(--color-accent); }
        
        /* Soft Shadows */
        .card-shadow { box-shadow: 0 10px 40px -10px rgba(0, 123, 255, 0.3); } 
        
        ::-webkit-scrollbar { width: 8px; }
        ::-webkit-scrollbar-track { background: #f1f1f1; }
        ::-webkit-scrollbar-thumb { background: #a3a3a3; border-radius: 4px; } 
        ::-webkit-scrollbar-thumb:hover { background: #717171; }
    </style>
</head>
<body class="text-slate-800 antialiased">

    <nav class="sticky top-0 z-20 bg-white shadow-md">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-20 flex items-center justify-between">
            <a href="index.php" class="flex items-center gap-2 text-brand hover:opacity-80 transition">
                <div class="w-10 h-10 rounded-full bg-brand text-white flex items-center justify-center font-bold text-lg border-2 border-accent">
                    TL
                </div>
                <span class="font-black text-2xl tracking-tight leading-none text-brand">Thirdy's Labada</span>
            </a>

            <div class="hidden md:flex space-x-8 font-medium">
                <a href="#features" class="text-gray-600 hover:text-brand transition">Features</a>
                <a href="#about" class="text-gray-600 hover:text-brand transition">About Us</a>
                <a href="#contact" class="text-gray-600 hover:text-brand transition">Contact</a>
            </div>

            <div>
                <a href="login.php" class="px-6 py-2 bg-brand text-white font-medium rounded-full hover-bg-brand transition shadow-lg shadow-blue-500/50">
                    <i class="fa-solid fa-user-lock mr-2"></i> Admin Login
                </a>
            </div>
        </div>
    </nav>

    <main>
        
        <section class="bg-gray-100 py-20 md:py-32">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 grid grid-cols-1 md:grid-cols-2 gap-12 items-center">
                
                <div class="text-center md:text-left">
                    <h1 class="text-5xl md:text-6xl font-extrabold leading-tight mb-4 text-gray-900">
                        Manage Your <span class="text-brand">Laundry</span> Business with Ease.
                    </h1>
                    <p class="text-xl text-gray-600 mb-8">
                        The ultimate management system built for **Thirdy's Labada** to handle orders, track progress, and manage customers seamlessly.
                    </p>
                    <a href="login.php" class="inline-flex items-center px-8 py-3 bg-brand text-white font-semibold rounded-xl text-lg hover-bg-brand transition shadow-xl shadow-blue-500/50 transform hover:scale-105">
                        Get Started Today! <i class="fa-solid fa-arrow-right ml-3"></i>
                    </a>
                </div>

                <div class="flex justify-center">
                    <img src="images/labada.png" alt="labada Logo" class="w-full h-auto object-contain drop-shadow-2xl filter brightness-110 animate-float">
                </div>

            </div>
        </section>

        <section id="features" class="py-20 md:py-28">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
                <span class="text-sm font-semibold uppercase tracking-wider text-accent border border-accent/50 bg-accent/10 px-3 py-1 rounded-full">Powerful Features</span>
                <h2 class="text-3xl md:text-4xl font-bold mt-4 mb-12 text-gray-900">Everything You Need to Run Your Labada</h2>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
                    
                    <div class="bg-white p-8 rounded-2xl card-shadow border-t-4 border-brand hover:shadow-xl transition duration-300">
                        <i class="fa-solid fa-basket-shopping text-4xl text-brand mb-4"></i>
                        <h3 class="text-xl font-semibold mb-3">Order Management</h3>
                        <p class="text-gray-600">Easily create new orders, track all items, total amount, and manage status updates in one place.</p>
                    </div>
                    
                    <div class="bg-white p-8 rounded-2xl card-shadow border-t-4 border-accent hover:shadow-xl transition duration-300">
                        <i class="fa-solid fa-users text-4xl text-accent mb-4"></i>
                        <h3 class="text-xl font-semibold mb-3">Customer Database</h3>
                        <p class="text-gray-600">Maintain a record of all your valued customers, including contact details and order history.</p>
                    </div>

                    <div class="bg-white p-8 rounded-2xl card-shadow border-t-4 border-brand hover:shadow-xl transition duration-300">
                        <i class="fa-solid fa-chart-line text-4xl text-brand mb-4"></i>
                        <h3 class="text-xl font-semibold mb-3">Real-time Dashboard</h3>
                        <p class="text-gray-600">Monitor daily income, active orders, and status breakdown in a clean, visual interface.</p>
                    </div>
                </div>
            </div>
        </section>

        <section class="bg-brand py-16">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
                <h2 class="text-3xl font-bold text-white mb-4">Ready to Modernize Your Operations?</h2>
                <p class="text-xl text-blue-100 mb-8">Join the digital era of laundry management today.</p>
                <a href="login.php" class="inline-flex items-center px-8 py-3 bg-white text-brand font-semibold rounded-xl text-lg hover:bg-gray-100 transition shadow-xl transform hover:scale-105">
                    Start Managing Now <i class="fa-solid fa-arrow-right ml-3"></i>
                </a>
            </div>
        </section>

        <section id="about" class="py-20 md:py-28 bg-white">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-12">
                    
                    <div>
                        <span class="text-sm font-semibold uppercase tracking-wider text-brand border border-brand/50 bg-brand/10 px-3 py-1 rounded-full">About Thirdy's Labada System</span>
                        <h2 class="text-3xl md:text-4xl font-bold mt-4 mb-6 text-gray-900">Committed to Efficiency</h2>
                        <p class="text-gray-600 mb-4">This system was specifically developed to meet the unique demands of laundry businesses like Thirdy's Labada. Our goal is to replace manual processes, reduce errors, and provide actionable insights through modern technology.</p>
                        <p class="text-gray-600 font-medium">We believe that a clean, fast, and reliable system is key to providing excellent service to your customers.</p>
                    </div>

                    <div id="contact">
                        <span class="text-sm font-semibold uppercase tracking-wider text-accent border border-accent/50 bg-accent/10 px-3 py-1 rounded-full">Get in Touch</span>
                        <h2 class="text-3xl md:text-4xl font-bold mt-4 mb-6 text-gray-900">Contact Details</h2>
                        
                        <ul class="space-y-4 text-base text-gray-600">
                            <li class="flex items-center gap-2 hover:text-brand transition cursor-pointer">
                                <i class="fa-solid fa-envelope text-brand w-5"></i> support@thirdyslabada.com
                            </li>
                            <li class="flex items-center gap-2 hover:text-brand transition cursor-pointer">
                                <i class="fa-solid fa-phone text-brand w-5"></i> +63 (912) 345-6789
                            </li>
                            <li class="flex items-center gap-2 hover:text-brand transition cursor-pointer">
                                <i class="fa-solid fa-location-dot text-brand w-5"></i> 123 Tagoloan St., MisOr
                            </li>
                        </ul>
                    </div>
                </div>
            </div>
        </section>
        
    </main>

    <footer class="bg-gray-50 py-10">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="border-t border-gray-100 pt-8 text-center">
                <p class="text-gray-400 text-xs">&copy; 2025 Thirdy's Labada Management System. All rights reserved.</p>
            </div>
        </div>
    </footer>
    
</body>
</html>