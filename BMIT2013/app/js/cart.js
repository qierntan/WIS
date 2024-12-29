$(() => {

    $(document).ready(function () {
        // Handle decrease button clicks
        $("[id^='decrease_']").on("click", function () {
            const formId = $(this).attr("id").split("_")[1]; // Extract unique identifier
            const $quantityInput = $(`#quantityInput_${formId}`);
            let quantity = parseInt($quantityInput.val(), 10) || 1;
            if (quantity >= 1) {
                $quantityInput.val(quantity - 1);
                $(`#qtyUpdate_${formId}`).submit(); // Submit the form
            }
        });

        // Handle increase button clicks
        $("[id^='increase_']").on("click", function () {
            const formId = $(this).attr("id").split("_")[1]; // Extract unique identifier
            const $quantityInput = $(`#quantityInput_${formId}`);
            let quantity = parseInt($quantityInput.val(), 10) || 0;
            $quantityInput.val(quantity + 1);
            $(`#qtyUpdate_${formId}`).submit(); // Submit the form
        });

        // Handle manual quantity input changes
        $("[id^='quantityInput_']").on("change", function () {
            const formId = $(this).attr("id").split("_")[1]; // Extract unique identifier
            $(`#qtyUpdate_${formId}`).submit(); // Submit the form
        });

        // Update total items count
        function updateTotalItemsCount() {
            const totalItems = $(".product-checkbox").length;
            $("#totalItemsCount").text(totalItems);
        }
        updateTotalItemsCount();

        // Calculate product total
        function calculateProductTotal($row) {
            const $checkbox = $row.find(".product-checkbox");
            if ($checkbox.length && !$row.find(".product-checkbox:disabled").length) {
                const unitPrice = parseFloat($row.find(".unit-price").text().replace('RM', ''));
                const quantity = parseInt($row.find('input[name="quantity"]').val(), 10);
                const productTotal = unitPrice * quantity;
                $row.find(".product-total").text(`RM${productTotal.toFixed(2)}`);
            }
        }

        // Iterate through all product rows to calculate totals
        $("tbody tr").each(function () {
            calculateProductTotal($(this));
        });

        // "Select All" checkbox functionality
        const $selectAllCheckbox = $("#selectAllCheckbox");
        const $checkboxes = $(".product-checkbox");

        $selectAllCheckbox.on("change", function () {
            const isChecked = $(this).is(":checked");
            $checkboxes.not(":disabled").prop("checked", isChecked);
            updateTotalPrice();
        });

        $checkboxes.on("change", function () {
            const allChecked = $checkboxes.not(":disabled").length === $checkboxes.filter(":checked").not(":disabled").length;
            $selectAllCheckbox.prop("checked", allChecked);
            updateTotalPrice();
        });

        // Update total price
        function updateTotalPrice() {
            let total = 0;
            let shippingFee = 0;
            const $checkedCheckboxes = $(".product-checkbox:checked");

            if ($checkedCheckboxes.length) {
                $checkedCheckboxes.each(function () {
                    const $row = $(this).closest("tr");
                    const unitPrice = parseFloat($row.find(".unit-price").text().replace('RM', ''));
                    const quantity = parseInt($row.find('input[name="quantity"]').val(), 10);
                    total += unitPrice * quantity;
                });
                shippingFee = total < 100 ? 25 : 0;
                $("#cartTotal").text(`RM${(total + shippingFee).toFixed(2)}`);
                $("#shippingMessage").text(shippingFee > 0 ? "Shipping Fee: RM25.00" : "Free Shipping!");
            } else {
                $("#cartTotal").text("RM0.00");
                $("#shippingMessage").text("");
            }
        }

        // Handle delete selected products
        $(".delete-selected button").on("click", function (event) {
            const $selectedCheckboxes = $(".product-checkbox:checked");
            const selectedCount = $selectedCheckboxes.length;

            if (selectedCount === 0) {
                alert("Please select at least one product to delete.");
                event.preventDefault();
            } else {
                const confirmMessage = selectedCount === 1
                    ? `Do you want to remove the ${selectedCount} product?`
                    : `Do you want to remove the ${selectedCount} products?`;
                if (!confirm(confirmMessage)) {
                    event.preventDefault();
                }
            }
        });
    });

});
