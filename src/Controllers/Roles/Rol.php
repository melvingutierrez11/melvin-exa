<?php
namespace Controllers\Roles;

use Controllers\PublicController;
use Dao\Roles\Roles as DataDao;
use Utilities\Site;
use Views\Renderer;

class Rol extends PublicController
{
    private $mode = "INS";
    private $item = ["rolescod"=>"", "rolesdsc"=>"", "rolesest"=>"ACT"];
    private $errors = [];

    public function run(): void
    {
        Site::addLink("public/css/ww-products.css");
        if (session_status() !== PHP_SESSION_ACTIVE) { session_start(); }
        if (empty($_SESSION["ww_roles_csrf"])) { $_SESSION["ww_roles_csrf"] = bin2hex(random_bytes(24)); }
        $csrf = $_SESSION["ww_roles_csrf"];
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
        if (!in_array($this->mode, ["INS","DSP","UPD","DEL"], true)) { Site::redirectTo("index.php?page=Roles_Roles&error=1"); return; }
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
        $this->item["rolesdsc"] = trim((string)($_POST["rolesdsc"] ?? ""));
        $this->item["rolesest"] = trim((string)($_POST["rolesest"] ?? ""));
        if ($this->mode === "INS") { $this->item["rolescod"] = trim((string)($_POST["rolescod"] ?? "")); }
        if ($this->mode === "INS" && ($this->item["rolescod"] === "" || mb_strlen($this->item["rolescod"]) > 128)) { $this->errors["rolescod_error"] = "Código obligatorio (máx. 128 caracteres)."; }
        if ($this->item["rolesdsc"] === "" || mb_strlen($this->item["rolesdsc"]) > 45) { $this->errors["rolesdsc_error"] = "Descripción es obligatorio (máx. 45 caracteres)."; }
        if (!in_array($this->item["rolesest"], ["ACT", "INA"], true)) { $this->errors["rolesest_error"] = "Seleccione un estado válido."; }
                }
                if (!$this->errors) {
                    if ($this->mode === "INS") { DataDao::insert(["rolesdsc"=>$this->item["rolesdsc"], "rolesest"=>$this->item["rolesest"] ,"rolescod"=>$this->item["rolescod"]]); }
                    elseif ($this->mode === "UPD") { DataDao::update($id, ["rolesdsc"=>$this->item["rolesdsc"], "rolesest"=>$this->item["rolesest"] ,"rolescod"=>$this->item["rolescod"]]); }
                    else { DataDao::delete($id); }
                    Site::redirectTo("index.php?page=Roles_Roles&saved=1");
                    return;
                }
            }
        } catch (\Throwable $ex) {
            error_log($ex->getMessage());
            $error = "No se pudo completar la operación. Verifique los datos y las relaciones existentes.";
        }
        $readOnly = in_array($this->mode, ["DSP","DEL"], true);
        $data = [
            "FormTitle" => ["INS"=>"Agregar rol","DSP"=>"Detalles de rol","UPD"=>"Editar rol","DEL"=>"Eliminar rol"][$this->mode],
            "mode"=>$this->mode, "token"=>$csrf, "idUrl"=>rawurlencode($id),
            "showCommitBtn"=>$this->mode!=="DSP", "isDelete"=>$this->mode==="DEL",
            "readonly"=>$readOnly?"readonly":"", "disableFields"=>$readOnly?"disabled":"",
            "error"=>$error,
            "isInsert"=>$this->mode==="INS", "isEdit"=>$this->mode==="UPD"
        ];
        foreach ($this->item as $key=>$val) { $data[$key] = htmlspecialchars((string)($val ?? ""), ENT_QUOTES, "UTF-8"); }
        foreach ($this->errors as $key=>$val) { $data[$key] = htmlspecialchars($val, ENT_QUOTES, "UTF-8"); }
        foreach (["rolesest"] as $field) {
            foreach (["ACT","INA","NRM","CNS","CLI","PBL","CTR","MNU","FNC"] as $option) {
                $data[$field."_".strtolower($option)] = ($this->item[$field] ?? "") === $option ? "selected" : "";
            }
        }
        Renderer::render("roles/rol", $data);
    }
}
