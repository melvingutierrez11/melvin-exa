<?php
namespace Controllers\Security;

use Controllers\PrivateController;
use Dao\Security\Security as SecurityDao;
use Views\Renderer;
use Utilities\Site;

/** Mantenimiento para asignar e inactivar roles de usuarios. */
class UserRoles extends PrivateController
{
    public function run(): void
    {
        Site::addLink("public/css/security-admin.css");
        if (empty($_SESSION["user_roles_csrf"])) {
            $_SESSION["user_roles_csrf"] = bin2hex(random_bytes(24));
        }
        $token = $_SESSION["user_roles_csrf"];
        $error = "";
        $saved = isset($_GET["saved"]);
        $users = array();
        $assignments = array();
        $availableRoles = array();
        $selectedUser = 0;

        try {
            $rawUsers = SecurityDao::getAllUsers();
            $requestedUser = (int)($_POST["userCod"] ?? $_GET["userCod"] ?? 0);
            if ($requestedUser > 0) {
                foreach ($rawUsers as $u) {
                    if ((int)$u["usercod"] === $requestedUser) {
                        $selectedUser = $requestedUser;
                        break;
                    }
                }
            }
            if ($selectedUser === 0 && count($rawUsers) > 0) {
                $selectedUser = (int)$rawUsers[0]["usercod"];
            }

            if ($this->isPostBack()) {
                if (!hash_equals($token, (string)($_POST["token"] ?? ""))) {
                    throw new \Exception("El formulario expiró. Recargue la página e inténtelo nuevamente.");
                }
                if ($selectedUser < 1) {
                    throw new \Exception("Seleccione un usuario válido.");
                }
                $action = (string)($_POST["action"] ?? "");
                if ($action === "assign") {
                    $roleCode = trim((string)($_POST["rolescod"] ?? ""));
                    if ($roleCode === "") {
                        throw new \Exception("Seleccione un rol para asignar.");
                    }
                    SecurityDao::assignRoleToUser($selectedUser, $roleCode);
                } elseif ($action === "status") {
                    $roleCode = trim((string)($_POST["rolescod"] ?? ""));
                    $newStatus = (string)($_POST["newStatus"] ?? "INA");
                    if ($roleCode === "" || !in_array($newStatus, array("ACT", "INA"), true)) {
                        throw new \Exception("La operación solicitada no es válida.");
                    }
                    SecurityDao::setUserRoleStatus($selectedUser, $roleCode, $newStatus);
                } else {
                    throw new \Exception("Acción no reconocida.");
                }
                Site::redirectTo("index.php?page=Security_UserRoles&userCod=" . $selectedUser . "&saved=1");
            }

            foreach ($rawUsers as $u) {
                $label = trim((string)$u["username"]);
                if ($label === "") { $label = (string)$u["useremail"]; }
                $users[] = array(
                    "usercod" => (int)$u["usercod"],
                    "userLabel" => htmlspecialchars($label . " — " . $u["useremail"] . " (#" . $u["usercod"] . ")", ENT_QUOTES, "UTF-8"),
                    "selected" => ((int)$u["usercod"] === $selectedUser) ? "selected" : ""
                );
            }
            if ($selectedUser > 0) {
                $assignments = SecurityDao::getUserRoleAssignments($selectedUser);
                $availableRoles = SecurityDao::getUnAssignedRoles($selectedUser);
            }
            foreach ($assignments as &$a) {
                $a["rolescod"] = htmlspecialchars((string)$a["rolescod"], ENT_QUOTES, "UTF-8");
                $a["rolesdsc"] = htmlspecialchars((string)$a["rolesdsc"], ENT_QUOTES, "UTF-8");
                $a["statusText"] = $a["roleuserest"] === "ACT" ? "Activo" : "Inactivo";
                $a["statusClass"] = $a["roleuserest"] === "ACT" ? "status-active" : "status-inactive";
                $a["newStatus"] = $a["roleuserest"] === "ACT" ? "INA" : "ACT";
                $a["actionLabel"] = $a["roleuserest"] === "ACT" ? "Inactivar" : "Activar";
            }
            unset($a);
            foreach ($availableRoles as &$r) {
                $r["rolescod"] = htmlspecialchars((string)$r["rolescod"], ENT_QUOTES, "UTF-8");
                $r["rolesdsc"] = htmlspecialchars((string)$r["rolesdsc"], ENT_QUOTES, "UTF-8");
            }
            unset($r);
        } catch (\Throwable $ex) {
            error_log($ex->getMessage());
            $error = htmlspecialchars($ex->getMessage(), ENT_QUOTES, "UTF-8");
        }

        Renderer::render("security-admin/user-roles", array(
            "users" => $users,
            "hasUsers" => count($users) > 0,
            "hasUser" => $selectedUser > 0,
            "userCod" => $selectedUser,
            "assignments" => $assignments,
            "hasAssignments" => count($assignments) > 0,
            "availableRoles" => $availableRoles,
            "hasAvailableRoles" => count($availableRoles) > 0,
            "token" => htmlspecialchars($token, ENT_QUOTES, "UTF-8"),
            "error" => $error,
            "hasError" => $error !== "",
            "saved" => $saved
        ));
    }
}
