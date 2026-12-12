/**
 * Warehouse Dashboard — Interactive Logic
 */
(function (window, $) {
    'use strict';

    /* ============================================================
       Modal Control
       ============================================================ */
    window.wdOpenPrintModal = function () {
        var modal = document.getElementById('wdPrintModal');
        if (modal) {
            modal.classList.add('is-open');
            modal.setAttribute('aria-hidden', 'false');
            document.body.style.overflow = 'hidden';
        }
    };

    window.wdClosePrintModal = function () {
        var modal = document.getElementById('wdPrintModal');
        if (modal) {
            modal.classList.remove('is-open');
            modal.setAttribute('aria-hidden', 'true');
            document.body.style.overflow = '';
        }
    };

    /* ============================================================
       Print Single Warehouse
       ============================================================ */
    window.wdPrintSingle = function (warehouseId) {
        $('#idLoaded').show();

        $.request('onPrint', {
            data: { warehouse_id: warehouseId, print_type: 'single' },
            update: { '#printArea': '#printArea' },
            complete: function () {
                setTimeout(function () {
                    $('#idLoaded').hide();
                    window.print();
                }, 300);
            }
        });
    };

    /* ============================================================
       Print from Modal (all / current)
       ============================================================ */
    window.wdDoPrint = function () {
        var type = document.querySelector('input[name="wd_print_type"]:checked');
        type = type ? type.value : 'all';

        wdClosePrintModal();
        $('#idLoaded').show();

        var data = { print_type: type === 'current' ? 'single' : 'all' };

        // إذا كان "الحالي" — نأخذ أول مستودع ظاهر في الصفحة
        if (type === 'current') {
            var first = document.querySelector('.wd-warehouse');
            if (first) {
                data.warehouse_id = first.dataset.warehouseId;
            } else {
                data.print_type = 'all';
            }
        }

        $.request('onPrint', {
            data: data,
            update: { '#printArea': '#printArea' },
            complete: function () {
                setTimeout(function () {
                    $('#idLoaded').hide();
                    window.print();
                }, 300);
            }
        });
    };

    /* ============================================================
       Page Select Change (legacy support)
       ============================================================ */
    $(document).on('change', 'select[name="page"]', function () {
        $('#idLoaded').show();
        var page = $(this).val();

        $.request('onRenderPagination', {
            data: { pagination_page: page },
            update: {
                'warehouse_list': '#main',
                'pagination': '.control-pagination'
            },
            complete: function () { $('#idLoaded').hide(); }
        });
    });

    /* ============================================================
       ESC to close modal
       ============================================================ */
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') wdClosePrintModal();
    });

    /* ============================================================
       Auto scroll to top after pagination
       ============================================================ */
    $(document).on('ajaxComplete', function (e, context) {
        if (context && context.handler === 'onRenderPagination') {
            $('html, body').animate({ scrollTop: 0 }, 300);
        }
    });

})(window, jQuery);