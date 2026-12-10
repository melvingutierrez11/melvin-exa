<?php
namespace Controllers;

use Dao\Products\Products as ProductsDao;
use Views\Renderer;

class HomeController extends PublicController
{
    public function run(): void
    {
        \Utilities\Site::addLink('public/css/store.css');
        $viewData = [];
        $viewData["productsOnSale"] = ProductsDao::getDailyDeals();
        $viewData["productsHighlighted"] = ProductsDao::getFeaturedProducts();
        $viewData["productsNew"] = ProductsDao::getNewProducts();
        foreach (["productsOnSale", "productsHighlighted", "productsNew"] as $group) {
            foreach ($viewData[$group] as &$product) {
                foreach (["productName", "productDescription", "productImgUrl"] as $field) {
                    $product[$field] = htmlspecialchars((string)$product[$field], ENT_QUOTES, "UTF-8");
                }
                $product["productPrice"] = number_format((float)$product["productPrice"], 2, ".", ",");
            }
            unset($product);
        }
        Renderer::render("home", $viewData);
    }
}
