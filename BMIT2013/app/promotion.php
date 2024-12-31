<?php
$_title = 'Promotion Page';
include '_head.php';

// Fetch all active promotions
$activePromotionsQuery = "SELECT * FROM PROMOTION WHERE STATUS = 'Active' AND END_DATE >= CURDATE()";
$stmt = $db->prepare($activePromotionsQuery);
$stmt->execute();
$activePromotions = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Predefined color
$colors = ['#FF5733', '#33FF57', '#3357FF', '#FF33A6', '#A633FF', '#33FFF5', '#F5FF33', '#FF8C33'];

// Function to generate random colors
function generateRandomColor()
{
    return sprintf('#%06X', mt_rand(0, 0xFFFFFF));
}

// Extend colors array if there are more promotions than colors
if (count($activePromotions) > count($colors)) {
    $additionalColorsNeeded = count($activePromotions) - count($colors);
    for ($i = 0; $i < $additionalColorsNeeded; $i++) {
        $colors[] = generateRandomColor();
    }
}

$memberId = $_SESSION['member']['MEMBER_ID'] ?? '';

// Initialize variables
$canSpin = true;
$winningPromotionName = 'Your Winning Promotion!';
$winningPromoCode = 'No Code';

// Check if the user has already spin today
if (isset($_COOKIE['has_spin_today']) && $_COOKIE['has_spin_today'] === date('Y-m-d')) {
    $canSpin = false;

    // Retrieve stored promotion details from cookies
    $winningPromotionName = $_COOKIE['winning_promotion_name'] ?? $winningPromotionName;
    $winningPromoCode = $_COOKIE['winning_promo_code'] ?? $winningPromoCode;
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['spin'])) {
    // User is spinning the wheel
    $randomPromotion = $activePromotions[array_rand($activePromotions)];
    $winningPromotionName = $randomPromotion['NAME'];
    $winningPromoCode = $randomPromotion['CODE'];

    // Set cookies for the spin date and winning promotion
    setcookie('has_spin_today', date('Y-m-d'), time() + 86400, '/');
    setcookie('winning_promotion_name', $winningPromotionName, time() + 86400, '/');
    setcookie('winning_promo_code', $winningPromoCode, time() + 86400, '/');

    $canSpin = false;
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($_title) ?></title>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="/css/promotion.css">
</head>

<body>
    <h1>Spin the Wheel for a Promotion!</h1>

    <!-- Wheel container -->
    <div class="wheel-container">
        <div class="arrow"></div>
        <div class="wheel" id="wheel">
            <?php foreach ($activePromotions as $index => $promotion): ?>
                <?php $color = $colors[$index % count($colors)]; ?>
                <div class="wheel-segment" style="
                    transform: rotate(<?= $index * (360 / count($activePromotions)) ?>deg);
                    background-color: <?= $color ?>;">
                    <?= htmlspecialchars($promotion['NAME']) ?>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php if (!$canSpin): ?>
        <div class="promotion-result" id="promotionResult">
            <h2>Your Winning Promotion!</h2>
            <p id="promotionName"><?= htmlspecialchars($winningPromotionName) ?></p>
            <p>Promo Code: <span id="promoCodeText"><?= htmlspecialchars($winningPromoCode) ?></span></p>
            <button id="copyBtn" onclick="copyFunction()">Copy Code</button>
        </div>
    <?php else: ?>
        <button id="spinBtn">Spin</button>
    <?php endif; ?>


    <!-- Promotion result -->
    <div class="promotion-result" id="promotionResult">
        <h2>Your Winning Promotion!</h2>
        <p id="promotionName">Promotion Name</p>
        <p id="promotionCode">Promo Code: <span id="promoCodeText"></span></p>
        <button id="copyBtn" onclick="copyFunction()">Copy Code</button>
    </div>

    <script src="js/app.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const promotions = <?= json_encode($activePromotions); ?>;
            const wheel = document.getElementById('wheel');
            const spinBtn = document.getElementById('spinBtn');
            const promotionResult = document.getElementById('promotionResult');
            const promotionName = document.getElementById('promotionName');
            const promoCodeText = document.getElementById('promoCodeText');
            let spinning = false; // To prevent multiple spins

            const memberId = <?= json_encode($memberId); ?>; // Inject memberId from PHP

            // Function to save spin results to localStorage
            const saveSpinResult = (promotion) => {
                const today = new Date().toISOString().split('T')[0];
                localStorage.setItem(`spinDate_${memberId}`, today);
                localStorage.setItem(`winningPromotionName_${memberId}`, promotion.NAME);
                localStorage.setItem(`winningPromotionCode_${memberId}`, promotion.CODE);
            };

            // Function to check if the user has spin today
            const hasSpinToday = () => {
                const lastSpinDate = localStorage.getItem(`spinDate_${memberId}`);
                const today = new Date().toISOString().split('T')[0];
                return lastSpinDate === today;
            };

            // Load previous results if the user has already spin
            if (hasSpinToday()) {
                spinBtn.style.display = 'none'; // Hide spin button
                const savedPromotionName = localStorage.getItem(`winningPromotionName_${memberId}`);
                const savedPromotionCode = localStorage.getItem(`winningPromotionCode_${memberId}`);

                // Display saved results
                promotionName.textContent = savedPromotionName || 'Your Winning Promotion!';
                promoCodeText.textContent = savedPromotionCode || 'No Code';
                promotionResult.style.display = 'block';
            }

            // Add spin functionality
            if (spinBtn) {
                spinBtn.addEventListener('click', () => {
            if (!spinning) {
                spinning = true;
                spinBtn.disabled = true; // Disable the button
                const randomDeg = Math.floor(Math.random() * 360) + 3600; // Random degree for spinning
                wheel.style.transform = `rotate(${randomDeg}deg)`;

                // Wait for the wheel to finish spinning and then show the result
                setTimeout(() => {
                    const finalAngle = randomDeg % 360; // Normalize the angle to 0-359
                    const segmentAngle = 360 / promotions.length; // Each segment's angle size
                    const adjustedAngle = (360 - finalAngle) + (segmentAngle / 2); // Adjust angle to point at top-center
                    const winnerIndex = Math.floor((adjustedAngle + segmentAngle / 2) % 360 / segmentAngle);

                    const winningPromotion = promotions[winnerIndex];

                    // Show the promotion details
                    promotionName.textContent = winningPromotion.NAME;
                    promoCodeText.textContent = winningPromotion.CODE;
                    promotionResult.style.display = 'block';
                    saveSpinResult(winningPromotion);
                }, 4000); // Match the spin duration
            }
        });
            }
        });
    </script>
</body>

</html>

<?php include '_foot.php'; ?>