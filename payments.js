// FILE: payments.js
// PURPOSE: Handles client-side logic for payments.php, including modal management, Toast Notifications, and Header Dropdown menus (Orders and Profile/Logout).

document.addEventListener('DOMContentLoaded', function() {
    
    // --- UI/Global Elements ---
    const paymentModal = document.getElementById('paymentModal');
    const newAmountPaidInput = document.getElementById('new_amount_paid');
    const newPaymentMethodSelect = document.getElementById('new_payment_method');
    
    // Toast Notification Elements
    const toastElement = document.getElementById('toast-notification');
    const toastTitle = document.getElementById('toast-title');
    const toastMessage = document.getElementById('toast-message');
    const toastIconContainer = document.getElementById('toast-icon-container');

    // Header Dropdown Elements (NEW)
    const profileToggle = document.getElementById('profileToggle');
    const profileDropdown = document.getElementById('profileDropdown');

    // Sidebar Dropdown Elements (EXISTING)
    const ordersDropdownToggle = document.getElementById('ordersDropdownToggle');
    const ordersDropdownMenu = document.getElementById('ordersDropdownMenu');


    // --- Helper Functions ---

    /**
     * Formats a number as Philippine Peso currency.
     * @param {number} amount 
     * @returns {string}
     */
    function formatCurrency(amount) {
        const num = parseFloat(amount) || 0;
        return `₱${num.toFixed(2)}`;
    }

    /**
     * Parses URL query parameters.
     * @returns {Object}
     */
    function getQueryParams() {
        const params = {};
        const urlParams = new URLSearchParams(window.location.search);
        for (const [key, value] of urlParams.entries()) {
            params[key] = value;
        }
        return params;
    }

    /**
     * Displays a fixed-position toast notification.
     * @param {string} message 
     * @param {string} type - 'success' or 'error'
     * @param {number} duration - Time in milliseconds before hiding.
     */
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
    
    /**
     * Calculates and displays the balance in the modal.
     */
    function calculateModalBalance() {
        const total = parseFloat(document.getElementById('modal-current-total').value) || 0;
        const newPaid = parseFloat(newAmountPaidInput.value) || 0;
        
        const paid = Math.max(0, newPaid);

        const balance = total - paid;
        
        const balanceDisplay = document.getElementById('modal-display-balance');
        balanceDisplay.textContent = formatCurrency(balance);

        balanceDisplay.classList.remove('text-red-600', 'text-green-600');
        if (balance > 0.01) {
             balanceDisplay.classList.add('text-red-600');
        } else {
             balanceDisplay.classList.add('text-green-600');
        }
    }

    // --- Modal Control Functions ---

    window.openPaymentModal = function(buttonElement) {
        const row = buttonElement.closest('tr');
        if (!row) return;

        const orderId = row.dataset.orderId;
        const total = parseFloat(row.dataset.total);
        const paid = parseFloat(row.dataset.paid);
        const method = row.dataset.method;
        const remainingBalance = total - paid;

        // 1. Populate hidden fields for form submission
        document.getElementById('modal-order-id').value = orderId;
        document.getElementById('modal-current-total').value = total.toFixed(2);
        
        // 2. Populate display fields
        document.getElementById('modal-display-order-id').textContent = `#${orderId}`;
        document.getElementById('modal-display-total').textContent = formatCurrency(total);
        document.getElementById('modal-display-paid').textContent = formatCurrency(paid);
        
        // 3. Set initial value for input field
        newAmountPaidInput.value = remainingBalance > 0.01 ? remainingBalance.toFixed(2) : total.toFixed(2);
        
        // 4. Set initial payment method (if available)
        newPaymentMethodSelect.value = method || 'Cash';
        
        // 5. Calculate and display initial balance
        calculateModalBalance();

        // 6. Display the modal
        paymentModal.style.display = 'flex';
    }

    window.closePaymentModal = function() {
        paymentModal.style.display = 'none';
    }

    // --- Dropdown Logic ---
    
    // Logic for Orders Dropdown (Sidebar)
    if (ordersDropdownToggle && ordersDropdownMenu) {
        const chevronIcon = ordersDropdownToggle.querySelector('.fa-chevron-up, .fa-chevron-down');

        ordersDropdownToggle.addEventListener('click', function() {
            const isExpanded = ordersDropdownToggle.getAttribute('aria-expanded') === 'true';
            
            if (isExpanded) {
                // Collapse/Close
                ordersDropdownMenu.classList.remove('block');
                ordersDropdownMenu.classList.add('hidden');
                ordersDropdownToggle.setAttribute('aria-expanded', 'false');
                if (chevronIcon) {
                    chevronIcon.classList.remove('rotate-0');
                    chevronIcon.classList.add('rotate-180');
                }
            } else {
                // Expand/Open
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

    // Logic for Profile Dropdown (Header/Admin Icon)
    if (profileToggle && profileDropdown) {
        
        // Function to toggle profile dropdown state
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
            event.stopPropagation(); // Prevent document click listener from immediately closing it
            toggleProfileDropdown();
        });
        
        // Close dropdown when clicking outside
        document.addEventListener('click', function(event) {
            // Check if click target is outside the toggle and the dropdown
            if (!profileDropdown.contains(event.target) && !profileToggle.contains(event.target)) {
                toggleProfileDropdown(false); 
            }
        });
    }

    // --- Initialization and Toast Check ---
    
    // Recalculate balance whenever the input changes
    newAmountPaidInput.addEventListener('input', calculateModalBalance);

    // CHECK FOR TOAST MESSAGE ON PAGE LOAD
    const params = getQueryParams();
    if (params.msg && params.type) {
        const message = decodeURIComponent(params.msg.replace(/\+/g, ' '));
        showToast(message, params.type);
        
        // Clean up URL parameters after displaying toast
        const url = new URL(window.location.href);
        url.searchParams.delete('msg');
        url.searchParams.delete('type');
        history.replaceState(null, '', url.toString());
    }
});