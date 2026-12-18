/**
 * assets/js/admin.js - JavaScript (jQuery) cho khu vực quản trị
 */
$(function () {

    // ---- Hộp thoại xác nhận cho form có data-confirm (xóa danh mục, sản phẩm...) ----
    $(document).on('submit', 'form[data-confirm]', function (e) {
        if (!window.confirm($(this).data('confirm'))) {
            e.preventDefault();
        }
    });

    // ---- Hộp thoại xác nhận cho nút có data-confirm (ví dụ: Hủy đơn) ----
    $(document).on('click', 'button[data-confirm]', function (e) {
        if (!window.confirm($(this).data('confirm'))) {
            e.preventDefault();
        }
    });

    // ---- Xem trước ảnh khi chọn file ----
    $('#image-input').on('change', function () {
        var file = this.files && this.files[0];
        if (!file) {
            return;
        }
        if (!/^image\/(jpeg|png|webp)$/.test(file.type)) {
            window.alert('Chỉ chấp nhận ảnh JPG, PNG hoặc WEBP.');
            this.value = '';
            return;
        }
        if (file.size > 2 * 1024 * 1024) {
            window.alert('Ảnh vượt quá 2 MB, vui lòng chọn ảnh nhỏ hơn.');
            this.value = '';
            return;
        }
        $('#image-preview').attr('src', URL.createObjectURL(file));
    });

});
