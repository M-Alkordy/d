<!DOCTYPE html>
<html lang="ar">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تحسين نموذج إضافة خاصية</title>
    <style>
        .attribute-form {
            max-width: 500px;
            margin: 20px auto;
            padding: 20px;
            border: 1px solid #ddd;
            border-radius: 8px;
        }
        .form-group {
            margin-bottom: 15px;
        }
        .form-group label {
            display: block;
            margin-bottom: 5px;
        }
        .form-group select,
        .form-group input {
            width: 100%;
            padding: 8px;
            border: 1px solid #ddd;
            border-radius: 4px;
        }
        button {
            background: #007bff;
            color: white;
            border: none;
            padding: 8px 15px;
            border-radius: 4px;
            cursor: pointer;
        }
        button:disabled {
            background: #cccccc;
            cursor: not-allowed;
        }
        .added-attributes {
            margin-top: 20px;
        }
        .attribute-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 10px;
            border: 1px solid #eee;
            margin-bottom: 5px;
        }
        .attribute-item button {
            background: #dc3545;
        }
    </style>
</head>
<body>
    <div class="attribute-form">
        <div id="attributeContainer"></div>
        <button onclick="addAttributeField()">إضافة خاصية جديدة</button>
        <div class="form-group">
            <label>السعر:</label>
            <input type="number" id="priceInput" placeholder="أدخل السعر" oninput="validateForm()">
        </div>
        <button onclick="addVariant()" id="addButton" disabled>إضافة التركيبة</button>
        <div class="added-attributes" id="variantsList"></div>
    </div>

    <script>
        const attributes = [
            { id: 'color', name: 'اللون', values: [{ id: 'red', name: 'أحمر' }, { id: 'blue', name: 'أزرق' }] },
            { id: 'size', name: 'الحجم', values: [{ id: 'small', name: 'صغير' }, { id: 'medium', name: 'متوسط' }] },
            { id: 'material', name: 'المادة', values: [{ id: 'cotton', name: 'قطن' }, { id: 'leather', name: 'جلد' }] }
        ];

        function addAttributeField() {
            const container = document.getElementById("attributeContainer");
            const wrapper = document.createElement("div");
            wrapper.classList.add("form-group");
            
            const attrSelect = document.createElement("select");
            attrSelect.innerHTML = '<option value="">اختر خاصية</option>' + attributes.map(attr => `<option value="${attr.id}">${attr.name}</option>`).join('');
            attrSelect.onchange = () => loadValues(attrSelect, valueSelect);
            
            const valueSelect = document.createElement("select");
            valueSelect.multiple = true;
            
            const removeButton = document.createElement("button");
            removeButton.textContent = "حذف";
            removeButton.style.marginTop = "5px";
            removeButton.onclick = () => {
                wrapper.remove();
                validateForm();
            };
            
            wrapper.appendChild(attrSelect);
            wrapper.appendChild(valueSelect);
            wrapper.appendChild(removeButton);
            container.appendChild(wrapper);
        }

        function loadValues(select, valueSelect) {
            valueSelect.innerHTML = '';
            const selectedAttr = attributes.find(attr => attr.id === select.value);
            if (selectedAttr) {
                selectedAttr.values.forEach(val => {
                    const option = document.createElement("option");
                    option.value = val.id;
                    option.textContent = val.name;
                    valueSelect.appendChild(option);
                });
            }
            validateForm();
        }

        function validateForm() {
            const container = document.getElementById("attributeContainer");
            const price = document.getElementById("priceInput").value;
            
            let hasAttributes = container.children.length > 0;
            let hasValues = Array.from(container.children).some(wrapper => wrapper.querySelector("select[multiple]").options.length > 0);
            
            document.getElementById("addButton").disabled = !hasAttributes || !hasValues || price.trim() === "";
        }

        function addVariant() {
            const container = document.getElementById("attributeContainer");
            let variant = { attributes: [], price: document.getElementById("priceInput").value };

            Array.from(container.children).forEach(wrapper => {
                const attrSelect = wrapper.querySelector("select:not([multiple])");
                const valueSelect = wrapper.querySelector("select[multiple]");
                let selectedValues = Array.from(valueSelect.selectedOptions).map(opt => ({ $oid: opt.value }));
                variant.attributes.push({ attribute: { $oid: attrSelect.value }, values: selectedValues });
            });

            const div = document.createElement("div");
            div.classList.add("attribute-item");
            div.innerHTML = `<span>التركيبة: ${JSON.stringify(variant)}</span> <button onclick="removeVariant(this)">حذف</button>`;
            document.getElementById("variantsList").appendChild(div);
            resetForm();
        }

        function removeVariant(button) {
            button.parentElement.remove();
        }

        function resetForm() {
            document.getElementById("attributeContainer").innerHTML = "";
            document.getElementById("priceInput").value = "";
            document.getElementById("addButton").disabled = true;
        }
    </script>
</body>
</html>
