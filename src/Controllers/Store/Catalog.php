<?php
namespace Controllers\Store;

use Controllers\PublicController;
use Dao\Products\Products as ProductsDao;
use Views\Renderer;

class Catalog extends PublicController
{
    public function run(): void
    {
        \Utilities\Site::addLink('public/css/store.css');
        $items = ProductsDao::getProducts('', 'ACT');
        foreach ($items as &$item) {
            foreach (['productName', 'productDescription', 'productImgUrl'] as $key) {
                $item[$key] = htmlspecialchars((string)$item[$key], ENT_QUOTES, 'UTF-8');
            }
            $item['productPrice'] = number_format((float)$item['productPrice'], 2, '.', ',');
        }
        unset($item);
        Renderer::render('store/catalog', ['products' => $items, 'hasProducts' => count($items) > 0]);
    }
}
