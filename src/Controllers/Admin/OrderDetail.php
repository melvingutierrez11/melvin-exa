<?php
namespace Controllers\Admin;

use Controllers\PublicController;
use Dao\Transactions\Transactions as TransactionsDao;
use Utilities\Security;
use Utilities\Site;
use Views\Renderer;

class OrderDetail extends PublicController
{
    public function run(): void
    {
        if (!Security::isLogged() || !Security::isAuthorized(Security::getUserId(), 'Menu_ProductsAdmin', 'MNU')) {
            Site::redirectTo('index.php?page=NoAuth');
        }
        Site::addLink('public/css/admin-store.css');
        $id = filter_var($_GET['transactionId'] ?? null, FILTER_VALIDATE_INT);
        $transaction = $id && $id > 0 ? TransactionsDao::getById((int)$id) : false;
        if (!$transaction) { Site::redirectTo('index.php?page=Admin_Orders'); }
        foreach ($transaction['items'] as &$item) {
            $item['productName'] = htmlspecialchars((string)$item['productName'], ENT_QUOTES, 'UTF-8');
            $item['unitPrice'] = number_format((float)$item['unitPrice'], 2, '.', ',');
            $item['subtotal'] = number_format((float)$item['subtotal'], 2, '.', ',');
        }
        unset($item);
        $approved = $transaction['transactionStatus'] === 'APPROVED';
        Renderer::render('admin/order-detail', [
            'transactionReference'=>htmlspecialchars((string)$transaction['transactionReference'], ENT_QUOTES, 'UTF-8'),
            'customerName'=>htmlspecialchars((string)$transaction['customerName'], ENT_QUOTES, 'UTF-8'),
            'customerEmail'=>htmlspecialchars((string)$transaction['customerEmail'], ENT_QUOTES, 'UTF-8'),
            'transactionDate'=>date('d/m/Y H:i', strtotime($transaction['transactionDate'])),
            'paymentMethod'=>htmlspecialchars((string)$transaction['paymentMethod'], ENT_QUOTES, 'UTF-8'),
            'statusLabel'=>$approved?'Aprobado':'Rechazado', 'statusClass'=>$approved?'admin-approved':'admin-declined',
            'items'=>$transaction['items'], 'total'=>number_format((float)$transaction['transactionTotal'], 2, '.', ',')
        ]);
    }
}
