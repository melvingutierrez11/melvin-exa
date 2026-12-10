<?php
namespace Controllers\Transactions;

use Controllers\PublicController;
use Dao\Transactions\Transactions as TransactionsDao;
use Utilities\Security;
use Utilities\Site;
use Views\Renderer;

class Detail extends PublicController
{
    public function run(): void
    {
        Site::addLink('public/css/store.css');
        if (!Security::isLogged()) {
            Site::redirectTo('index.php?page=Sec_Login');
        }

        $id = filter_var($_GET['transactionId'] ?? null, FILTER_VALIDATE_INT);
        if (!$id || $id < 1) {
            Site::redirectTo('index.php?page=Transactions_History');
        }

        $transaction = TransactionsDao::getByIdAndUser((int)$id, (int)Security::getUserId());
        if (!$transaction) {
            Site::redirectTo('index.php?page=Transactions_History');
        }

        foreach ($transaction['items'] as &$item) {
            $item['productName'] = htmlspecialchars((string)$item['productName'], ENT_QUOTES, 'UTF-8');
            $item['unitPrice'] = number_format((float)$item['unitPrice'], 2, '.', ',');
            $item['subtotal'] = number_format((float)$item['subtotal'], 2, '.', ',');
        }
        unset($item);

        $isApproved = $transaction['transactionStatus'] === 'APPROVED';
        Renderer::render('transactions/detail', [
            'transactionReference' => htmlspecialchars($transaction['transactionReference'], ENT_QUOTES, 'UTF-8'),
            'transactionDate' => date('d/m/Y H:i', strtotime($transaction['transactionDate'])),
            'customerEmail' => htmlspecialchars($transaction['customerEmail'], ENT_QUOTES, 'UTF-8'),
            'paymentMethod' => htmlspecialchars($transaction['paymentMethod'], ENT_QUOTES, 'UTF-8'),
            'statusLabel' => $isApproved ? 'Aprobado' : 'Rechazado',
            'statusClass' => $isApproved ? 'store-status-approved' : 'store-status-declined',
            'items' => $transaction['items'],
            'total' => number_format((float)$transaction['transactionTotal'], 2, '.', ',')
        ]);
    }
}
