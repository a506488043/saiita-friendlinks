/**
 * Simple FriendLink Admin Scripts
 * 简洁友情链接管理页面脚本
 */

jQuery(document).ready(function($) {
    // 全选/取消全选
    $('#cb-select-all-1').on('change', function() {
        $('input[name="link_ids[]"]').prop('checked', $(this).prop('checked'));
    });

    // 如果子复选框状态变化,更新主复选框
    $('input[name="link_ids[]"]').on('change', function() {
        var allChecked = $('input[name="link_ids[]"]').length === $('input[name="link_ids[]"]:checked').length;
        $('#cb-select-all-1').prop('checked', allChecked);
    });
});
