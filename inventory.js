// FILE: inventory.js
// PURPOSE: Handles interactions for inventory.php (Dropdowns, Modals, Toasts)

document.addEventListener('DOMContentLoaded', function() {
    
    // --- UI/Global Elements ---
    const updateStockModal = document.getElementById('updateStockModal');
    const addItemModal = document.getElementById('addItemModal');

    // Toast Notification Elements
    const toastElement = document.getElementById('toast-notification');
    const toastTitle = document.getElementById('toast-title');
    const toastMessage = document.getElementById('toast-message');
    const toastIconContainer = document.getElementById('toast-icon-container');

    // Header Dropdown Elements
    const profileToggle = document.getElementById('profileToggle');
    const profileDropdown = document.getElementById('profileDropdown');

    // Sidebar Dropdown Elements
    const ordersDropdownToggle = document.getElementById('ordersDropdownToggle');
    const ordersDropdownMenu = document.getElementById('ordersDropdownMenu');

    // --- Helper Functions ---
    
    function getQueryParams() {
        const params = {};
        const urlParams = new URLSearchParams(window.location.search);
        for (const [key, value] of urlParams.entries()) {
            params[key] = value;
        }
        return params;
    }

    function showToast(message, type, duration = 4000) {
        if (!toastElement) return;

        toastElement.classList.remove('toast-success', 'toast-error');
        
        let titleText = 'Notification';
        let iconHtml = '';
        
        if (type === 'success') {
            toastElement.classList.add('toast-success');
            titleText = 'Success!';
            iconHtml = '<i class="fa-solid fa-check-circle text-green-500"></i>';
        } else if (type === 'error') {
            toastElement.classList.add('toast-error');
            titleText = 'Error!';
            iconHtml = '<i class="fa-solid fa-xmark-circle text-red-500"></i>';
        }

        toastTitle.textContent = titleText;
        toastMessage.textContent = message;
        toastIconContainer.innerHTML = iconHtml;

        // Show the toast
        toastElement.classList.add('show');
        
        // Hide after duration
        setTimeout(() => {
            toastElement.classList.remove('show');
        }, duration);
    }
    

    // --- Modal Control Functions ---

    window.openUpdateStockModal = function(buttonElement) {
        const row = buttonElement.closest('tr');
        if (!row) return;

        const itemId = row.dataset.itemId;
        const itemName = row.dataset.itemName;
        const stock = parseFloat(row.dataset.stock);
        const unit = row.dataset.unit;

        // Populate hidden fields
        document.getElementById('modal-update-item-id').value = itemId;
        
        // Populate display fields
        document.getElementById('modal-update-item-name').textContent = itemName;
        document.getElementById('modal-update-current-stock').textContent = `${stock.toFixed(2)} ${unit}`;
        
        // Set initial value for input field to current stock
        document.getElementById('modal-new-stock').value = stock.toFixed(2);

        updateStockModal.style.display = 'flex';
    }

    window.closeUpdateStockModal = function() {
        updateStockModal.style.display = 'none';
    }
    
    window.openAddItemModal = function() {
        addItemModal.style.display = 'flex';
    }
    
    window.closeAddItemModal = function() {
        addItemModal.style.display = 'none';
    }

    // --- Sidebar Orders Dropdown Logic ---
    if (ordersDropdownToggle && ordersDropdownMenu) {
        const chevronIcon = ordersDropdownToggle.querySelector('.fa-chevron-up, .fa-chevron-down');
        
        // Ensure initial icon state is correct (down/rotate-180 if collapsed)
        if (ordersDropdownToggle.getAttribute('aria-expanded') === 'false') {
             if (chevronIcon) chevronIcon.classList.add('rotate-180');
        }

        ordersDropdownToggle.addEventListener('click', function() {
            const isExpanded = ordersDropdownToggle.getAttribute('aria-expanded') === 'true';
            
            if (isExpanded) {
                // Close
                ordersDropdownMenu.classList.remove('block');
                ordersDropdownMenu.classList.add('hidden');
                ordersDropdownToggle.setAttribute('aria-expanded', 'false');
                if (chevronIcon) {
                    chevronIcon.classList.remove('rotate-0');
                    chevronIcon.classList.add('rotate-180');
                }
            } else {
                // Open
                ordersDropdownMenu.classList.remove('hidden');
                ordersDropdownMenu.classList.add('block');
                ordersDropdownToggle.setAttribute('aria-expanded', 'true');
                if (chevronIcon) {
                    chevronIcon.classList.remove('rotate-180');
                    chevronIcon.classList.add('rotate-0');
                }
            }
        });
    }

    // --- Admin Profile Dropdown Logic ---
    if (profileToggle && profileDropdown) {
        
        function toggleProfileDropdown(show) {
             const isShowing = profileDropdown.classList.contains('opacity-100');
             const shouldShow = (typeof show === 'boolean') ? show : !isShowing;

             if (shouldShow) {
                // Open dropdown
                profileDropdown.classList.remove('opacity-0', 'invisible', 'translate-y-1', 'scale-95');
                profileDropdown.classList.add('opacity-100', 'visible', 'translate-y-0', 'scale-100');
                profileToggle.setAttribute('aria-expanded', 'true');
            } else {
                // Close dropdown
                profileDropdown.classList.remove('opacity-100', 'visible', 'translate-y-0', 'scale-100');
                profileDropdown.classList.add('opacity-0', 'invisible', 'translate-y-1', 'scale-95');
                profileToggle.setAttribute('aria-expanded', 'false');
            }
        }
        
        profileToggle.addEventListener('click', function(event) {
            event.stopPropagation();
            toggleProfileDropdown();
        });
        
        // Close dropdown when clicking outside
        document.addEventListener('click', function(event) {
            if (!profileDropdown.contains(event.target) && !profileToggle.contains(event.target)) {
                toggleProfileDropdown(false); 
            }
        });
    }

    // --- Toast Check on Load ---
    const params = getQueryParams();
    if (params.msg && params.type) {
        const message = decodeURIComponent(params.msg.replace(/\+/g, ' '));
        showToast(message, params.type);
        
        const url = new URL(window.location.href);
        url.searchParams.delete('msg');
        url.searchParams.delete('type');
        history.replaceState(null, '', url.toString());
    }
});