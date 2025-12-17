// FILE: dashboard.js
document.addEventListener('DOMContentLoaded', function() {
    
    // --- DEBUG: Uncomment if chart is still blank to see data in Console (F12) ---
    // console.log("Labels:", SERVICE_LABELS);
    // console.log("Data:", SERVICE_DATA);

    // ===========================================
    // 1. SETUP WEEKLY ORDERS CHART 
    // ===========================================
    function setupWeeklyOrdersChart() {
        const ctx = document.getElementById('weeklyOrdersChart')?.getContext('2d');
        if (!ctx) return; 

        // Validate Data
        const chartData = (typeof WEEKLY_ORDERS_DATA !== 'undefined' && Array.isArray(WEEKLY_ORDERS_DATA)) 
                            ? WEEKLY_ORDERS_DATA 
                            : [0, 0, 0, 0, 0, 0, 0]; 

        new Chart(ctx, {
            type: 'bar',
            data: {
                labels: ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'],
                datasets: [{
                    label: 'Orders',
                    data: chartData, 
                    backgroundColor: '#1D9BF0', 
                    hoverBackgroundColor: '#1A8AD7', 
                    borderRadius: 6,
                    borderSkipped: false,
                    barThickness: 30, 
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: {
                    y: { beginAtZero: true, grid: { color: '#f1f5f9', drawBorder: false }, ticks: { font: { family: "'Poppins', sans-serif", size: 11 }, color: '#94a3b8' }, border: { display: false } },
                    x: { grid: { display: false }, ticks: { font: { family: "'Poppins', sans-serif", size: 12 }, color: '#64748b' }, border: { display: false } }
                }
            }
        });
    }

    // ===========================================
    // 2. SETUP SERVICE ANALYTICS CHART (Doughnut)
    // ===========================================
    function setupServiceTypeChart() {
        const canvas = document.getElementById('serviceTypeChart');
        if (!canvas) return;
        const ctx = canvas.getContext('2d');

        // Check if data is available from PHP
        let labels = (typeof SERVICE_LABELS !== 'undefined' && Array.isArray(SERVICE_LABELS) && SERVICE_LABELS.length > 0) 
                     ? SERVICE_LABELS 
                     : null;
        let data = (typeof SERVICE_DATA !== 'undefined' && Array.isArray(SERVICE_DATA) && SERVICE_DATA.length > 0) 
                   ? SERVICE_DATA 
                   : null;

        // Fallback Colors
        let bgColors = ['#1D9BF0', '#FFD700', '#0d9488', '#c026d3', '#f97316', '#64748b'];

        // If NO DATA, show a grey placeholder chart
        if (!labels || !data) {
            labels = ['No Orders Yet'];
            data = [1]; // Dummy value to render a ring
            bgColors = ['#e2e8f0']; // Grey color
        }

        new Chart(ctx, {
            type: 'doughnut',
            data: {
                labels: labels,
                datasets: [{
                    data: data,
                    backgroundColor: bgColors,
                    borderWidth: 0,
                    hoverOffset: 4
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '70%', 
                plugins: {
                    legend: {
                        position: 'right',
                        labels: {
                            font: { family: "'Poppins', sans-serif", size: 11 },
                            color: '#64748b',
                            usePointStyle: true,
                            padding: 20
                        }
                    },
                    tooltip: {
                        backgroundColor: '#1e293b',
                        callbacks: {
                            label: function(context) {
                                // Hide tooltip for "No Orders Yet" placeholder
                                if (context.label === 'No Orders Yet') return ' No data available';
                                
                                let label = context.label || '';
                                let value = context.raw || 0;
                                let total = context.chart._metasets[context.datasetIndex].total;
                                let percentage = Math.round((value / total) * 100) + '%';
                                return ` ${label}: ${value} (${percentage})`;
                            }
                        }
                    }
                }
            }
        });
    }

    // ===========================================
    // 3. UI DROPDOWNS
    // ===========================================
    function setupUI() {
        const profileToggle = document.getElementById('profileToggle');
        const profileDropdown = document.getElementById('profileDropdown');
        const ordersToggle = document.getElementById('ordersDropdownToggle');
        const ordersMenu = document.getElementById('ordersDropdownMenu');

        // Profile
        if (profileToggle && profileDropdown) {
            profileToggle.addEventListener('click', (e) => {
                e.stopPropagation();
                const isHidden = profileDropdown.classList.contains('invisible');
                if (isHidden) {
                    profileDropdown.classList.remove('invisible', 'opacity-0', 'scale-95');
                    profileDropdown.classList.add('scale-100');
                } else {
                    profileDropdown.classList.add('invisible', 'opacity-0', 'scale-95');
                    profileDropdown.classList.remove('scale-100');
                }
            });
        }

        // Orders Menu
        if (ordersToggle && ordersMenu) {
            ordersToggle.addEventListener('click', (e) => {
                e.preventDefault();
                ordersMenu.classList.toggle('hidden');
                ordersToggle.querySelector('.fa-chevron-up')?.classList.toggle('rotate-180');
            });
        }

        // Close on Click Outside
        document.addEventListener('click', (e) => {
            if (profileToggle && !profileToggle.contains(e.target) && !profileDropdown.contains(e.target)) {
                profileDropdown?.classList.add('invisible', 'opacity-0', 'scale-95');
            }
        });
    }

    // EXECUTE ALL
    setupWeeklyOrdersChart();
    setupServiceTypeChart();
    setupUI();
});