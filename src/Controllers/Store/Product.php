<?php
namespace Controllers\Store;

use Controllers\PublicController;
use Dao\Products\Products as ProductsDao;
use Views\Renderer;
use Utilities\Site;

class Product extends PublicController
{
    public function run(): void
    {
        \Utilities\Site::addLink('public/css/store.css');
        $id = filter_var($_GET['productId'] ?? null, FILTER_VALIDATE_INT);
        if (!$id || $id < 1) {
            Site::redirectTo('index.php?page=Store_Catalog');
        }
        $product = ProductsDao::getProductById((int)$id);
        if (!$product || $product['productStatus'] !== 'ACT') {
            Site::redirectTo('index.php?page=Store_Catalog');
        }
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }
        if (empty($_SESSION['cart_token'])) {
            $_SESSION['cart_token'] = bin2hex(random_bytes(32));
        }
        $message = '';
        if ($this->isPostBack()) {
            $token = (string)($_POST['token'] ?? '');
            if (!hash_equals($_SESSION['cart_token'], $token)) {
                $message = 'La sesión del formulario venció. Actualiza la página e inténtalo nuevamente.';
            } else {
                $quantity = filter_var($_POST['quantity'] ?? 1, FILTER_VALIDATE_INT);
                if (!$quantity || $quantity < 1 || $quantity > 99) {
                    $message = 'Selecciona una cantidad válida.';
                } else {
                    if (!isset($_SESSION['shopping_cart']) || !is_array($_SESSION['shopping_cart'])) {
                        $_SESSION['shopping_cart'] = [];
                    }
                    $current = (int)($_SESSION['shopping_cart'][$id] ?? 0);
                    $_SESSION['shopping_cart'][$id] = min(99, $current + $quantity);
                    Site::redirectTo('index.php?page=Cart_Cart&added=1');
                }
            }
        }
        $data = [
            'productId' => (int)$product['productId'],
            'productName' => htmlspecialchars((string)$product['productName'], ENT_QUOTES, 'UTF-8'),
            'productDescription' => nl2br(htmlspecialchars((string)$product['productDescription'], ENT_QUOTES, 'UTF-8')),
            'productPrice' => number_format((float)$product['productPrice'], 2, '.', ','),
             'productImgUrl' => htmlspecialchars((string)$product['productImgUrl'], ENT_QUOTES, 'UTF-8'),
            'productBrand' => htmlspecialchars((string)($product['productBrand'] ?? ''), ENT_QUOTES, 'UTF-8'),
            'productModel' => htmlspecialchars((string)($product['productModel'] ?? ''), ENT_QUOTES, 'UTF-8'),
            'productCategory' => htmlspecialchars((string)($product['productCategory'] ?? ''), ENT_QUOTES, 'UTF-8'),
            'productWarranty' => htmlspecialchars((string)($product['productWarranty'] ?? ''), ENT_QUOTES, 'UTF-8'),
            'productSpecifications' => nl2br(htmlspecialchars((string)($product['productSpecifications'] ?? ''), ENT_QUOTES, 'UTF-8')),
            'token' => $_SESSION['cart_token'],
            'message' => htmlspecialchars($message, ENT_QUOTES, 'UTF-8')
        ];
        Renderer::render('store/product', $data);
    }
}
