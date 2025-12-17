// ==========================================
// GLOBAL UTILITY FUNCTIONS
// ==========================================

function formatCurrency(amount) {
    const num = parseFloat(amount) || 0;
    return `₱${num.toFixed(2)}`;
}

// 1. PRINT RECEIPT FUNCTION
function printReceipt(elementId) {
    const content = document.getElementById(elementId).innerHTML;
    const originalBody = document.body.innerHTML;

    document.body.innerHTML = content;
    window.print();
    document.body.innerHTML = originalBody;
    window.location.reload(); 
}

// ==========================================
// DOM CONTENT LOADED (Main Logic)
// ==========================================
document.addEventListener('DOMContentLoaded', function() {
    
    // ==========================================
    // 1. SIDEBAR DROPDOWN LOGIC
    // ==========================================
    const dropdownToggle = document.getElementById('ordersDropdownToggle');
    const dropdownMenu = document.getElementById('ordersDropdownMenu');
    const dropdownIcon = document.getElementById('ordersIcon');

    if (dropdownToggle && dropdownMenu && dropdownIcon) {
        dropdownToggle.addEventListener('click', function(e) {
            e.preventDefault(); 
            if (dropdownMenu.classList.contains('hidden')) {
                dropdownMenu.classList.remove('hidden');
                dropdownMenu.classList.add('block');
                dropdownIcon.classList.add('rotate-180'); 
                dropdownIcon.classList.remove('rotate-0');
            } else {
                dropdownMenu.classList.add('hidden');
                dropdownMenu.classList.remove('block');
                dropdownIcon.classList.remove('rotate-180');
                dropdownIcon.classList.add('rotate-0');
            }
        });
    }

    // ==========================================
    // 2. FORM NAVIGATION & LOGIC
    // ==========================================
    const stepContents = document.querySelectorAll('.step-content');
    const stepIndicators = document.querySelectorAll('.step-indicator');
    const stepTexts = [
        document.getElementById('step-1-text'), 
        document.getElementById('step-2-text'), 
        document.getElementById('step-3-text')
    ];
    let currentStep = 1;

    function updateStepView(step) {
        stepContents.forEach(el => el.classList.remove('active'));
        const activeStep = document.getElementById(`step-${step}`);
        if(activeStep) activeStep.classList.add('active');

        stepIndicators.forEach((ind, index) => {
            const num = index + 1;
            ind.className = `step-indicator w-9 h-9 flex items-center justify-center rounded-full border-2 font-bold text-sm transition-colors duration-300 ${num === step ? 'border-primary bg-primary text-white' : 'border-gray-300 bg-white text-gray-500'}`;
        });

        currentStep = step;
        
        if(step === 2) calculateTotal();
        if(step === 3) updateReview();
    }

    document.querySelectorAll('.btn-next').forEach(btn => {
        btn.addEventListener('click', () => {
            if(validateStep(currentStep)) {
                updateStepView(currentStep + 1);
            }
        });
    });

    document.querySelectorAll('.btn-back').forEach(btn => {
        btn.addEventListener('click', () => {
            updateStepView(currentStep - 1);
        });
    });

    // ==========================================
    // 3. CALCULATION LOGIC
    // ==========================================
    const serviceSelect = document.getElementById('service_type');
    const weightInput = document.getElementById('weight');
    const quantityInput = document.getElementById('quantity');
    const laundryItemSelect = document.getElementById('laundry_item_id');
    const laundryItemQty = document.getElementById('laundry_item_qty');
    const addonCheckboxes = document.querySelectorAll('.addon-checkbox');
    const basePriceHidden = document.getElementById('base_price_hidden');
    const totalAmountHidden = document.getElementById('total_amount_hidden');

    function controlInputs() {
        if(!serviceSelect) return;

        const option = serviceSelect.options[serviceSelect.selectedIndex];
        const unit = option.value ? option.dataset.unit : '';
        
        weightInput.classList.remove('border-red-500');
        quantityInput.classList.remove('border-red-500');

        if (unit === 'kg') {
            weightInput.disabled = false; 
            quantityInput.disabled = true;
            quantityInput.value = '';
            weightInput.parentElement.classList.remove('opacity-50');
            quantityInput.parentElement.classList.add('opacity-50');
        } else if (unit === 'pc') {
            weightInput.disabled = true; 
            quantityInput.disabled = false;
            weightInput.value = '';
            weightInput.parentElement.classList.add('opacity-50');
            quantityInput.parentElement.classList.remove('opacity-50');
        } else {
            weightInput.disabled = true;
            quantityInput.disabled = true;
        }
    }

    function calculateTotal() {
        if(!serviceSelect) return;

        let total = 0;
        let base = 0;

        const option = serviceSelect.options[serviceSelect.selectedIndex];
        if (option.value) {
            const price = parseFloat(option.dataset.price);
            const w = parseFloat(weightInput.value) || 0;
            const q = parseInt(quantityInput.value) || 0;
            if (option.dataset.unit === 'kg') base = price * w;
            else base = price * q;
        }
        total += base;
        
        let productCost = 0;
        let productName = "None";
        if (laundryItemSelect && laundryItemSelect.value) {
            const selectedOpt = laundryItemSelect.options[laundryItemSelect.selectedIndex];
            const pPrice = parseFloat(selectedOpt.dataset.price) || 0;
            const pQty = parseFloat(laundryItemQty.value) || 0; 
            
            if (pQty > 0) {
                productCost = pPrice * pQty;
                productName = selectedOpt.dataset.name + ` (x${pQty})`;
            }
        }
        total += productCost;

        let addonsHtml = '';
        addonCheckboxes.forEach(cb => {
            if (cb.checked) {
                const price = parseFloat(cb.dataset.price);
                total += price;
                addonsHtml += `<div class="flex justify-between text-sm text-gray-600 mt-1"><span>${cb.parentElement.textContent.trim()}</span><span>${formatCurrency(price)}</span></div>`;
            }
        });

        const summaryService = document.getElementById('summary-service');
        if(summaryService) summaryService.textContent = option.textContent.includes('Select') ? '--' : option.textContent;
        const summaryBase = document.getElementById('summary-base-price');
        if(summaryBase) summaryBase.textContent = formatCurrency(base);
        const summaryProdName = document.getElementById('summary-product-name');
        if(summaryProdName) summaryProdName.textContent = productName;
        const summaryProdPrice = document.getElementById('summary-product-price');
        if(summaryProdPrice) summaryProdPrice.textContent = formatCurrency(productCost);
        const addonsContainer = document.getElementById('summary-addons-list');
        if(addonsContainer) addonsContainer.innerHTML = addonsHtml;
        const summaryTotal = document.getElementById('summary-total-price');
        if(summaryTotal) summaryTotal.textContent = formatCurrency(total);
        
        if(basePriceHidden) basePriceHidden.value = base.toFixed(2);
        if(totalAmountHidden) totalAmountHidden.value = total.toFixed(2);
    }

    // ==========================================
    // 4. VALIDATION (FIXED CONTACT NUMBER)
    // ==========================================
    function validateStep(step) {
        let isValid = true;

        if (step === 1) {
            const fullName = document.getElementById('full_name');
            const contact = document.getElementById('contact');
            
            if (!fullName.value.trim()) { 
                alert("Full Name is required."); 
                fullName.classList.add('border-red-500');
                isValid = false; 
            } else { fullName.classList.remove('border-red-500'); }

            // STRICT 11 DIGIT VALIDATION
            const contactVal = contact.value.trim();
            if (contactVal.length !== 11) { 
                alert("Contact Number must be exactly 11 digits."); 
                contact.classList.add('border-red-500');
                isValid = false; 
            } else if (!contactVal.startsWith('09')) {
                alert("Contact Number must start with '09'.");
                contact.classList.add('border-red-500');
                isValid = false;
            } else { 
                contact.classList.remove('border-red-500'); 
            }
        }

        if (step === 2) {
            if (!serviceSelect.value) { 
                alert("Please select a Service Type."); 
                serviceSelect.classList.add('border-red-500');
                isValid = false; 
            } else { serviceSelect.classList.remove('border-red-500'); }

            const unit = serviceSelect.options[serviceSelect.selectedIndex].dataset.unit;
            if (unit === 'kg' && (parseFloat(weightInput.value) || 0) <= 0) {
                alert("Please enter a valid Weight (kg).");
                weightInput.classList.add('border-red-500');
                isValid = false;
            } else { weightInput.classList.remove('border-red-500'); }
            
            if (unit === 'pc' && (parseInt(quantityInput.value) || 0) <= 0) {
                alert("Please enter a valid Quantity (pcs).");
                quantityInput.classList.add('border-red-500');
                isValid = false;
            } else { quantityInput.classList.remove('border-red-500'); }
        }

        return isValid;
    }

    function updateReview() {
        document.getElementById('review-customer').textContent = document.getElementById('full_name').value;
        const serviceText = serviceSelect.options[serviceSelect.selectedIndex].text;
        document.getElementById('review-service').textContent = serviceText;
        document.getElementById('review-total').textContent = formatCurrency(totalAmountHidden.value);
    }

    if (serviceSelect) {
        serviceSelect.addEventListener('change', () => { controlInputs(); calculateTotal(); });
        weightInput.addEventListener('input', calculateTotal);
        quantityInput.addEventListener('input', calculateTotal);
    }
    if (laundryItemSelect) {
        laundryItemSelect.addEventListener('change', calculateTotal);
        laundryItemQty.addEventListener('input', calculateTotal);
    }
    addonCheckboxes.forEach(cb => cb.addEventListener('change', calculateTotal));

    // ==========================================
    // 5. RECEIPT MODAL LOGIC (PASSWORD DISPLAY)
    // ==========================================
    if (typeof SHOW_MODAL !== 'undefined' && SHOW_MODAL) {
        const modal = document.getElementById('receiptModal');
        
        if (ORDER_DATA && ORDER_DATA.id) {
            document.getElementById('receipt-order-id').textContent = "#" + ORDER_DATA.id;
            
            const dateCreatedElement = document.getElementById('receipt-date-created');
            if(dateCreatedElement) dateCreatedElement.textContent = ORDER_DATA.created_at || new Date().toLocaleString();
            
            const dueDateElement = document.getElementById('receipt-due-date');
            if(dueDateElement) dueDateElement.textContent = ORDER_DATA.due_date || 'Not Specified';
            
            document.getElementById('receipt-customer-name').textContent = ORDER_DATA.customer;
            document.getElementById('receipt-base-price').textContent = formatCurrency(ORDER_DATA.base_price);
            document.getElementById('receipt-total-amount').textContent = formatCurrency(ORDER_DATA.total_amount);
            document.getElementById('receipt-amount-paid').textContent = formatCurrency(ORDER_DATA.amount_paid);

            const balance = parseFloat(ORDER_DATA.total_amount) - parseFloat(ORDER_DATA.amount_paid);
            document.getElementById('receipt-balance').textContent = formatCurrency(balance > 0 ? balance : 0);
            
            let itemsHtml = "";
            if (ORDER_DATA.products_details) {
                for (const [key, val] of Object.entries(ORDER_DATA.products_details)) {
                    itemsHtml += `<div class="flex justify-between text-sm"><span class="text-gray-600">${key}</span><span>${formatCurrency(val)}</span></div>`;
                }
            }
            if (ORDER_DATA.addons_details) {
                for (const [key, val] of Object.entries(ORDER_DATA.addons_details)) {
                    itemsHtml += `<div class="flex justify-between text-sm"><span class="text-gray-600">${key}</span><span>${formatCurrency(val)}</span></div>`;
                }
            }
            const addonsContainer = document.getElementById('receipt-addons-list');
            if (addonsContainer) addonsContainer.innerHTML = itemsHtml || "<p class='text-xs text-gray-400 italic'>No extra items</p>";

            // SHOW ACCOUNT PASSWORD IF GENERATED
            const accountContainer = document.getElementById('receipt-account-info-container');
            if (accountContainer) {
                accountContainer.innerHTML = '';
                if (ORDER_DATA.account_password) {
                    accountContainer.innerHTML = `
                        <div style="margin-top: 15px; padding: 10px; background-color: #f3f4f6; border: 2px dashed #9ca3af; border-radius: 8px; text-align: center;">
                            <p style="font-size: 10px; font-weight: bold; text-transform: uppercase; color: #4b5563; margin-bottom: 5px;">Customer Login Details</p>
                            <div style="font-family: monospace; font-size: 12px; color: #1f2937;">
                                <div>User: <strong>${ORDER_DATA.contact}</strong></div>
                                <div style="margin-top:4px;">Pass: <strong style="font-size: 16px; background-color: #fef08a; padding: 2px 6px; border-radius: 4px;">${ORDER_DATA.account_password}</strong></div>
                            </div>
                            <p style="font-size: 9px; color: #9ca3af; margin-top: 5px; font-style: italic;">Use this to track your laundry online.</p>
                        </div>
                    `;
                }
            }

            if(modal) modal.style.display = 'flex';
        }
    }

    // ==========================================
    // 6. CUSTOMER AUTOCOMPLETE LOGIC
    // ==========================================
    const nameInput = document.getElementById('full_name');
    const suggestionsBox = document.getElementById('customer-suggestions');
    const contactInput = document.getElementById('contact');
    const addressInput = document.getElementById('address');

    if (nameInput && suggestionsBox && typeof CUSTOMERS_DB !== 'undefined') {
        
        nameInput.addEventListener('input', function() {
            const query = this.value.toLowerCase().trim();
            suggestionsBox.innerHTML = ''; 

            if (query.length < 1) {
                suggestionsBox.classList.add('hidden');
                return;
            }

            const matches = CUSTOMERS_DB.filter(c => 
                c.name.toLowerCase().includes(query) || c.phone_number.includes(query)
            );

            if (matches.length > 0) {
                suggestionsBox.classList.remove('hidden');
                
                matches.forEach(customer => {
                    const div = document.createElement('div');
                    div.className = 'px-4 py-3 hover:bg-blue-50 cursor-pointer border-b last:border-b-0 transition-colors duration-150';
                    div.innerHTML = `
                        <p class="font-bold text-gray-800 text-sm">${customer.name}</p>
                        <p class="text-xs text-gray-500"><i class="fa-solid fa-phone mr-1"></i>${customer.phone_number}</p>
                    `;
                    
                    div.addEventListener('click', () => {
                        nameInput.value = customer.name;
                        contactInput.value = customer.phone_number;
                        if(addressInput) addressInput.value = customer.address || '';
                        
                        suggestionsBox.classList.add('hidden'); 
                        nameInput.classList.remove('border-red-500');
                        contactInput.classList.remove('border-red-500');
                    });

                    suggestionsBox.appendChild(div);
                });
            } else {
                suggestionsBox.classList.add('hidden');
            }
        });

        document.addEventListener('click', function(e) {
            if (!nameInput.contains(e.target) && !suggestionsBox.contains(e.target)) {
                suggestionsBox.classList.add('hidden');
            }
        });
    }

});