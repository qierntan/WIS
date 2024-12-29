$(() => {

    $(document).ready(function () {
        // Function to update the total number of items in the table
        function updateTotalItemsCount() {
            const totalItems = $('.product-checkbox').length;
            $('#totalItemsCount').text(totalItems);
        }
        updateTotalItemsCount();

        const $selectAllCheckbox = $('#selectAllCheckbox');
        const $checkboxes = $('.product-checkbox');

        // Add event listener for "Select All" checkbox
        $selectAllCheckbox.on('change', function () {
            const isChecked = $(this).prop('checked');
            $checkboxes.each(function () {
                if (!$(this).prop('disabled')) {
                    $(this).prop('checked', isChecked);
                }
            });
        });

        // Add event listener for individual checkboxes
        $checkboxes.on('change', function () {
            const allChecked = $checkboxes.toArray().every(
                checkbox => $(checkbox).prop('checked') || $(checkbox).prop('disabled')
            );
            $selectAllCheckbox.prop('checked', allChecked);
        });

        // Confirm deletion of a single order
        window.confirmDelete = function (orderID) {
            return confirm(`Are you sure you want to delete Order Id: ${orderID}?`);
        };
        
        // Handle "Delete Selected" button click
        $('.delete-selected button').on('click', function (event) {
            const selectedCheckboxes = $('.product-checkbox:checked');
            const selectedCount = selectedCheckboxes.length;

            if (selectedCount === 0) {
                alert("Please select at least one Order to delete.");
                event.preventDefault();
            } else {
                const confirmMessage = selectedCount === 1 ?
                    `Do you want to remove the ${selectedCount} Order?` :
                    `Do you want to remove the ${selectedCount} Orders?`;
                if (!confirm(confirmMessage)) {
                    event.preventDefault();
                }
            }
        });
    });
});
