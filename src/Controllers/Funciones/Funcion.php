<?php
namespace Controllers\Funciones;

use Controllers\PublicController;
use Dao\Funciones\Funciones as DataDao;
use Utilities\Site;
use Views\Renderer;

class Funcion extends PublicController
{
    private $mode = "INS";
    private $item = ["fncod"=>"", "fndsc"=>"", "fnest"=>"ACT", "fntyp"=>"CTR"];
    private $errors = [];

    public function run(): void
    {
        Site::addLink("public/css/ww-products.css");
        if (session_status() !== PHP_SESSION_ACTIVE) { session_start(); }
        if (empty($_SESSION["ww_funciones_csrf"])) { $_SESSION["ww_funciones_csrf"] = bin2hex(random_bytes(24)); }
        $csrf = $_SESSION["ww_funciones_csrf"];
        // Demo only: these routes must not be available on a publicly hosted server.
        $remote = (string)($_SERVER["REMOTE_ADDR"] ?? "");
        if (!in_array($remote, ["127.0.0.1", "::1"], true)) {
            http_response_code(403);
            echo "Acceso local únicamente. Configure autenticación administrativa para producción.";
            return;
        }
        $this->mode = (string)($_GET["mode"] ?? "INS");
        $id = (string)($_GET["id"] ?? "");
        $error = "";
        if (!in_array($this->mode, ["INS","DSP","UPD","DEL"], true)) { Site::redirectTo("index.php?page=Funciones_Funciones&error=1"); return; }
        try {
            if ($this->mode !== "INS") {
                if ($id === "") { throw new \RuntimeException("Código inválido"); }
                $stored = DataDao::getById($id);
                if (!$stored) { throw new \RuntimeException("No existe ese registro"); }
                $this->item = $stored;
            }
            if ($this->isPostBack()) {
                if (!hash_equals($csrf, (string)($_POST["token"] ?? ""))) { throw new \RuntimeException("Token de formulario inválido"); }
                if ($this->mode === "DSP") { throw new \RuntimeException("No se puede modificar en modo detalles"); }
                if ($this->mode !== "DEL") {
        $this->item["fndsc"] = trim((string)($_POST["fndsc"] ?? ""));
        $this->item["fnest"] = trim((string)($_POST["fnest"] ?? ""));
        $this->item["fntyp"] = trim((string)($_POST["fntyp"] ?? ""));
        if ($this->mode === "INS") { $this->item["fncod"] = trim((string)($_POST["fncod"] ?? "")); }
        if ($this->mode === "INS" && ($this->item["fncod"] === "" || mb_strlen($this->item["fncod"]) > 255)) { $this->errors["fncod_error"] = "Código obligatorio (máx. 255 caracteres)."; }
        if ($this->item["fndsc"] === "" || mb_strlen($this->item["fndsc"]) > 255) { $this->errors["fndsc_error"] = "Descripción es obligatorio (máx. 255 caracteres)."; }
        if (!in_array($this->item["fnest"], ["ACT", "INA"], true)) { $this->errors["fnest_error"] = "Seleccione un estado válido."; }
        if (!in_array($this->item["fntyp"], ["CTR", "MNU", "FNC"], true)) { $this->errors["fntyp_error"] = "Tipo de función no válido."; }
                }
                if (!$this->errors) {
                    if ($this->mode === "INS") { DataDao::insert(["fndsc"=>$this->item["fndsc"], "fnest"=>$this->item["fnest"], "fntyp"=>$this->item["fntyp"] ,"fncod"=>$this->item["fncod"]]); }
                    elseif ($this->mode === "UPD") { DataDao::update($id, ["fndsc"=>$this->item["fndsc"], "fnest"=>$this->item["fnest"], "fntyp"=>$this->item["fntyp"] ,"fncod"=>$this->item["fncod"]]); }
                    else { DataDao::delete($id); }
                    Site::redirectTo("index.php?page=Funciones_Funciones&saved=1");
                    return;
                }
            }
        } catch (\Throwable $ex) {
            error_log($ex->getMessage());
            $error = "No se pudo completar la operación. Verifique los datos y las relaciones existentes.";
        }
        $readOnly = in_array($this->mode, ["DSP","DEL"], true);
        $data = [
            "FormTitle" => ["INS"=>"Agregar función","DSP"=>"Detalles de función","UPD"=>"Editar función","DEL"=>"Eliminar función"][$this->mode],
            "mode"=>$this->mode, "token"=>$csrf, "idUrl"=>rawurlencode($id),
            "showCommitBtn"=>$this->mode!=="DSP", "isDelete"=>$this->mode==="DEL",
            "readonly"=>$readOnly?"readonly":"", "disableFields"=>$readOnly?"disabled":"",
            "error"=>$error,
            "isInsert"=>$this->mode==="INS", "isEdit"=>$this->mode==="UPD"
        ];
        foreach ($this->item as $key=>$val) { $data[$key] = htmlspecialchars((string)($val ?? ""), ENT_QUOTES, "UTF-8"); }
        foreach ($this->errors as $key=>$val) { $data[$key] = htmlspecialchars($val, ENT_QUOTES, "UTF-8"); }
        foreach (["fnest", "fntyp"] as $field) {
            foreach (["ACT","INA","NRM","CNS","CLI","PBL","CTR","MNU","FNC"] as $option) {
                $data[$field."_".strtolower($option)] = ($this->item[$field] ?? "") === $option ? "selected" : "";
            }
        }
        Renderer::render("funciones/funcion", $data);
    }
}
