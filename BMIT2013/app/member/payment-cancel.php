<?php
if ($_SESSION['member'] == null) {
    redirect('memberLogin.php');
}
echo "Payment cancelled....";
header("Refresh: 2; url=/member/checkout.php");
?>
