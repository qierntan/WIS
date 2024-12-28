<?php
$_title = 'Wish List';
include '../_head.php';

// Fetch wishlist items for the logged-in user
$wishlistItems = [];
if (isset($_SESSION['member']['MEMBER_ID'])) {
    $stm = $db->prepare(
        '
        SELECT p.NAME, pi.IMAGE, p.PRODUCT_ID, p.countInStock
        FROM wishlist w
        INNER JOIN product p ON w.PRODUCT_ID = p.PRODUCT_ID
        JOIN productimage pi ON p.PRODUCT_ID = pi.PRODUCT_ID
        WHERE w.MEMBER_ID = ? AND pi.SEQUENCE = "head"'
    );
    $stm->execute([$_SESSION['member']['MEMBER_ID']]);
    $wishlistItems = $stm->fetchAll(PDO::FETCH_ASSOC);
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Wishlist</title>
    <link rel="stylesheet" href="/css/wishList.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css" rel="stylesheet">
</head>

<body>
    <div class="wishlist-container">
        <div class="wishlist-header">
            <h1>My Wishlist</h1>
        </div>

        <table class="wishlist-table">
            <thead>
            <tr>
                <th>Image</th>
                <th>Product Name</th>
                <th>Stock Status</th>
                <th>Action</th>
            </tr>
            </thead>
            <tbody>
            <?php if (!empty($wishlistItems)): ?>
                <?php foreach ($wishlistItems as $item): ?>
                <tr>
                    <td><img src="data:image/jpg;charset=utf8;base64,<?= base64_encode($item['IMAGE']); ?>" alt="<?= htmlspecialchars($item['NAME']); ?>" class="product-img" /></td>
                    <td><?= htmlspecialchars($item['NAME']); ?></td>
                    <td><?= $item['countInStock'] > 0 ? 'Available' : 'Out of Stock'; ?></td>
                    <td>
                    <button class="delete-btn" onclick="removeFromWishlist('<?= htmlspecialchars($item['PRODUCT_ID']); ?>')">
                        <i class="fas fa-trash"></i> Remove
                    </button>
                    </td>
                </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr>
                <td colspan="4" class="no-items">Your wishlist is empty.</td>
                </tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>

    <script>
        function removeFromWishlist(productId) {
            // Implement Remove from Wishlist functionality here (AJAX)
            if (confirm('Are you sure you want to remove this item from your wishlist?')) {
                alert(`Removing product with ID ${productId} from wishlist.`);
                // Reload page or update DOM after successful removal
            }
        }
    </script>
</body>

</html>

<?php
include '../_foot.php';
?>