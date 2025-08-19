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
        }
    });
} 