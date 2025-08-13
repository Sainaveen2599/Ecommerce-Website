<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

include '../includes/db.php';

$user_id = $_SESSION['user_id'];

// Add to cart
if (isset($_POST['add_to_cart'])) {
    $product_id = $_POST['product_id'];
    $quantity = isset($_POST['quantity']) ? (int)$_POST['quantity'] : 1;

    // Check if item already exists in cart
    $stmt = $conn->prepare("SELECT * FROM cart WHERE user_id = ? AND product_id = ?");
    $stmt->execute([$user_id, $product_id]);
    $cart_item = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($cart_item) {
        $new_quantity = $cart_item['quantity'] + $quantity;
        $stmt = $conn->prepare("UPDATE cart SET quantity = ? WHERE user_id = ? AND product_id = ?");
        $stmt->execute([$new_quantity, $user_id, $product_id]);
    } else {
        $stmt = $conn->prepare("INSERT INTO cart (user_id, product_id, quantity) VALUES (?, ?, ?)");
        $stmt->execute([$user_id, $product_id, $quantity]);
    }
}

// Update quantity
if (isset($_POST['update_quantity'])) {
    $product_id = $_POST['product_id'];
    $quantity = max(1, (int)$_POST['quantity']); // prevent zero or negative qty
    $stmt = $conn->prepare("UPDATE cart SET quantity = ? WHERE user_id = ? AND product_id = ?");
    $stmt->execute([$quantity, $user_id, $product_id]);
}

// Remove from cart
if (isset($_POST['remove_from_cart'])) {
    $product_id = $_POST['product_id'];
    $stmt = $conn->prepare("DELETE FROM cart WHERE user_id = ? AND product_id = ?");
    $stmt->execute([$user_id, $product_id]);
}

// Fetch cart items (including image)
$stmt = $conn->prepare("SELECT cart.product_id, products.name, products.price, products.image, cart.quantity 
                        FROM cart 
                        JOIN products ON cart.product_id = products.id 
                        WHERE cart.user_id = ?");
$stmt->execute([$user_id]);
$cart_items = $stmt->fetchAll(PDO::FETCH_ASSOC);

$total_cost = 0;
?>
<!DOCTYPE html>
<html>
<head>
    <title>Your Cart</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
</head>
<body class="bg-light">

<div class="container mt-5">
    <h2 class="mb-4 text-center">Your Cart</h2>
    <?php if (empty($cart_items)): ?>
        <p class="text-center">Your cart is empty.</p>
    <?php else: ?>
        <table class="table table-bordered bg-white">
            <tbody>
                <?php foreach ($cart_items as $item): 
                    $item_total = $item['price'] * $item['quantity'];
                    $total_cost += $item_total;
                ?>
                <tr>
                    <td class="align-middle" style="width: 80px;">
                        <img src="../uploads/<?= htmlspecialchars($item['image']); ?>" alt="<?= htmlspecialchars($item['name']); ?>" class="img-fluid" style="max-height: 50px;">
                    </td>
                    <td class="align-middle">
                        <strong><?= htmlspecialchars($item['name']); ?></strong><br>
                        $<?= number_format($item['price'], 2); ?> x <?= $item['quantity']; ?>
                    </td>
                    <td class="align-middle" style="width: 100px;">
                        <form method="POST" class="form-inline">
                            <input type="hidden" name="product_id" value="<?= $item['product_id']; ?>">
                            <input type="number" name="quantity" value="<?= $item['quantity']; ?>" class="form-control form-control-sm mr-2" min="1">
                            <button type="submit" name="update_quantity" class="btn btn-primary btn-sm">Update Quantity</button>
                        </form>
                    </td>
                    <td class="align-middle" style="width: 120px;">
                        <form method="POST">
                            <input type="hidden" name="product_id" value="<?= $item['product_id']; ?>">
                            <button type="submit" name="remove_from_cart" class="btn btn-danger btn-sm">Remove</button>
                        </form>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <div class="text-right">
            <h4>Total: <span class="text-primary">$<?= number_format($total_cost, 2); ?></span></h4>
        </div>
        <div class="mt-3 d-flex justify-content-between">
            <a href="shop.php" class="btn btn-success">Back to Shop</a>
            <a href="checkout.php" class="btn btn-warning">Proceed to Checkout</a>
        </div>
    <?php endif; ?>
</div>

</body>
</html>
