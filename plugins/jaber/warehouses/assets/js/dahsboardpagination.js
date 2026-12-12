$(document).on('change', 'select[name="page"]', function () {
    $('#idLoaded').show();
    let page = $(this).val();
    $.request('onRenderPagination', {
        data: { pagination_page: page },
        update: {
            'warehouse_list': '#main',
            'pagination': '.control-pagination'
        },
        complete: function () {
            $('#idLoaded').hide();
        }
    });
});