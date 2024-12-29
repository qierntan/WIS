$(() => {

    $(document).ready(function () {
        // Handle star clicks for rating
        $('.star').on('click', function () {
            const ratingValue = $(this).data('value');

            // Reset previous stars
            $('.star').css('color', 'gray');

            // Highlight the selected stars
            for (let i = 1; i <= ratingValue; i++) {
                $('.star[data-value="' + i + '"]').css('color', 'yellow');
            }

            // Set the rating value in the hidden input
            $('#ratingValue').val(ratingValue);
        });

        // Handle hover effect on stars
        $('.star').on('mouseenter', function () {
            const hoverValue = $(this).data('value');

            // Highlight all stars up to the hovered star
            for (let i = 1; i <= hoverValue; i++) {
                $('.star[data-value="' + i + '"]').css('color', 'yellow');
            }
        });

        $('.star').on('mouseleave', function () {
            const currentRating = $('#ratingValue').val();

            // Reset all stars to default color
            $('.star').css('color', 'gray');

            // Reapply the color to stars based on the selected rating
            if (currentRating) {
                for (let i = 1; i <= currentRating; i++) {
                    $('.star[data-value="' + i + '"]').css('color', 'yellow');
                }
            }
        });

        // Confirmation for canceling an order
        window.confirmCancel = function (orderId) {
            return confirm("Are you sure you want to cancel this order number: " + orderId + "?");
        };

        // Confirmation for receiving an order
        window.confirmReceived = function () {
            return confirm("Confirm you have received the order in good condition?");
        };
    });

});
