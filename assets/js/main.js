/**
 * assets/js/main.js - JavaScript (jQuery) dùng chung cho giao diện khách hàng
 * Được nạp ở cuối trang bởi includes/footer.php (sau khi jQuery đã sẵn sàng).
 */
$(function () {

    // ---- 1. Mở/đóng menu trên điện thoại (nút hamburger) ----
    $('.nav-toggle').on('click', function () {
        var $menu = $('#header-menu');
        var isOpen = $menu.toggleClass('open').hasClass('open');
        $(this).attr('aria-expanded', isOpen);
    });

    // ---- 2. Menu thả xuống của người dùng ----
    $('.dropdown-toggle').on('click', function (e) {
        e.stopPropagation();
        var $parent = $(this).closest('.has-dropdown');
        var isOpen = $parent.toggleClass('open').hasClass('open');
        $(this).attr('aria-expanded', isOpen);
    });

    // Bấm ra ngoài thì đóng dropdown
    $(document).on('click', function () {
        $('.has-dropdown').removeClass('open')
            .find('.dropdown-toggle').attr('aria-expanded', false);
    });

    // ---- 3. Đóng thông báo (flash message) ----
    $(document).on('click', '.alert-close', function () {
        $(this).closest('.alert').slideUp(200, function () { $(this).remove(); });
    });

    // Thông báo thành công/thông tin tự ẩn sau 5 giây (lỗi và cảnh báo thì giữ lại)
    setTimeout(function () {
        $('.alert-success, .alert-info').slideUp(300, function () { $(this).remove(); });
    }, 5000);

});

// ---- Tự gửi form khi đổi ô chọn có thuộc tính data-autosubmit (sắp xếp, lọc danh mục...) ----
$(document).on('change', 'select[data-autosubmit]', function () {
    this.form.submit();
});
