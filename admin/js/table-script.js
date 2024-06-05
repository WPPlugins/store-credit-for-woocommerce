jQuery(function ($) {

    $('#pisol-credit-report').DataTable({
        "paging": false,
        "info": false,
        "dom": 'Bfrtip',
        buttons: [{
            extend: 'csv',
            text: 'Download this page'
        }]
    });

    $('#pi-download-report').on('click', function () {
        var start_date = $('#start_date').val();
        var end_date = $('#end_date').val();
        var filter_by = $('#filter_by').val();
        var email_id = $('#email_id').val();
        var coupon = $('#coupon').val();

        var data = {
            'action': 'pi_download_report',
            'start_date': start_date,
            'end_date': end_date,
            'filter_by': filter_by,
            'email_id': email_id,
            'coupon': coupon,
        };

        var button = $(this);
        var old_content = button.text();
        button.text('Processing');

        $.ajax({
            url: ajaxurl,
            method: 'POST',
            data: data,
            success: function(response) {
                if (response.success) {
                    // Create a Blob object from the CSV content
                    var blob = new Blob([response.data], { type: 'text/csv' });
                    var url = window.URL.createObjectURL(blob);
        
                    // Create a temporary anchor element and trigger the download
                    var a = document.createElement('a');
                    a.href = url;
                    a.download = 'store_credit_report.csv';
                    document.body.appendChild(a);
                    a.click();
                    window.URL.revokeObjectURL(url);
                    document.body.removeChild(a);
                } else {
                    alert(response.data.message);
                }
            },
            error: function(response) {
                alert('Something went wrong. Please try again later.');
                window.location.reload(true);
            }
        }).always(function () {
            button.text(old_content);
        });
    });

});