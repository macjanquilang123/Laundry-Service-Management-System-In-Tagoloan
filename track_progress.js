// FILE: track_progress.js
// PURPOSE: Handles client-side rendering of order tracking data, status bar, 
// and activity timeline using data passed from track_progress.php.
// UPDATED: Added "Folding" and "Picked Up" to visual timeline

document.addEventListener('DOMContentLoaded', function() {
    
    const trackingData = ORDER_TRACKING_DATA;
    const historyData = ORDER_HISTORY_DATA;

    const resultContainer = document.getElementById('trackingResultContainer');
    const initialState = document.getElementById('initialState');
    const errorState = document.getElementById('errorState');
    const errorMessage = document.getElementById('errorMessage');

    // UPDATED: All possible statuses for the status bar display
    const STATUS_STAGES = [
        'Received', 
        'Sorting', 
        'Washing', 
        'Drying', 
        'Ironing', 
        'Folding', // Added
        'Ready for Pickup', 
        'Picked Up' // Added (Usually signifies end of process)
    ];
    
    // UPDATED: Status icons (Font Awesome classes)
    const STATUS_ICONS = {
        'Pending': 'fa-regular fa-clock',
        'Order Created': 'fa-regular fa-credit-card',
        'Received': 'fa-solid fa-box-open',
        'Sorting': 'fa-solid fa-list-check',
        'Washing': 'fa-solid fa-soap',
        'Drying': 'fa-solid fa-wind',
        'Ironing': 'fa-solid fa-shirt',
        'Folding': 'fa-solid fa-layer-group', // New Icon
        'Ready for Pickup': 'fa-solid fa-person-walking-luggage',
        'Picked Up': 'fa-solid fa-check-to-slot', // New Icon
        'Completed': 'fa-solid fa-circle-check', // Kept for backward compatibility
        'Cancelled': 'fa-solid fa-ban'
    };
    
    // ===========================================
    // 1. ORDER DATA & STATE MANAGEMENT
    // ===========================================

    if (trackingData && !trackingData.error) {
        // Hide initial state, show result container
        initialState.classList.add('hidden');
        resultContainer.classList.remove('hidden');
        errorState.classList.add('hidden');
        
        const currentStatus = trackingData.status;

        // Populate Order Info Card
        document.getElementById('orderIdDisplay').textContent = trackingData.order_id;
        document.getElementById('totalAmountDisplay').textContent = parseFloat(trackingData.total_amount).toFixed(2).toLocaleString('en-US');
        document.getElementById('customerNameDisplay').textContent = trackingData.customer_name;
        document.getElementById('phoneNumberDisplay').textContent = trackingData.phone_number;
        document.getElementById('serviceWeightDisplay').textContent = `${trackingData.service_type} (${trackingData.weight_kg} kg)`;
        
        // Format Due Date
        const dueDate = new Date(trackingData.expected_pickup_date);
        document.getElementById('dueDateDisplay').textContent = dueDate.toLocaleDateString('en-US', { year: 'numeric', month: 'long', day: 'numeric', hour: '2-digit', minute: '2-digit' });
        
        // Current Status Display
        document.getElementById('currentStatusDisplay').textContent = currentStatus;
        
        // Populate Status Update Form
        document.getElementById('orderIdUpdateInput').value = trackingData.order_id;
        
        // Disable update button if order is Completed or Cancelled
        const updateButton = document.getElementById('updateStatusButton');
        const updateSelect = document.getElementById('new_status');
        if (currentStatus === 'Picked Up' || currentStatus === 'Completed' || currentStatus === 'Cancelled') {
            updateButton.disabled = true;
            updateButton.textContent = 'Order Closed';
            updateButton.classList.remove('bg-green-600', 'hover:bg-green-700');
            updateButton.classList.add('bg-gray-400');
            updateSelect.disabled = true;
        }

        // Render everything
        renderStatusBar(currentStatus);
        renderActivityTimeline(historyData);

    } else if (trackingData && trackingData.error) {
        // Display error message from DB
        initialState.classList.add('hidden');
        resultContainer.classList.add('hidden');
        errorState.classList.remove('hidden');
        errorMessage.textContent = trackingData.error;
        
    } else if (document.querySelector('input[name="order_id"]').value !== '') {
        // Order not found (after search attempt)
        initialState.classList.add('hidden');
        resultContainer.classList.add('hidden');
        errorState.classList.remove('hidden');
        errorMessage.textContent = `No order found matching the search query: "${document.querySelector('input[name="order_id"]').value}"`;
    }
    
    // ===========================================
    // 2. STATUS BAR RENDERING
    // ===========================================

    function renderStatusBar(currentStatus) {
        const container = document.getElementById('statusBarContainer');
        container.innerHTML = '';
        container.classList.add('flex', 'justify-between', 'relative', 'mb-4');
        
        const stagesToDisplay = STATUS_STAGES.slice(0); 

        stagesToDisplay.forEach((status, index) => {
            const statusIndex = stagesToDisplay.indexOf(currentStatus);
            const isCurrent = status === currentStatus;
            
            // Allow backward compatibility: If current is 'Completed', treat as 'Picked Up' for visual bar
            const effectiveStatusIndex = (currentStatus === 'Completed') ? stagesToDisplay.indexOf('Picked Up') : statusIndex;
            const isCompleted = effectiveStatusIndex !== -1 && index <= effectiveStatusIndex;

            // Determine colors and icon
            let dotBgClass, labelColorClass, iconClass;
            
            if (currentStatus === 'Cancelled') {
                dotBgClass = 'bg-red-500';
                labelColorClass = 'text-red-600 font-bold';
                iconClass = STATUS_ICONS['Cancelled'];
            } else if (isCompleted) {
                dotBgClass = 'bg-blue-600';
                labelColorClass = 'text-blue-600 font-semibold';
                iconClass = STATUS_ICONS[status];
            } else {
                dotBgClass = 'bg-gray-300';
                labelColorClass = 'text-gray-500';
                iconClass = STATUS_ICONS[status];
            }

            // Create step wrapper
            const stepDiv = document.createElement('div');
            stepDiv.classList.add('status-step', 'flex-1', 'text-center', 'relative'); 

            // --- Line Generation ---
            if (index > 0) {
                const lineSegment = document.createElement('div');
                lineSegment.classList.add('absolute', 'top-[1.125rem]', 'h-1', 'z-0', 'transition-colors', 'duration-500');
                lineSegment.style.left = '-50%'; 
                lineSegment.style.width = '100%';
                
                const prevStatusIndex = effectiveStatusIndex;
                const prevStageCompleted = index <= prevStatusIndex;
                
                if (prevStageCompleted) {
                    lineSegment.classList.add('bg-blue-600');
                } else {
                    lineSegment.classList.add('bg-gray-300');
                }
                stepDiv.appendChild(lineSegment);
            }
            
            // Create Dot
            const dotDiv = document.createElement('div');
            dotDiv.classList.add('relative', dotBgClass, 'w-10', 'h-10', 'rounded-full', 'mx-auto', 'flex', 'items-center', 'justify-center', 'shadow-md', isCurrent ? 'ring-4 ring-blue-200 z-10' : 'z-10');
            
            const icon = document.createElement('i');
            icon.classList.add(iconClass, 'text-xl', 'text-white'); 
            dotDiv.appendChild(icon);

            // Create Label
            const labelDiv = document.createElement('div');
            labelDiv.classList.add('status-label', 'mt-3', labelColorClass);
            labelDiv.textContent = status;

            stepDiv.appendChild(dotDiv);
            stepDiv.appendChild(labelDiv);
            container.appendChild(stepDiv);
        });
    }
    
    // ===========================================
    // 3. ACTIVITY TIMELINE RENDERING
    // ===========================================

    function renderActivityTimeline(history) {
        const timelineBody = document.getElementById('timelineBody');
        timelineBody.innerHTML = '';
        
        // Sort history by date descending
        history.sort((a, b) => new Date(b.updated_at) - new Date(a.updated_at));

        if (history.length === 0) {
            timelineBody.textContent = 'No activity recorded yet.';
            timelineBody.classList.add('text-gray-500', 'p-4');
            return;
        }
        
        // Vertical line for the timeline
        timelineBody.classList.add('border-l-2', 'border-gray-200', 'pl-6');
        timelineBody.classList.remove('pl-6'); 
        timelineBody.classList.add('pl-10');

        history.forEach((entry, index) => {
            const wrapper = document.createElement('div');
            wrapper.classList.add('relative', 'flex', 'items-start', 'pb-6', 'pl-4', '-ml-2'); 

            // Timeline Dot
            const dotWrapper = document.createElement('div');
            dotWrapper.classList.add('timeline-dot', 'absolute', 'left-0', 'h-4', 'w-4', 'rounded-full', 'bg-blue-600', 'ring-4', 'ring-white', 'z-10', 'mt-1');
            
            // Icon
            const iconClass = STATUS_ICONS[entry.status] || 'fa-solid fa-info';
            const icon = document.createElement('i');
            icon.classList.add(iconClass, 'text-xl', 'text-blue-600', 'mr-2');
            
            // Content
            const contentDiv = document.createElement('div');
            contentDiv.classList.add('flex-1', 'ml-3');

            const statusTitle = document.createElement('p');
            statusTitle.classList.add('font-semibold', 'text-gray-800');
            
            const title = (entry.status === 'Order Created') ? 'Order Placed' : `Status Updated: ${entry.status}`;
            statusTitle.textContent = title;

            const timeStamp = document.createElement('p');
            timeStamp.classList.add('text-xs', 'text-gray-500', 'mt-1');
            
            const dateObj = new Date(entry.updated_at);
            timeStamp.textContent = dateObj.toLocaleDateString('en-US', { 
                year: 'numeric', month: 'short', day: 'numeric', 
                hour: '2-digit', minute: '2-digit', second: '2-digit' 
            });

            contentDiv.appendChild(statusTitle);
            contentDiv.appendChild(timeStamp);
            contentDiv.prepend(icon); // Add icon inside content

            wrapper.appendChild(dotWrapper);
            wrapper.appendChild(contentDiv);
            timelineBody.appendChild(wrapper);
        });
    }

});