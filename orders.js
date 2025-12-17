// FILE: orders.js
document.addEventListener('DOMContentLoaded', function() {
    setupProfileDropdown();
    setupOrdersDropdown();
    setupAutoSearch();
});

// ===========================================
// 1. DROPDOWN LOGIC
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
        document.addEventListener('click', (event) => {
            if (!profileToggle.contains(event.target) && !profileDropdown.contains(event.target)) {
                profileDropdown.classList.add('opacity-0', 'invisible', 'scale-95');
                profileDropdown.classList.remove('scale-100');
                profileToggle.setAttribute('aria-expanded', 'false');
            }
        });
    }
}

function setupOrdersDropdown() {
    const toggle = document.getElementById('ordersDropdownToggle');
    const menu = document.getElementById('ordersDropdownMenu');
    const icon = toggle ? toggle.querySelector('.fa-chevron-up') : null;

    if (toggle && menu && icon) {
        const isOrdersPage = window.location.pathname.includes('orders.php');
        if (!isOrdersPage) {
            menu.classList.add('hidden');
            icon.classList.add('rotate-180');
        } else {
            menu.classList.remove('hidden');
            icon.classList.remove('rotate-180');
        }
        toggle.addEventListener('click', () => {
            const isExpanded = menu.classList.toggle('hidden');
            if (isExpanded) {
                icon.classList.add('rotate-180');
            } else {
                icon.classList.remove('rotate-180');
            }
        });
    }
}

// ===========================================
// NEW: AUTO SEARCH LOGIC
// ===========================================
function setupAutoSearch() {
    const searchInput = document.getElementById('searchInput');
    const searchForm = document.getElementById('searchForm');
    
    // 1. Restore Focus: Check if we just searched and put cursor at end
    if (searchInput && searchInput.value.length > 0) {
        searchInput.focus();
        // Move caret to end
        const val = searchInput.value;
        searchInput.value = '';
        searchInput.value = val;
    }

    // 2. Debounce Logic: Auto-submit after typing stops
    let timeout = null;
    if (searchInput && searchForm) {
        searchInput.addEventListener('input', function() {
            clearTimeout(timeout);
            timeout = setTimeout(function() {
                searchForm.submit();
            }, 800); // 800ms delay before auto-submitting
        });
    }
}


// ===========================================
// 2. MODAL LOGIC (Global Functions)
// ===========================================

// --- EDIT MODAL ---
function openEditModal(id, name, contact, amount, status) {
    document.getElementById('modal_order_id').value = id;
    document.getElementById('display_order_id').textContent = id;
    document.getElementById('modal_full_name').value = name;
    document.getElementById('modal_contact').value = contact;
    document.getElementById('modal_total_amount').value = amount;
    document.getElementById('modal_status').value = status;
    document.getElementById('editOrderModal').classList.remove('hidden');
}

function closeEditModal() {
    document.getElementById('editOrderModal').classList.add('hidden');
}

// --- VIEW MODAL ---
function openViewModal(btn) {
    const d = btn.dataset;

    document.getElementById('view_order_id').textContent = "#" + d.id;
    document.getElementById('view_customer_name').textContent = d.name;
    document.getElementById('view_contact').textContent = d.contact;
    document.getElementById('view_address').textContent = d.address;
    
    document.getElementById('view_service').textContent = d.service;
    document.getElementById('view_weight').textContent = parseFloat(d.weight).toFixed(2) + " kg";
    document.getElementById('view_created').textContent = d.created;
    document.getElementById('view_due_date').textContent = d.due;
    document.getElementById('view_notes').textContent = d.notes;

    const total = parseFloat(d.amount);
    const paid = parseFloat(d.paid);
    const balance = total - paid;

    document.getElementById('view_amount').textContent = '₱' + total.toFixed(2);
    document.getElementById('view_paid').textContent = '₱' + paid.toFixed(2);
    document.getElementById('view_balance').textContent = '₱' + balance.toFixed(2);
    document.getElementById('view_method').textContent = d.method || 'Not specified';

    const balElem = document.getElementById('view_balance');
    if (balance > 0) {
        balElem.className = "font-bold text-red-600";
    } else {
        balElem.className = "font-bold text-green-600";
        balElem.textContent = "Fully Paid";
    }

    const status = d.status;
    const statusBadge = document.getElementById('view_status');
    statusBadge.textContent = status;
    statusBadge.className = 'inline-block px-4 py-1 rounded-full text-sm font-bold uppercase tracking-wide border ';

    const s = status.toLowerCase();
    if (s === 'completed') statusBadge.classList.add('bg-green-100', 'text-green-800', 'border-green-300');
    else if (s === 'picked up') statusBadge.classList.add('bg-blue-100', 'text-blue-800', 'border-blue-300'); // New Picked Up Color
    else if (s === 'paid') statusBadge.classList.add('bg-yellow-100', 'text-yellow-800', 'border-yellow-300');
    else if (['washing', 'drying', 'folding', 'sorting', 'ironing'].includes(s)) statusBadge.classList.add('bg-orange-100', 'text-orange-800', 'border-orange-300');
    else if (s === 'cancelled') statusBadge.classList.add('bg-gray-100', 'text-gray-500', 'border-gray-300');
    else if (s === 'ready for pickup') statusBadge.classList.add('bg-purple-100', 'text-purple-800', 'border-purple-300');
    else statusBadge.classList.add('bg-blue-50', 'text-blue-600', 'border-blue-200'); // Pending

    document.getElementById('viewOrderModal').classList.remove('hidden');
}

function closeViewModal() {
    document.getElementById('viewOrderModal').classList.add('hidden');
}

window.onclick = function(event) {
    const editModal = document.getElementById('editOrderModal');
    const viewModal = document.getElementById('viewOrderModal');
    if (event.target == editModal) closeEditModal();
    if (event.target == viewModal) closeViewModal();
}