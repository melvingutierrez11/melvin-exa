<?php
namespace Controllers\Products;

use Controllers\PublicController;
use Dao\Products\Products as ProductsDao;
use Views\Renderer;
use Utilities\Site;

class Products extends PublicController
{
    public function run(): void
    {
        if (!\Utilities\Security::isLogged() || !\Utilities\Security::isAuthorized(\Utilities\Security::getUserId(), 'Menu_ProductsAdmin', 'MNU')) {
            Site::redirectTo('index.php?page=NoAuth');
        }
        Site::addLink("public/css/ww-products.css");
        $search = trim((string)($_GET["search"] ?? ""));
        $status = (string)($_GET["status"] ?? "");
        $order = (string)($_GET["order"] ?? "name_asc");
        try { $items = ProductsDao::getProducts($search, $status, $order); $error = ""; }
        catch (\Throwable $ex) { error_log($ex->getMessage()); $items=[]; $error="Error al consultar productos. Verifique la base de datos."; }
        $products = [];
        foreach ($items as $item) {
            foreach (["productName","productDescription","productImgUrl","productBrand","productCategory"] as $key) { $item[$key] = htmlspecialchars((string)$item[$key], ENT_QUOTES, "UTF-8"); }
            $item["statusLabel"] = $item["productStatus"] === "ACT" ? "Activo" : "Inactivo";
            $products[] = $item;
        }
        Renderer::render("products/products", ["products"=>$products, "hasProducts"=>count($products)>0, "error"=>$error, "saved"=>isset($_GET["saved"]),
            "search"=>htmlspecialchars($search, ENT_QUOTES,"UTF-8"), "status_act"=>$status==="ACT"?"selected":"", "status_ina"=>$status==="INA"?"selected":"",
            "order_name_asc"=>$order==="name_asc"?"selected":"", "order_name_desc"=>$order==="name_desc"?"selected":"",
            "order_price_asc"=>$order==="price_asc"?"selected":"", "order_price_desc"=>$order==="price_desc"?"selected":""]);
    }
}
