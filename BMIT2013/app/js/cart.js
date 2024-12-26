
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
    });
    

});
