<?php
namespace Controllers\Funciones;

use Controllers\PublicController;
use Dao\Funciones\Funciones as DataDao;
use Utilities\Site;
use Views\Renderer;

class Funciones extends PublicController
{
    public function run(): void
    {
        Site::addLink("public/css/ww-products.css");
        $remote = (string)($_SERVER["REMOTE_ADDR"] ?? "");
        if (!in_array($remote, ["127.0.0.1", "::1"], true)) {
            http_response_code(403);
            echo "Acceso local únicamente. Configure autenticación administrativa para producción.";
            return;
        }
        $search = trim((string)($_GET["search"] ?? ""));
        $status = (string)($_GET["status"] ?? "");
        $error = "";
        try { $rows = DataDao::listAll($search, $status); }
        catch (\Throwable $ex) { error_log($ex->getMessage()); $rows = []; $error = "No fue posible consultar los registros."; }
        $items = [];
        foreach ($rows as $row) {
            foreach ($row as $key=>$val) { $row[$key] = htmlspecialchars((string)($val ?? ""), ENT_QUOTES, "UTF-8"); }
            $row["idUrl"] = rawurlencode((string)$row["fncod"]);
            $row["statusLabel"] = ($row["fnest"] ?? "") === "ACT" ? "Activo" : "Inactivo";
            $items[] = $row;
        }
        Renderer::render("funciones/funciones", [
            "items"=>$items, "hasItems"=>count($items)>0, "error"=>$error,
            "saved"=>isset($_GET["saved"]), "deleted"=>isset($_GET["deleted"]),
            "search"=>htmlspecialchars($search, ENT_QUOTES, "UTF-8"),
            "status_act"=>$status==="ACT"?"selected":"", "status_ina"=>$status==="INA"?"selected":""
        ]);
    }
}
