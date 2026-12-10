<?php
namespace Controllers\Security;

use Controllers\PrivateController;
use Dao\Security\Security as SecurityDao;
use Views\Renderer;
use Utilities\Site;

/** Mantenimiento para asignar e inactivar funciones de roles. */
class RoleFunctions extends PrivateController
{
    public function run(): void
    {
        Site::addLink("public/css/security-admin.css");
        if (empty($_SESSION["role_functions_csrf"])) {
            $_SESSION["role_functions_csrf"] = bin2hex(random_bytes(24));
        }
        $token = $_SESSION["role_functions_csrf"];
        $error = "";
        $saved = isset($_GET["saved"]);
        $roles = array();
        $assignments = array();
        $availableFeatures = array();
        $selectedRole = "";

        try {
            $rawRoles = SecurityDao::getAllRoles();
            $requestedRole = trim((string)($_POST["rolescod"] ?? $_GET["rolescod"] ?? ""));
            foreach ($rawRoles as $r) {
                if ($r["rolescod"] === $requestedRole) {
                    $selectedRole = $requestedRole;
                    break;
                }
            }
            if ($selectedRole === "" && count($rawRoles) > 0) {
                $selectedRole = (string)$rawRoles[0]["rolescod"];
            }

            if ($this->isPostBack()) {
                if (!hash_equals($token, (string)($_POST["token"] ?? ""))) {
                    throw new \Exception("El formulario expiró. Recargue la página e inténtelo nuevamente.");
                }
                if ($selectedRole === "") {
                    throw new \Exception("Seleccione un rol válido.");
                }
                $action = (string)($_POST["action"] ?? "");
                if ($action === "assign") {
                    $featureCode = trim((string)($_POST["fncod"] ?? ""));
                    if ($featureCode === "") {
                        throw new \Exception("Seleccione una función para asignar.");
                    }
                    SecurityDao::assignFeatureToRole($featureCode, $selectedRole);
                } elseif ($action === "status") {
                    $featureCode = trim((string)($_POST["fncod"] ?? ""));
                    $newStatus = (string)($_POST["newStatus"] ?? "INA");
                    if ($featureCode === "" || !in_array($newStatus, array("ACT", "INA"), true)) {
                        throw new \Exception("La operación solicitada no es válida.");
                    }
                    SecurityDao::setRoleFeatureStatus($featureCode, $selectedRole, $newStatus);
                } else {
                    throw new \Exception("Acción no reconocida.");
                }
                Site::redirectTo("index.php?page=Security_RoleFunctions&rolescod=" . urlencode($selectedRole) . "&saved=1");
            }

            foreach ($rawRoles as $r) {
                $roles[] = array(
                    "rolescod" => htmlspecialchars((string)$r["rolescod"], ENT_QUOTES, "UTF-8"),
                    "roleLabel" => htmlspecialchars((string)$r["rolesdsc"] . " (" . $r["rolescod"] . ")", ENT_QUOTES, "UTF-8"),
                    "selected" => ((string)$r["rolescod"] === $selectedRole) ? "selected" : ""
                );
            }
            if ($selectedRole !== "") {
                $assignments = SecurityDao::getRoleFeatureAssignments($selectedRole);
                $availableFeatures = SecurityDao::getUnAssignedFeatures($selectedRole);
            }
            foreach ($assignments as &$a) {
                $a["fncod"] = htmlspecialchars((string)$a["fncod"], ENT_QUOTES, "UTF-8");
                $a["fndsc"] = htmlspecialchars((string)$a["fndsc"], ENT_QUOTES, "UTF-8");
                $a["fntyp"] = htmlspecialchars((string)$a["fntyp"], ENT_QUOTES, "UTF-8");
                $a["statusText"] = $a["fnrolest"] === "ACT" ? "Activo" : "Inactivo";
                $a["statusClass"] = $a["fnrolest"] === "ACT" ? "status-active" : "status-inactive";
                $a["newStatus"] = $a["fnrolest"] === "ACT" ? "INA" : "ACT";
                $a["actionLabel"] = $a["fnrolest"] === "ACT" ? "Inactivar" : "Activar";
            }
            unset($a);
            foreach ($availableFeatures as &$f) {
                $f["fncod"] = htmlspecialchars((string)$f["fncod"], ENT_QUOTES, "UTF-8");
                $f["fndsc"] = htmlspecialchars((string)$f["fndsc"], ENT_QUOTES, "UTF-8");
                $f["fntyp"] = htmlspecialchars((string)$f["fntyp"], ENT_QUOTES, "UTF-8");
            }
            unset($f);
        } catch (\Throwable $ex) {
            error_log($ex->getMessage());
            $error = htmlspecialchars($ex->getMessage(), ENT_QUOTES, "UTF-8");
        }

        Renderer::render("security-admin/role-functions", array(
            "roles" => $roles,
            "hasRoles" => count($roles) > 0,
            "hasRole" => $selectedRole !== "",
            "rolescod" => htmlspecialchars($selectedRole, ENT_QUOTES, "UTF-8"),
            "assignments" => $assignments,
            "hasAssignments" => count($assignments) > 0,
            "availableFeatures" => $availableFeatures,
            "hasAvailableFeatures" => count($availableFeatures) > 0,
            "token" => htmlspecialchars($token, ENT_QUOTES, "UTF-8"),
            "error" => $error,
            "hasError" => $error !== "",
            "saved" => $saved
        ));
    }
}
