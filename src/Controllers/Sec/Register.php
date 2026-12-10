<?php

namespace Controllers\Sec;

use Controllers\PublicController;
use \Utilities\Validators;
use Exception;

class Register extends PublicController
{
    private $txtName = "";
    private $txtLastName = "";
    private $txtEmail = "";
    private $txtPswd = "";
    private $errorEmail ="";
    private $errorName = "";
    private $errorLastName = "";
    private $errorPswd = "";
    private $hasErrors = false;
    public function run() :void
    {

        if ($this->isPostBack()) {
            $this->txtName = trim((string)($_POST["txtName"] ?? ""));
            $this->txtLastName = trim((string)($_POST["txtLastName"] ?? ""));
            $this->txtEmail = trim((string)($_POST["txtEmail"] ?? ""));
            $this->txtPswd = $_POST["txtPswd"];
            //validaciones
            if ($this->txtName === "" || mb_strlen($this->txtName) > 60) {
                $this->errorName = "Ingresa tu nombre.";
                $this->hasErrors = true;
            }
            if ($this->txtLastName === "" || mb_strlen($this->txtLastName) > 60) {
                $this->errorLastName = "Ingresa tu apellido.";
                $this->hasErrors = true;
            }
            if (!(Validators::IsValidEmail($this->txtEmail))) {
                $this->errorEmail = "El correo no tiene el formato adecuado";
                $this->hasErrors = true;
            }
            if (!Validators::IsValidPassword($this->txtPswd)) {
                $this->errorPswd = "La contraseña debe tener al menos 8 caracteres una mayúscula, un número y un caracter especial.";
                $this->hasErrors = true;
            }

            if (!$this->hasErrors) {
                try{
                    if (\Dao\Security\Security::newUsuario($this->txtEmail, $this->txtPswd, $this->txtName . " " . $this->txtLastName)) {
                        \Utilities\Site::redirectToWithMsg("index.php?page=sec_login", "¡Usuario Registrado Satisfactoriamente!");
                    }
                } catch (Error $ex){
                    die($ex);
                }
            }
        }
        $viewData = get_object_vars($this);
        \Views\Renderer::render("security/sigin", $viewData);
    }
}
?>
