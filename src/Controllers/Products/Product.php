<?php
namespace Controllers\Products;

use Controllers\PublicController;
use Dao\Products\Products as ProductsDao;
use Utilities\Site;
use Views\Renderer;

class Product extends PublicController
{
    private $mode = "DSP";
    private $product = ["productId"=>0,"productName"=>"","productDescription"=>"","productPrice"=>"","productImgUrl"=>"","productStatus"=>"ACT","productBrand"=>"","productModel"=>"","productCategory"=>"","productWarranty"=>"","productSpecifications"=>""];
    private $errors = [];
    private $csrf = "";

    public function run(): void
    {
        if (!\Utilities\Security::isLogged() || !\Utilities\Security::isAuthorized(\Utilities\Security::getUserId(), 'Menu_ProductsAdmin', 'MNU')) {
            Site::redirectTo('index.php?page=NoAuth');
        }
        Site::addLink("public/css/ww-products.css");
        if (session_status() !== PHP_SESSION_ACTIVE) { session_start(); }
        if (empty($_SESSION["product_csrf"])) { $_SESSION["product_csrf"] = bin2hex(random_bytes(24)); }
        $this->csrf = $_SESSION["product_csrf"];
        try {
            $this->mode = $_GET["mode"] ?? "DSP";
            if (!in_array($this->mode, ["DSP","INS","UPD","DEL"], true)) { throw new \Exception("Modalidad inválida"); }
            $id = filter_var($_GET["productId"] ?? null, FILTER_VALIDATE_INT);
            if ($this->mode !== "INS") {
                if (!$id || $id < 1) { throw new \Exception("Código de producto inválido"); }
                $stored = ProductsDao::getProductById((int)$id);
                if (!$stored) { throw new \Exception("No se encontró el producto"); }
                $this->product = $stored;
            }
            if ($this->isPostBack()) {
                if (!hash_equals($this->csrf, (string)($_POST["token"] ?? ""))) { throw new \Exception("Sesión de formulario inválida"); }
                if ($this->mode === "DSP") { throw new \Exception("No se permiten cambios en modo detalle"); }
                if ($this->mode !== "DEL") { $this->validateData(); }
                if (!$this->errors) {
                    if ($this->mode === "INS") { ProductsDao::insertProduct($this->product["productName"],$this->product["productDescription"],$this->product["productPrice"],$this->product["productImgUrl"],$this->product["productStatus"],$this->product["productBrand"],$this->product["productModel"],$this->product["productCategory"],$this->product["productWarranty"],$this->product["productSpecifications"]); }
                    if ($this->mode === "UPD") { ProductsDao::updateProduct($id,$this->product["productName"],$this->product["productDescription"],$this->product["productPrice"],$this->product["productImgUrl"],$this->product["productStatus"],$this->product["productBrand"],$this->product["productModel"],$this->product["productCategory"],$this->product["productWarranty"],$this->product["productSpecifications"]); }
                    if ($this->mode === "DEL") { ProductsDao::deleteProduct($id); }
                    Site::redirectTo("index.php?page=Products_Products&saved=1");
                }
            }
            $titles = ["DSP"=>"Detalles del producto", "INS"=>"Agregar producto", "UPD"=>"Editar producto", "DEL"=>"Eliminar producto"];
            $readOnly = in_array($this->mode, ["DSP","DEL"], true);
            $data = ["FormTitle"=>$titles[$this->mode], "mode"=>$this->mode, "product_xss_token"=>$this->csrf,
                "readonly"=>$readOnly ? "readonly" : "", "disableFields"=>$readOnly ? "disabled" : "", "showCommitBtn"=>$this->mode !== "DSP",
                "isDelete"=>$this->mode === "DEL"] + $this->escapeProduct($this->product, $this->errors);
            Renderer::render("products/product", $data);
        } catch (\Throwable $ex) {
            error_log($ex->getMessage());
            Site::redirectTo("index.php?page=Products_Products&error=1");
        }
    }

    private function validateData(): void
    {
        $this->product["productName"] = trim((string)($_POST["productName"] ?? ""));
        $this->product["productDescription"] = trim((string)($_POST["productDescription"] ?? ""));
        $rawPrice = trim((string)($_POST["productPrice"] ?? ""));
        $this->product["productPrice"] = $rawPrice;
        $this->product["productImgUrl"] = trim((string)($_POST["productImgUrl"] ?? ""));
        $this->product["productStatus"] = trim((string)($_POST["productStatus"] ?? ""));
        $this->product["productBrand"] = trim((string)($_POST["productBrand"] ?? ""));
        $this->product["productModel"] = trim((string)($_POST["productModel"] ?? ""));
        $this->product["productCategory"] = trim((string)($_POST["productCategory"] ?? ""));
        $this->product["productWarranty"] = trim((string)($_POST["productWarranty"] ?? ""));
        $this->product["productSpecifications"] = trim((string)($_POST["productSpecifications"] ?? ""));
        if ($this->product["productName"] === "" || mb_strlen($this->product["productName"]) > 150) { $this->errors["productName_error"] = "Ingrese un nombre (máximo 150 caracteres)."; }
        if ($this->product["productDescription"] === "") { $this->errors["productDescription_error"] = "La descripción es requerida."; }
        if (!is_numeric($rawPrice) || (float)$rawPrice <= 0) { $this->errors["productPrice_error"] = "Ingrese un precio mayor a cero."; }
        if ($this->product["productImgUrl"] === "" || !filter_var($this->product["productImgUrl"], FILTER_VALIDATE_URL) || !in_array(parse_url($this->product["productImgUrl"], PHP_URL_SCHEME), ["http", "https"], true)) { $this->errors["productImgUrl_error"] = "Ingrese una URL http(s) válida."; }
        if (!in_array($this->product["productStatus"], ["ACT", "INA"], true)) { $this->errors["productStatus_error"] = "Estado inválido."; }
        foreach (["productBrand" => 100, "productModel" => 100, "productCategory" => 100, "productWarranty" => 100] as $field => $max) {
            if (mb_strlen($this->product[$field]) > $max) { $this->errors[$field . "_error"] = "Máximo " . $max . " caracteres."; }
        }
        if (mb_strlen($this->product["productSpecifications"]) > 5000) { $this->errors["productSpecifications_error"] = "Máximo 5000 caracteres."; }
    }

    private function escapeProduct(array $p, array $errors): array
    {
        foreach (["productName", "productDescription", "productImgUrl", "productPrice", "productBrand", "productModel", "productCategory", "productWarranty", "productSpecifications"] as $key) { $p[$key] = htmlspecialchars((string)($p[$key] ?? ""), ENT_QUOTES, "UTF-8"); }
        foreach ($errors as $key => $msg) { $p[$key] = htmlspecialchars($msg, ENT_QUOTES, "UTF-8"); }
        $p["productStatus_act"] = ($p["productStatus"] ?? "") === "ACT" ? "selected" : "";
        $p["productStatus_ina"] = ($p["productStatus"] ?? "") === "INA" ? "selected" : "";
        return $p;
    }
}
