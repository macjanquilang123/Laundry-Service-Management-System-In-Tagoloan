// FILE: customer_track.js

/**
 * Renders the order status bar based on the current order status.
 */
function renderStatusBar() {
    const container = document.getElementById('statusBarContainer');
    if (!container || !TRACKING_DATA || !STATUS_STEPS || !STATUS_ICONS) return;

    const currentStatus = TRACKING_DATA.status;
    const currentStatusIndex = STATUS_STEPS.indexOf(currentStatus);

    let html = '';
    
    // Loop through all defined steps
    STATUS_STEPS.forEach((step, index) => {
        const isCompleted = index < currentStatusIndex;
        const isActive = index === currentStatusIndex;
        const iconClass = STATUS_ICONS[index];

        let statusClass = '';
        if (isActive) {
            statusClass = 'active';
        } else if (isCompleted) {
            statusClass = 'completed';
        }

        html += `
            <div class="status-step ${statusClass} flex flex-col items-center">
                <div class="icon-circle">
                    <i class="fa-solid ${iconClass}"></i>
                </div>
                <p class="text-xs font-semibold mt-2 text-gray-600">${step}</p>
            </div>
        `;
    });

    container.innerHTML = html;
}

/**
 * Renders the activity timeline.
 * Note: This is a simple simulation and should be replaced with actual log data.
 */
function renderTimeline() {
    const timelineBody = document.getElementById('timelineBody');
    if (!timelineBody || !HISTORY_DATA) return;

    let html = '';
    HISTORY_DATA.reverse().forEach(item => {
        const date = new Date(item.updated_at);
        const formattedDate = date.toLocaleDateString('en-US', { 
            year: 'numeric', 
            month: 'short', 
            day: 'numeric',
            hour: '2-digit',
            minute: '2-digit'
        });

        html += `
            <div class="relative">
                <div class="absolute w-3 h-3 bg-blue-500 rounded-full -left-[27px] top-1"></div>
                <p class="text-sm font-semibold text-gray-800">${item.status}</p>
                <p class="text-xs text-gray-400">${formattedDate}</p>
            </div>
        `;
    });

    timelineBody.innerHTML = html;
}


// Run the rendering functions when the page is loaded
document.addEventListener('DOMContentLoaded', () => {
    if (TRACKING_DATA) {
        renderStatusBar();
        renderTimeline();
    }
});