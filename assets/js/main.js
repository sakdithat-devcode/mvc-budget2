document.addEventListener('DOMContentLoaded', function () {
    const addCategoryButton = document.getElementById('add-category-btn');
    const categoryList = document.getElementById('category-list');

    if (addCategoryButton && categoryList) {
        addCategoryButton.addEventListener('click', function () {
            const row = document.createElement('div');
            row.className = 'row g-2 align-items-end mb-3 category-row';
            row.innerHTML = `
                <div class="col-md-7">
                    <label class="form-label">ชื่อหมวดหมู่</label>
                    <input type="text" class="form-control" name="categories[][name]" placeholder="เช่น ค่าใช้จ่ายประจำปี" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label">จำนวนเงิน</label>
                    <input type="number" class="form-control" name="categories[][amount]" placeholder="0" min="0" step="0.01" required>
                </div>
                <div class="col-md-1 d-grid">
                    <button type="button" class="btn btn-outline-danger remove-category-btn">ลบ</button>
                </div>
            `;

            categoryList.appendChild(row);

            row.querySelector('.remove-category-btn').addEventListener('click', function () {
                row.remove();
            });
        });
    }
});
