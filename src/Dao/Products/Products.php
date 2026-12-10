<?php
namespace Dao\Products;

use Dao\Dao;

class Products
{
    public static function getProducts(string $search = "", string $status = "", string $order = "name_asc"): array
    {
        $orders = ["name_asc" => "productName ASC", "name_desc" => "productName DESC", "price_asc" => "productPrice ASC", "price_desc" => "productPrice DESC"];
        $sql = "SELECT productId, productName, productDescription, productPrice, productImgUrl, productStatus, productBrand, productModel, productCategory, productWarranty, productSpecifications FROM products WHERE 1=1";
        $params = [];
        if ($search !== "") { $sql .= " AND productName LIKE :search"; $params["search"] = "%" . $search . "%"; }
        if (in_array($status, ["ACT", "INA"], true)) { $sql .= " AND productStatus = :status"; $params["status"] = $status; }
        $sql .= " ORDER BY " . ($orders[$order] ?? $orders["name_asc"]);
        $stmt = Dao::getConn()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(\PDO::FETCH_ASSOC);
    }

    public static function getProductById(int $id)
    {
        $stmt = Dao::getConn()->prepare("SELECT productId, productName, productDescription, productPrice, productImgUrl, productStatus, productBrand, productModel, productCategory, productWarranty, productSpecifications FROM products WHERE productId = :id");
        $stmt->execute(["id" => $id]);
        return $stmt->fetch(\PDO::FETCH_ASSOC);
    }

    public static function insertProduct($name, $description, $price, $image, $status, $brand = "", $model = "", $category = "", $warranty = "", $specifications = ""): int
    {
        $stmt = Dao::getConn()->prepare("INSERT INTO products (productName, productDescription, productPrice, productImgUrl, productStatus, productBrand, productModel, productCategory, productWarranty, productSpecifications) VALUES (:name, :description, :price, :image, :status, :brand, :model, :category, :warranty, :specifications)");
        $stmt->execute(compact("name", "description", "price", "image", "status", "brand", "model", "category", "warranty", "specifications"));
        return $stmt->rowCount();
    }

    public static function updateProduct($id, $name, $description, $price, $image, $status, $brand = "", $model = "", $category = "", $warranty = "", $specifications = ""): int
    {
        $stmt = Dao::getConn()->prepare("UPDATE products SET productName=:name, productDescription=:description, productPrice=:price, productImgUrl=:image, productStatus=:status, productBrand=:brand, productModel=:model, productCategory=:category, productWarranty=:warranty, productSpecifications=:specifications WHERE productId=:id");
        $stmt->execute(compact("id", "name", "description", "price", "image", "status", "brand", "model", "category", "warranty", "specifications"));
        return $stmt->rowCount();
    }

    public static function deleteProduct($id): int
    {
        $stmt = Dao::getConn()->prepare("DELETE FROM products WHERE productId = :id");
        $stmt->execute(["id" => $id]);
        return $stmt->rowCount();
    }

    public static function getFeaturedProducts(): array { return array_slice(self::getProducts("", "ACT"), 0, 3); }
    public static function getNewProducts(): array { return array_slice(self::getProducts("", "ACT", "name_desc"), 0, 3); }
    public static function getDailyDeals(): array { return array_slice(self::getProducts("", "ACT", "price_asc"), 0, 3); }
}
