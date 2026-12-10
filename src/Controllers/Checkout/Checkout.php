<?php
namespace Controllers\Checkout;

use Controllers\PublicController;
use Dao\Products\Products as ProductsDao;
use Dao\Transactions\Transactions as TransactionsDao;
use Utilities\Security;
use Utilities\Site;
use Views\Renderer;

class Checkout extends PublicController
{
    public function run(): void
    {
        Site::addLink('public/css/store.css');

        if (!Security::isLogged()) {
            Site::redirectTo('index.php?page=Sec_Login');
        }

        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }

        if (empty($_SESSION['shopping_cart']) || !is_array($_SESSION['shopping_cart'])) {
            Site::redirectTo('index.php?page=Cart_Cart');
        }

        if (empty($_SESSION['payment_token'])) {
            $_SESSION['payment_token'] = bin2hex(random_bytes(32));
        }

        $items = [];
        $total = 0.0;
        $error = '';

        foreach ($_SESSION['shopping_cart'] as $id => $quantity) {
            $product = ProductsDao::getProductById((int)$id);
            $quantity = (int)$quantity;

            if (!$product || $product['productStatus'] !== 'ACT') {
                unset($_SESSION['shopping_cart'][$id]);
                continue;
            }
            if ($quantity < 1 || $quantity > 99) {
                $error = 'La cantidad de uno de los productos no es válida.';
                continue;
            }

            $subtotal = (float)$product['productPrice'] * $quantity;
            $total += $subtotal;
            $items[] = [
                'productId' => (int)$product['productId'],
                'productName' => htmlspecialchars((string)$product['productName'], ENT_QUOTES, 'UTF-8'),
                'productImgUrl' => htmlspecialchars((string)$product['productImgUrl'], ENT_QUOTES, 'UTF-8'),
                'unitPrice' => number_format((float)$product['productPrice'], 2, '.', ','),
                'quantity' => $quantity,
                'subtotal' => number_format($subtotal, 2, '.', ',')
            ];
        }

        if ($this->isPostBack()) {
            $token = (string)($_POST['token'] ?? '');
            if (!hash_equals($_SESSION['payment_token'], $token)) {
                $error = 'La solicitud venció. Actualiza la página e inténtalo nuevamente.';
            } else {
                $outcome = (string)($_POST['outcome'] ?? '');
                if (!in_array($outcome, ['APPROVED', 'DECLINED'], true)) {
                    $error = 'Selecciona una respuesta de pago válida.';
                } elseif (count($items) === 0) {
                    $error = 'No hay productos disponibles para procesar la compra.';
                } else {
                    try {
                        $user = Security::getUser();
                        $transactionId = TransactionsDao::create(
                            (int)$user['userId'],
                            (string)$user['userEmail'],
                            array_map(function ($item) {
                                return ['productId' => $item['productId'], 'quantity' => $item['quantity']];
                            }, $items),
                            $outcome
                        );

                        if ($outcome === 'APPROVED') {
                            $_SESSION['shopping_cart'] = [];
                        }
                        unset($_SESSION['payment_token']);
                        Site::redirectTo('index.php?page=Transactions_Detail&transactionId=' . $transactionId);
                    } catch (\Throwable $ex) {
                        $error = $ex->getMessage();
                    }
                }
            }
        }

        $user = Security::getUser();
        Renderer::render('checkout/simulated', [
            'items' => $items,
            'hasItems' => count($items) > 0,
            'total' => number_format($total, 2, '.', ','),
            'token' => $_SESSION['payment_token'],
            'email' => htmlspecialchars((string)($user['userEmail'] ?? ''), ENT_QUOTES, 'UTF-8'),
            'error' => htmlspecialchars($error, ENT_QUOTES, 'UTF-8')
        ]);
    }
}
