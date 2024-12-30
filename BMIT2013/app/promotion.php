<?php
$_title = 'Promotion Page';
include '_head.php';

// Fetch all active promotions
$activePromotionsQuery = "SELECT * FROM PROMOTION WHERE STATUS = 'Active' AND END_DATE >= CURDATE()";
$stmt = $db->prepare($activePromotionsQuery);
$stmt->execute();
$activePromotions = $stmt->fetchAll(PDO::FETCH_ASSOC);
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
    <h1>Limited Time Offers</h1>
    <div class="promo-wrapper">
        <div class="promo-container">
            <?php foreach ($activePromotions as $promotion): ?>
                <div class="promo-card">
                    <!-- top-->
                    <div class="promo-header">
                        <div class="gift-icon"><i class="fas fa-gift"></i></div>
                        <h2><?= htmlspecialchars($promotion['NAME']) ?></h2>
                    </div>

                    <!-- middle -->
                    <p class="promo-description"><?= htmlspecialchars($promotion['DESCRIPTION']) ?></p>

                    <!-- promo code and copy button -->
                    <div class="promo-code-container">
                        <div class="promo-code">
                            <?= htmlspecialchars($promotion['CODE']) ?>
                            <input type="text" class="code" value="<?= htmlspecialchars($promotion['CODE']) ?>" hidden>
                        </div>
                        <button class="copy-btn" onclick="copyFunction(this)">Copy</button>
                    </div>

                    <!-- bottom -->
                    <p class="promo-end-date">Ends on: <?= htmlspecialchars($promotion['END_DATE']) ?></p>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</body>
</html>

<script src="js/app.js"></script>
<?php include '_foot.php';
?>
