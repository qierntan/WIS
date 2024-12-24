
$(() => {
    $(document).ready(function() {
        $('#orderSearch').on('input', function() {
            var searchText = $(this).val().toUpperCase().trim();
            var found = false;

            // Loop through the table rows
            $('#orderTable tbody tr').each(function() {
                var orderNumber = $(this).find('.order-number').text().toUpperCase();

                if (orderNumber.includes(searchText)) {
                    $(this).show();
                    found = true;
                } else {
                    $(this).hide();
                }
            });


            if (!found && searchText !== '') {
                $('#search-wrong').removeAttr('style').removeAttr('hidden').show();
            } else {
                $('#search-wrong').hide();
            }


            if (searchText === '') {
                $('#search-wrong').hide();
            }
        });
    });

});