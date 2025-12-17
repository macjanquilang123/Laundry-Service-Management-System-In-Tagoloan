// FILE: customers.js
document.addEventListener('DOMContentLoaded', function() {
    
    // ===========================================
    // 1. SETUP PROFILE DROPDOWN
    // ===========================================
    function setupProfileDropdown() {
        const profileToggle = document.getElementById('profileToggle');
        const profileDropdown = document.getElementById('profileDropdown');

        if (profileToggle && profileDropdown) {
            profileToggle.addEventListener('click', () => {
                const isVisible = profileDropdown.classList.toggle('opacity-0');
                profileDropdown.classList.toggle('invisible');
                profileDropdown.classList.toggle('scale-95');
                profileDropdown.classList.toggle('scale-100');
                profileToggle.setAttribute('aria-expanded', isVisible ? 'false' : 'true');
            });

            // Close the dropdown if the user clicks outside of it
            document.addEventListener('click', (event) => {
                if (!profileToggle.contains(event.target) && !profileDropdown.contains(event.target)) {
                    profileDropdown.classList.add('opacity-0', 'invisible', 'scale-95');
                    profileDropdown.classList.remove('scale-100');
                    profileToggle.setAttribute('aria-expanded', 'false');
                }
            });
        }
    }
    
    // ===========================================
    // 2. SETUP ORDERS DROPDOWN
    // ===========================================
    function setupOrdersDropdown() {
        const toggleButton = document.getElementById('ordersDropdownToggle');
        const menu = document.getElementById('ordersDropdownMenu');
        
        if (toggleButton && menu) {
            const chevron = toggleButton.querySelector('i.fa-chevron-up');
            
            toggleButton.addEventListener('click', (e) => {
                e.preventDefault();
                
                const isHidden = menu.classList.toggle('hidden');
                
                if (isHidden) {
                    chevron.classList.add('rotate-180');
                    toggleButton.setAttribute('aria-expanded', 'false');
                } else {
                    chevron.classList.remove('rotate-180');
                    toggleButton.setAttribute('aria-expanded', 'true');
                }
            });
            
            // Initial state
            if (menu.classList.contains('hidden')) {
                chevron.classList.add('rotate-180');
            } else {
                chevron.classList.remove('rotate-180');
            }
        }
    }

    // Execute setup functions
    setupProfileDropdown();
    setupOrdersDropdown();
});

// ===========================================
// GLOBAL FUNCTIONS FOR MODALS
// ===========================================

// Function to Open Edit Modal and Fill Data
function openEditModal(id, name, phone, status) {
    document.getElementById('edit_id').value = id;
    document.getElementById('edit_name').value = name;
    document.getElementById('edit_phone').value = phone;
    document.getElementById('edit_status').value = status;
    
    const modal = document.getElementById('editModal');
    modal.classList.remove('hidden');
    modal.classList.add('flex');
}

// Function to Open View Modal
function openViewModal(name, phone, orders, status) {
    document.getElementById('view_name').textContent = name;
    document.getElementById('view_phone').textContent = phone;
    document.getElementById('view_orders').textContent = orders;
    
    const statusEl = document.getElementById('view_status');
    statusEl.textContent = status;
    
    if(status === 'Active') {
        statusEl.className = 'font-semibold text-green-600';
    } else {
        statusEl.className = 'font-semibold text-red-600';
    }

    const modal = document.getElementById('viewModal');
    modal.classList.remove('hidden');
    modal.classList.add('flex');
}

// Function to Handle Delete Confirmation
function confirmDelete(id, name) {
    if (confirm(`Are you sure you want to delete ${name}? This action cannot be undone.`)) {
        document.getElementById('delete_id').value = id;
        document.getElementById('deleteForm').submit();
    }
}

// Function to Close Modals
function closeModal(modalId) {
    const modal = document.getElementById(modalId);
    modal.classList.add('hidden');
    modal.classList.remove('flex');
}

// Close modals when clicking outside
window.onclick = function(event) {
    const editModal = document.getElementById('editModal');
    const viewModal = document.getElementById('viewModal');
    if (event.target == editModal) {
        closeModal('editModal');
    }
    if (event.target == viewModal) {
        closeModal('viewModal');
    }
}