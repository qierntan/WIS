<?php
ini_set('display_errors', 0);
error_reporting(0);
include '_head.php';
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.10.0/css/all.min.css" rel="stylesheet">
    <title>FAQ</title>
    <style>
        .faq-container {
            display: flex;
            justify-content: center;
            align-items: flex-start;
            padding-top: 20px;
        }

        .faq-header {
            max-width: 75%;
            margin: auto;
        }

        .faq-header>p,
        .faq-header>h1 {
            margin: 0.5rem 0;
            text-align: center;
            color: #555;
        }

        .faq-header>h1 {
            letter-spacing: 3px;
            color: rgb(28, 85, 59);
            margin-top: 20px;
        }

        .faq-left {
            flex: 1;
            max-width: 35%;
        }

        .faq-right {
            flex: 2;
            max-width: 50%;
            border-left: 2px solid #5E8A75;
            padding-left: 14px;
            color: #555;
            margin-bottom: 50px;
        }

        .faq-wrapper {
            width: 100%;
            padding: 1.5rem;
            border-bottom: 1px solid black;
            margin-bottom: 30px;
        }

        .faq-title {
            display: block;
            position: relative;
            width: 100%;
            letter-spacing: 1.2px;
            font-size: 24px;
            font-weight: 600;
            color: #5E8A75;
        }

        .faq-title:after {
            width: 10px;
            height: 10px;
            content: "";
            float: right;
            border-style: solid;
            border-width: 2px 2px 0 0;
            transform: rotate(135deg);
            transition: 0.4s ease-in-out;
        }

        .faq-detail {
            line-height: 1.5;
            letter-spacing: 1px;
            max-height: 0;
            overflow: hidden;
            transition: 0.3s ease-in-out;
            font-size: 16px;
            padding-top: 10px;
        }

        .faq-trigger {
            display: none;
        }

        .faq-trigger:checked+.faq-title+.faq-detail {
            max-height: 300px;
        }

        .faq-trigger:checked+.faq-title::after {
            transform: rotate(-45deg);
            transition: 0.4s ease-in-out;
        }
    </style>
</head>

<body>
    <div class="faq-header">
        <p>Explore our frequently asked questions below to find quick answers to common inquiries.</p>
        <h1>FAQ</h1>
    </div>

    <div class="faq-container">
        <div class="faq-left">
            <img src="images/faq.jpg" alt="Image"
                style="max-width: 95%; height: auto; display: block; margin-left: -23px; padding-top: 30px; padding-right: 50px;">
        </div>

        <div class="faq-right">
            <?php
            // FAQ items
            $faqItems = [
                "What type of gardening supplies do you offer?" => "We offer a wide range of gardening supplies including seeds, tools, soil, compost, accessories, etc.",
                "Do I need an account to place an order?" => "Account creation or login is necessary to complete your purchase. While guests can freely explore our product offerings, only members can enjoy the convenience of online shopping and access exclusive promotions. Joining our community ensures you don't miss out on special offers and allows for a seamless shopping experience.",
                "How can I place an order?" => "You can easily place an order through our website by adding items to your cart and proceeding to checkout. Alternatively, you can place an order over the phone by calling our customer service team.",
                "What are your shipping charges?" => "<p>At Garden4U, we offer flexible shipping options to cater to your needs. Here's how it works:</p>
                            <ul>
                            <li>
                                    <strong>Free Shipping:</strong> Enjoy complimentary shipping on orders totaling RM 1000 and above.
                                    It's our way of showing appreciation for your support.
                                </li>
                                <li>
                                    <strong>Standard Shipping:</strong> For orders below RM 1000, a standard shipping fee of RM 25 applies.
                                    While we strive to keep shipping costs low, this charge ensures safe and reliable delivery of your gardening essentials.
                                </li>
                            </ul>
                            <p>Our goal is to provide you with convenient shopping options while maintaining the quality and integrity of our service.
                                Should you have any questions or special requests regarding shipping, please don't hesitate to contact us.</p>",
                "How can I track my order?" => "After completing your purchase, you'll receive an order number. Simply navigate to your profile and locate the <strong>'Order Status'</strong> section. Enter your order number in the search bar to track the status of your order. If you encounter any issues or need assistance, feel free to reach out to us.",
                "How do you ensure the quality of your supplies?" => "We source our gardening supplies from trusted manufacturers known for their quality craftsmanship and materials. Additionally, our products undergo rigorous quality control checks to ensure they meet our standards before reaching your hands.",
                "How do you handle returns or exchanges for defective products?" => "While we strive to deliver only the highest quality products, we understand that issues may occasionally arise. If you receive a defective product, simply contact us, and we'll promptly arrange for a return or exchange at no additional cost to you."
            ];

            // Render FAQ items dynamically
            $index = 1;
            foreach ($faqItems as $question => $answer) {
                echo "
                <div class='faq-wrapper'>
                    <input type='checkbox' class='faq-trigger' id='faq-trigger-$index'>
                    <label class='faq-title' for='faq-trigger-$index'>
                        $question
                    </label>
                    <div class='faq-detail'>
                        <p>$answer</p>
                    </div>
                </div>";
                $index++;
            }
            ?>
        </div>
    </div>
</body>
<?php include '_foot.php'; ?>

</html>