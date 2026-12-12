(function ($) {
    'use strict';

    /* البحث الفوري */
    $(document).on('input', '#invSearch', function () {
        var q = $(this).val().toLowerCase().trim();
        $('[data-name]').each(function () {
            var match = !q || $(this).data('name').indexOf(q) !== -1;
            $(this).toggle(match);
        });
    });

    /* تحديث عدّاد التنبيهات */
    function syncAlertBadge() {
        var count = $('.inv-stat-card.is-danger .inv-stat-card__value').first().text() || '0';
        $('[data-bind="low-count"]').text(count);
    }
    $(document).on('ajaxComplete', syncAlertBadge);
    $(syncAlertBadge);

    /* طباعة مستودع واحد */
window.invPrintSingle = function (warehouseId) {
    $.request('onPrintView', {
        data: { warehouse_id: warehouseId },
        success: function (data) {
            // data['#inv-print'] = HTML جاهز
            if (data && data['#inv-print']) {
                $('#inv-print').html(data['#inv-print']);
            }
            setTimeout(function () { window.print(); }, 250);
        }
    });
};

$(document).on('click', '#invPrintBtn', function () {
    var warehouseId = $('#invWarehouseSelect').val() || '';
    $.request('onPrintView', {
        data: { warehouse_id: warehouseId },
        success: function (data) {
            if (data && data['#inv-print']) {
                $('#inv-print').html(data['#inv-print']);
            }
            setTimeout(function () { window.print(); }, 250);
        }
    });
});


})(jQuery);

