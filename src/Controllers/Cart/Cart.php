<?php
namespace Controllers\Cart;

use Controllers\PublicController;
use Dao\Products\Products as ProductsDao;
use Views\Renderer;
use Utilities\Site;

class Cart extends PublicController
{
    public function run(): void
    {
        \Utilities\Site::addLink('public/css/store.css');
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }
        if (empty($_SESSION['cart_token'])) {
            $_SESSION['cart_token'] = bin2hex(random_bytes(32));
        }
        if (!isset($_SESSION['shopping_cart']) || !is_array($_SESSION['shopping_cart'])) {
            $_SESSION['shopping_cart'] = [];
        }
        if ($this->isPostBack()) {
            $token = (string)($_POST['token'] ?? '');
            if (!hash_equals($_SESSION['cart_token'], $token)) {
                Site::redirectTo('index.php?page=Cart_Cart&error=token');
            }
            $action = (string)($_POST['action'] ?? '');
            $id = filter_var($_POST['productId'] ?? null, FILTER_VALIDATE_INT);
            if ($id && $id > 0) {
                if ($action === 'remove') {
                    unset($_SESSION['shopping_cart'][$id]);
                } elseif ($action === 'update') {
                    $quantity = filter_var($_POST['quantity'] ?? null, FILTER_VALIDATE_INT);
                    if ($quantity && $quantity > 0 && $quantity <= 99) {
                        $_SESSION['shopping_cart'][$id] = $quantity;
                    } elseif ($quantity === 0) {
                        unset($_SESSION['shopping_cart'][$id]);
                    }
                }
            }
            Site::redirectTo('index.php?page=Cart_Cart');
        }
        $items = [];
        $total = 0;
        foreach ($_SESSION['shopping_cart'] as $id => $quantity) {
            $product = ProductsDao::getProductById((int)$id);
            if (!$product || $product['productStatus'] !== 'ACT') {
                unset($_SESSION['shopping_cart'][$id]);
                continue;
            }
            $quantity = max(1, min(99, (int)$quantity));
            $subtotal = (float)$product['productPrice'] * $quantity;
            $total += $subtotal;
            $items[] = [
                'productId' => (int)$product['productId'],
                'token' => $_SESSION['cart_token'],
                'productName' => htmlspecialchars((string)$product['productName'], ENT_QUOTES, 'UTF-8'),
                'productImgUrl' => htmlspecialchars((string)$product['productImgUrl'], ENT_QUOTES, 'UTF-8'),
                'productPrice' => number_format((float)$product['productPrice'], 2, '.', ','),
                'quantity' => $quantity,
                'subtotal' => number_format($subtotal, 2, '.', ',')
            ];
        }
        Renderer::render('cart/cart', [
            'items' => $items,
            'hasItems' => count($items) > 0,
            'total' => number_format($total, 2, '.', ','),
            'token' => $_SESSION['cart_token'],
            'added' => isset($_GET['added']),
            'error' => (string)($_GET['error'] ?? '')
        ]);
    }
}
