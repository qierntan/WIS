$(() => {
    $(document).ready(function () {
        // Voucher code error handling
        var pStatus = $("#status").val();
        if (pStatus === "voucherCodeError") {
            swal("Sorry", "Invalid voucher code or voucher not available.", "error");
        }

        // Handle "Enter" key press in voucher input
        $("input[name='voucher']").on("keypress", function (event) {
            if (event.key === 'Enter') {
                event.preventDefault();
                $(this).closest("form").submit();
            }
        });
    });
});
