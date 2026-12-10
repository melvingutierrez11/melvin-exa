<?php
namespace Controllers\Transactions;

use Controllers\PublicController;
use Dao\Transactions\Transactions as TransactionsDao;
use Utilities\Security;
use Utilities\Site;
use Views\Renderer;

class History extends PublicController
{
    public function run(): void
    {
        Site::addLink('public/css/store.css');
        if (!Security::isLogged()) {
            Site::redirectTo('index.php?page=Sec_Login');
        }

        $transactions = TransactionsDao::getByUser((int)Security::getUserId());
        foreach ($transactions as &$transaction) {
            $transaction['transactionReference'] = htmlspecialchars((string)$transaction['transactionReference'], ENT_QUOTES, 'UTF-8');
            $transaction['transactionTotal'] = number_format((float)$transaction['transactionTotal'], 2, '.', ',');
            $transaction['transactionDate'] = date('d/m/Y H:i', strtotime($transaction['transactionDate']));
            $transaction['isApproved'] = $transaction['transactionStatus'] === 'APPROVED';
            $transaction['statusLabel'] = $transaction['isApproved'] ? 'Aprobado' : 'Rechazado';
            $transaction['statusClass'] = $transaction['isApproved'] ? 'store-status-approved' : 'store-status-declined';
        }
        unset($transaction);

        Renderer::render('transactions/history', [
            'transactions' => $transactions,
            'hasTransactions' => count($transactions) > 0
        ]);
    }
}
