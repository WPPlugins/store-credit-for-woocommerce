jQuery(function ($) {

    $('#pisol-credit-report').DataTable({
        "paging": false,
        "info": false,
        "dom": 'Bfrtip',
        buttons: [{
            extend: 'csv',
            text: 'Download Report'
        }]
    });

});