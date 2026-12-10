<?php
namespace Controllers\Usuarios;

use Controllers\PublicController;
use Dao\Usuarios\Usuarios as DataDao;
use Utilities\Site;
use Views\Renderer;

class Usuario extends PublicController
{
    private $mode = "INS";
    private $item = ["useremail"=>"", "username"=>"", "userest"=>"ACT", "usertipo"=>"PBL", "usercod"=>0];
    private $errors = [];

    public function run(): void
    {
        Site::addLink("public/css/ww-products.css");
        if (session_status() !== PHP_SESSION_ACTIVE) { session_start(); }
        if (empty($_SESSION["ww_usuarios_csrf"])) { $_SESSION["ww_usuarios_csrf"] = bin2hex(random_bytes(24)); }
        $csrf = $_SESSION["ww_usuarios_csrf"];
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
        if (!in_array($this->mode, ["INS","DSP","UPD","DEL"], true)) { Site::redirectTo("index.php?page=Usuarios_Usuarios&error=1"); return; }
        try {
            if ($this->mode !== "INS") {
                if ($id === "" || !ctype_digit($id) || (int)$id < 1) { throw new \RuntimeException("Código inválido"); }
                $stored = DataDao::getById((int)$id);
                if (!$stored) { throw new \RuntimeException("No existe ese registro"); }
                $this->item = $stored;
            }
            if ($this->isPostBack()) {
                if (!hash_equals($csrf, (string)($_POST["token"] ?? ""))) { throw new \RuntimeException("Token de formulario inválido"); }
                if ($this->mode === "DSP") { throw new \RuntimeException("No se puede modificar en modo detalles"); }
                if ($this->mode !== "DEL") {
        $this->item["useremail"] = trim((string)($_POST["useremail"] ?? ""));
        $this->item["username"] = trim((string)($_POST["username"] ?? ""));
        $this->item["userest"] = trim((string)($_POST["userest"] ?? ""));
        $this->item["usertipo"] = trim((string)($_POST["usertipo"] ?? ""));
        $password = (string)($_POST["password"] ?? "");
        if (!filter_var($this->item["useremail"], FILTER_VALIDATE_EMAIL) || strlen($this->item["useremail"]) > 80) { $this->errors["useremail_error"] = "Ingrese un correo válido (máx. 80 caracteres)."; }
        if ($this->item["username"] === "" || mb_strlen($this->item["username"]) > 80) { $this->errors["username_error"] = "Nombre completo es obligatorio (máx. 80 caracteres)."; }
        if (!in_array($this->item["userest"], ["ACT", "INA"], true)) { $this->errors["userest_error"] = "Seleccione un estado válido."; }
        if (!in_array($this->item["usertipo"], ["PBL", "ADM", "AUD"], true)) { $this->errors["usertipo_error"] = "Tipo de usuario no válido."; }
        if ($this->mode === "INS" && $password === "") { $this->errors["password_error"] = "La contraseña es obligatoria."; }
        if ($password !== "" && (strlen($password) < 8 || !preg_match('/[A-Z]/', $password) || !preg_match('/[0-9]/', $password) || !preg_match('/[^a-zA-Z0-9]/', $password))) { $this->errors["password_error"] = "Mínimo 8 caracteres, una mayúscula, un número y un símbolo."; }
                }
                if (!$this->errors) {
                    if ($this->mode === "INS") { DataDao::insert(["useremail"=>$this->item["useremail"], "username"=>$this->item["username"], "userest"=>$this->item["userest"], "usertipo"=>$this->item["usertipo"], "password"=>$password]); }
                    elseif ($this->mode === "UPD") { DataDao::update((int)$id, ["useremail"=>$this->item["useremail"], "username"=>$this->item["username"], "userest"=>$this->item["userest"], "usertipo"=>$this->item["usertipo"], "password"=>$password]); }
                    else { DataDao::delete((int)$id); }
                    Site::redirectTo("index.php?page=Usuarios_Usuarios&saved=1");
                    return;
                }
            }
        } catch (\Throwable $ex) {
            error_log($ex->getMessage());
            $error = "No se pudo completar la operación. Verifique los datos y las relaciones existentes.";
        }
        $readOnly = in_array($this->mode, ["DSP","DEL"], true);
        $data = [
            "FormTitle" => ["INS"=>"Agregar usuario","DSP"=>"Detalles de usuario","UPD"=>"Editar usuario","DEL"=>"Eliminar usuario"][$this->mode],
            "mode"=>$this->mode, "token"=>$csrf, "idUrl"=>rawurlencode($id),
            "showCommitBtn"=>$this->mode!=="DSP", "isDelete"=>$this->mode==="DEL",
            "readonly"=>$readOnly?"readonly":"", "disableFields"=>$readOnly?"disabled":"",
            "error"=>$error,
            "isInsert"=>$this->mode==="INS", "isEdit"=>$this->mode==="UPD"
        ];
        foreach ($this->item as $key=>$val) { $data[$key] = htmlspecialchars((string)($val ?? ""), ENT_QUOTES, "UTF-8"); }
        foreach ($this->errors as $key=>$val) { $data[$key] = htmlspecialchars($val, ENT_QUOTES, "UTF-8"); }
        foreach (["userest", "usertipo"] as $field) {
            foreach (["ACT","INA","PBL","ADM","AUD","CTR","MNU","FNC"] as $option) {
                $data[$field."_".strtolower($option)] = ($this->item[$field] ?? "") === $option ? "selected" : "";
            }
        }
        Renderer::render("usuarios/usuario", $data);
    }
}
