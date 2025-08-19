function AppendCategory(x, y, loadProductsCallback) {
    if (!x) return;

    let category_depth = y + 1;
    while ($("#categories_" + category_depth).length > 0) {
        $("#categories_" + category_depth).remove();
        category_depth++;
    }

    $.ajax({
        type: 'POST',
        dataType: "json",
        data: { 'id': x },
        url: "modules/ajax/categories/ajax_categories.php",
        success: function (response) {
            if (response.length === 0) {
                if (typeof loadProductsCallback === 'function') {
                    loadProductsCallback(x);
                }
                return;
            }

            let options = '<option value="">اختر</option>';
            for (let i = 0; i < response.data.length; i++) {
                const id = response.data[i].id;
                const name = response.data[i].name.AR;
                options += `<option value="${id}">${name}</option>`;
            }

            $("#categories_" + y).append(`
                <div id="categories_${category_depth}">
                    <div class="form-group row">
                        <label class="col-form-label col-sm-3">صنف</label>
                        <select class="form-control-select2 custom-select col-sm-9" name="category_id[]" onchange="AppendCategory(this.value, ${category_depth}, ${loadProductsCallback ? 'loadProducts' : 'null'})">
                            ${options}
                        </select>
                    </div>
                </div>
            `);

            var newSelectElement = $('#categories_' + (y + 1)).find('.form-control-select2');
            if ($.fn.select2) {
                newSelectElement.select2({
                    dropdownParent: $('#add_product_popup'),
                    width: '100%'
                });
            }

            if (typeof loadProductsCallback === 'function') {
                loadProductsCallback(x);
            }
        }
    });
}

/**
 * Shared JavaScript utilities for Tikmool application
 */

/**
 * Check if free delivery is available for a country on a specific date
 * @param {Object} country - Country object with free delivery settings
 * @param {String} date - Date in YYYY-MM-DD format
 * @returns {Boolean} - True if free delivery is available
 */
function isFreeDeliveryAvailable(country, date) {
    if (!country || !date) {
        return false;
    }
    
    const checkDate = new Date(date);
    const dayOfWeek = checkDate.getDay(); // 0=Sunday, 1=Monday, etc.
    
    // Check if the day of week is in free delivery days
    if (country.free_delivery_days && country.free_delivery_days.includes(dayOfWeek)) {
        return true;
    }
    
    // Check if date falls within any free delivery period
    if (country.free_delivery_periods && country.free_delivery_periods.length > 0) {
        for (let period of country.free_delivery_periods) {
            const startDate = new Date(period.start_date);
            const endDate = new Date(period.end_date);
            
            if (checkDate >= startDate && checkDate <= endDate) {
                return true;
            }
        }
    }
    
    return false;
}

/**
 * Get free delivery reason for a specific date
 * @param {Object} country - Country object with free delivery settings
 * @param {String} date - Date in YYYY-MM-DD format
 * @returns {String} - Reason for free delivery or null
 */
function getFreeDeliveryReason(country, date) {
    if (!country || !date) {
        return null;
    }
    
    const checkDate = new Date(date);
    const dayOfWeek = checkDate.getDay();
    const dayNames = ['الأحد', 'الإثنين', 'الثلاثاء', 'الأربعاء', 'الخميس', 'الجمعة', 'السبت'];
    
    // Check if the day of week is in free delivery days
    if (country.free_delivery_days && country.free_delivery_days.includes(dayOfWeek)) {
        return `توصيل مجاني في يوم ${dayNames[dayOfWeek]}`;
    }
    
    // Check if date falls within any free delivery period
    if (country.free_delivery_periods && country.free_delivery_periods.length > 0) {
        for (let period of country.free_delivery_periods) {
            const startDate = new Date(period.start_date);
            const endDate = new Date(period.end_date);
            
            if (checkDate >= startDate && checkDate <= endDate) {
                return period.description || `عرض التوصيل المجاني (${period.start_date} - ${period.end_date})`;
            }
        }
    }
    
    return null;
}

/**
 * Format date for display in Arabic
 * @param {String} date - Date in YYYY-MM-DD format
 * @returns {String} - Formatted date
 */
function formatDateArabic(date) {
    const months = [
        'يناير', 'فبراير', 'مارس', 'أبريل', 'مايو', 'يونيو',
        'يوليو', 'أغسطس', 'سبتمبر', 'أكتوبر', 'نوفمبر', 'ديسمبر'
    ];
    
    const dateObj = new Date(date);
    const day = dateObj.getDate();
    const month = months[dateObj.getMonth()];
    const year = dateObj.getFullYear();
    
    return `${day} ${month} ${year}`;
}

/**
 * Show free delivery indicator on UI elements
 * @param {String} elementSelector - CSS selector for the element
 * @param {Object} country - Country object
 * @param {String} date - Date to check
 */
function showFreeDeliveryIndicator(elementSelector, country, date) {
    const element = document.querySelector(elementSelector);
    if (!element) return;
    
    if (isFreeDeliveryAvailable(country, date)) {
        const reason = getFreeDeliveryReason(country, date);
        element.innerHTML = `
            <div class="free-delivery-indicator">
                <span class="badge badge-success">
                    <i class="icon-truck mr-1"></i>
                    توصيل مجاني
                </span>
                <small class="text-muted d-block">${reason}</small>
            </div>
        `;
        element.style.display = 'block';
    } else {
        element.style.display = 'none';
    }
}

// Export functions for use in other files (if using modules)
if (typeof module !== 'undefined' && module.exports) {
    module.exports = {
        isFreeDeliveryAvailable,
        getFreeDeliveryReason,
        formatDateArabic,
        showFreeDeliveryIndicator
    };
} 