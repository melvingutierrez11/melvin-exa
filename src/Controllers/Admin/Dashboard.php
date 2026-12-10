<?php
namespace Controllers\Admin;

use Controllers\PublicController;
use Dao\Transactions\Transactions as TransactionsDao;
use Dao\Products\Products as ProductsDao;
use Utilities\Security;
use Utilities\Site;
use Views\Renderer;

class Dashboard extends PublicController
{
    public function run(): void
    {
        if (!Security::isLogged() || !Security::isAuthorized(Security::getUserId(), 'Menu_ProductsAdmin', 'MNU')) {
            Site::redirectTo('index.php?page=NoAuth');
        }
        Site::addLink('public/css/admin-store.css');
        try {
            $summary = TransactionsDao::getDashboardSummary();
            $recent = array_slice(TransactionsDao::getAll(), 0, 6);
            $products = ProductsDao::getProducts('', 'ACT');
            foreach ($recent as &$row) {
                $row['transactionReference'] = htmlspecialchars((string)$row['transactionReference'], ENT_QUOTES, 'UTF-8');
                $row['customerName'] = htmlspecialchars((string)$row['customerName'], ENT_QUOTES, 'UTF-8');
                $row['transactionDate'] = date('d/m/Y H:i', strtotime($row['transactionDate']));
                $row['transactionTotal'] = number_format((float)$row['transactionTotal'], 2, '.', ',');
                $row['statusLabel'] = $row['transactionStatus'] === 'APPROVED' ? 'Aprobado' : 'Rechazado';
                $row['statusClass'] = $row['transactionStatus'] === 'APPROVED' ? 'admin-approved' : 'admin-declined';
            }
            unset($row);
            $summary['totalOrders'] = (int)($summary['totalOrders'] ?? 0);
            $summary['approvedOrders'] = (int)($summary['approvedOrders'] ?? 0);
            $summary['declinedOrders'] = (int)($summary['declinedOrders'] ?? 0);
            $summary['totalProducts'] = (int)($summary['totalProducts'] ?? 0);
            $summary['totalStock'] = (int)($summary['totalStock'] ?? 0);
            $summary['totalRevenue'] = number_format((float)($summary['totalRevenue'] ?? 0), 2, '.', ',');
            Renderer::render('admin/dashboard', ['summary'=>$summary, 'recent'=>$recent, 'hasRecent'=>count($recent)>0]);
        } catch (\Throwable $ex) {
            error_log($ex->getMessage());
            Renderer::render('admin/dashboard', ['summary'=>['totalOrders'=>0,'approvedOrders'=>0,'declinedOrders'=>0,'totalProducts'=>0,'totalStock'=>0,'totalRevenue'=>'0.00'], 'recent'=>[], 'hasRecent'=>false, 'error'=>'No fue posible cargar todos los indicadores.']);
        }
    }
}
