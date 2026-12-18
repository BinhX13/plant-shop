<?php
/**
 * admin/products/_form.php - Form dùng chung cho thêm / sửa sản phẩm.
 * Biến cần có: $product (mảng), $errors (mảng), $categories (mảng), $submit_label (chuỗi)
 */
?>
<form method="post" action="" enctype="multipart/form-data" class="admin-form" novalidate>
    <?= csrf_field() ?>
    <?php if (!empty($errors['form'])): ?>
        <div class="alert alert-error"><span><?= e($errors['form']) ?></span></div>
    <?php endif; ?>

    <div class="form-group">
        <label for="name">Tên sản phẩm *</label>
        <input type="text" id="name" name="name" value="<?= e($product['name']) ?>" maxlength="150" required>
        <?= field_error($errors, 'name') ?>
    </div>

    <div class="form-row">
        <div class="form-group">
            <label for="category_id">Danh mục *</label>
            <select id="category_id" name="category_id" required>
                <option value="">-- Chọn danh mục --</option>
                <?php foreach ($categories as $cat): ?>
                    <option value="<?= (int) $cat['id'] ?>" <?= (int) $product['category_id'] === (int) $cat['id'] ? 'selected' : '' ?>>
                        <?= e($cat['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <?= field_error($errors, 'category_id') ?>
        </div>

        <div class="form-group">
            <label for="price">Giá (VNĐ) *</label>
            <input type="number" id="price" name="price" value="<?= e($product['price']) ?>" min="1" step="1" required>
            <?= field_error($errors, 'price') ?>
        </div>

        <div class="form-group">
            <label for="stock">Tồn kho *</label>
            <input type="number" id="stock" name="stock" value="<?= e($product['stock']) ?>" min="0" step="1" required>
            <?= field_error($errors, 'stock') ?>
        </div>
    </div>

    <div class="form-group">
        <label for="description">Mô tả chi tiết</label>
        <textarea id="description" name="description" rows="7" maxlength="5000"
                  placeholder="Với cây: đặc tính ánh sáng, cách chăm sóc... Với dụng cụ: thông số, chất liệu..."><?= e($product['description']) ?></textarea>
        <?= field_error($errors, 'description') ?>
    </div>

    <div class="form-group">
        <label for="image-input">Ảnh sản phẩm (JPG, PNG, WEBP – tối đa 2 MB)</label>
        <div class="image-field">
            <img id="image-preview" class="image-preview" src="<?= e(product_image_url($product['image'] ?? '')) ?>" alt="Xem trước ảnh">
            <input type="file" id="image-input" name="image" accept="image/jpeg,image/png,image/webp">
        </div>
        <?= field_error($errors, 'image') ?>
        <?php if (!empty($is_edit)): ?>
            <div class="text-muted small">Để trống nếu muốn giữ ảnh hiện tại.</div>
        <?php endif; ?>
    </div>

    <div class="form-group">
        <label class="checkbox">
            <input type="checkbox" name="is_featured" value="1" <?= !empty($product['is_featured']) ? 'checked' : '' ?>>
            Sản phẩm nổi bật (hiển thị ở trang chủ)
        </label>
    </div>

    <div class="form-actions">
        <button type="submit" class="btn btn-primary"><?= e($submit_label) ?></button>
        <a class="btn btn-outline" href="<?= BASE_URL ?>/admin/products/index.php">Hủy</a>
    </div>
</form>
