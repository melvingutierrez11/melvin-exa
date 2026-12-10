<?php
namespace Controllers\Sec;

use Controllers\PublicController;
use Utilities\Validators;
use Views\Renderer;

class Profile extends PublicController
{
    public function run(): void
    {
        if (!\Utilities\Security::isLogged()) {
            \Utilities\Site::redirectTo("index.php?page=sec_login");
            return;
        }

        $user = \Utilities\Security::getUser();
        $parts = preg_split('/\s+/', trim((string)$user["userName"]), 2);
        $data = [
            "firstName" => $parts[0] ?? "",
            "lastName" => $parts[1] ?? "",
            "email" => $user["userEmail"],
            "message" => "",
            "error" => ""
        ];

        if ($this->isPostBack()) {
            $data["firstName"] = trim((string)($_POST["firstName"] ?? ""));
            $data["lastName"] = trim((string)($_POST["lastName"] ?? ""));
            $data["email"] = trim((string)($_POST["email"] ?? ""));
            $fullName = trim($data["firstName"] . " " . $data["lastName"]);

            if ($data["firstName"] === "" || $data["lastName"] === "") {
                $data["error"] = "Ingresa tu nombre y apellido.";
            } elseif (!Validators::IsValidEmail($data["email"])) {
                $data["error"] = "Ingresa un correo electrónico válido.";
            } else {
                $existing = \Dao\Security\Security::getUsuarioByEmail($data["email"]);
                if ($existing && (int)$existing["usercod"] !== (int)$user["userId"]) {
                    $data["error"] = "Ese correo ya está registrado.";
                } else {
                    \Dao\Security\Security::updateUsuarioProfile($user["userId"], $fullName, $data["email"]);
                    \Utilities\Security::login($user["userId"], $fullName, $data["email"]);
                    $data["message"] = "Tu perfil se actualizó correctamente.";
                }
            }
        }

        Renderer::render("security/profile", $data);
    }
}
