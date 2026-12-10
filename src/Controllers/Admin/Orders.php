<?php
namespace Controllers\Admin;

use Controllers\PublicController;
use Dao\Transactions\Transactions as TransactionsDao;
use Utilities\Security;
use Utilities\Site;
use Views\Renderer;

class Orders extends PublicController
{
    public function run(): void
    {
        if (!Security::isLogged() || !Security::isAuthorized(Security::getUserId(), 'Menu_ProductsAdmin', 'MNU')) {
            Site::redirectTo('index.php?page=NoAuth');
        }
        Site::addLink('public/css/admin-store.css');
        $status = (string)($_GET['status'] ?? '');
        if (!in_array($status, ['APPROVED', 'DECLINED'], true)) { $status = ''; }
        try {
            $orders = TransactionsDao::getAll($status);
            foreach ($orders as &$row) {
                $row['transactionReference'] = htmlspecialchars((string)$row['transactionReference'], ENT_QUOTES, 'UTF-8');
                $row['customerName'] = htmlspecialchars((string)$row['customerName'], ENT_QUOTES, 'UTF-8');
                $row['customerEmail'] = htmlspecialchars((string)$row['customerEmail'], ENT_QUOTES, 'UTF-8');
                $row['transactionDate'] = date('d/m/Y H:i', strtotime($row['transactionDate']));
                $row['transactionTotal'] = number_format((float)$row['transactionTotal'], 2, '.', ',');
                $row['statusLabel'] = $row['transactionStatus'] === 'APPROVED' ? 'Aprobado' : 'Rechazado';
                $row['statusClass'] = $row['transactionStatus'] === 'APPROVED' ? 'admin-approved' : 'admin-declined';
            }
            unset($row);
            Renderer::render('admin/orders', ['orders'=>$orders, 'hasOrders'=>count($orders)>0, 'status_all'=>$status===''?'selected':'', 'status_approved'=>$status==='APPROVED'?'selected':'', 'status_declined'=>$status==='DECLINED'?'selected':'']);
        } catch (\Throwable $ex) {
            error_log($ex->getMessage());
            Renderer::render('admin/orders', ['orders'=>[], 'hasOrders'=>false, 'status_all'=>'selected', 'status_approved'=>'', 'status_declined'=>'', 'error'=>'Error al consultar las transacciones.']);
        }
    }
}
