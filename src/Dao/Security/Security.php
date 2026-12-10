<?php
namespace Dao\Security;

if (version_compare(phpversion(), '7.4.0', '<')) {
        define('PASSWORD_ALGORITHM', 1);  //BCRYPT
} else {
    define('PASSWORD_ALGORITHM', '2y');  //BCRYPT
}
/*
usercod     bigint(10) AI PK
useremail   varchar(80)
username    varchar(80)
userpswd    varchar(128)
userfching  datetime
userpswdest char(3)
userpswdexp datetime
userest     char(3)
useractcod  varchar(128)
userpswdchg varchar(128)
usertipo    char(3)

 */

use Exception;

class Security extends \Dao\Table
{
    static public function getUsuarios($filter = "", $page = -1, $items = 0)
    {
        $sqlstr = "";
        if ($filter == "" && $page == -1 && $items == 0) {
            $sqlstr = "SELECT * FROM usuario;";
        } else {
            //TODO: Terminar consultas FACET
            if ($page = -1 and $items = 0) {
                $sqlstr = sprintf("SELECT * FROM usuarios %s;", $filter);
            } else {
                $offset = ($page -1 * $items);
                $sqlstr = sprintf(
                    "SELECT * FROM usuarios %s limit %d, %d;",
                    $filter,
                    $offset,
                    $items
                );
            }
        }
        return self::obtenerRegistros($sqlstr, array());
    }

    static public function newUsuario($email, $password, $fullName = "")
    {
        if (!\Utilities\Validators::IsValidEmail($email)) {
            throw new Exception("Correo no es válido");
        }
        if (!\Utilities\Validators::IsValidPassword($password)) {
            throw new Exception("Contraseña debe ser almenos 8 caracteres, 1 número, 1 mayúscula, 1 símbolo especial");
        }

        $newUser = self::_usuarioStruct();
        //Tratamiento de la Contraseña
        $hashedPassword = self::_hashPassword($password);

        unset($newUser["usercod"]);
        unset($newUser["userfching"]);
        unset($newUser["userpswdchg"]);

        $newUser["useremail"] = $email;
        $newUser["username"] = trim($fullName) !== "" ? trim($fullName) : explode("@", $email)[0];
        $newUser["userpswd"] = $hashedPassword;
        $newUser["userpswdest"] = Estados::ACTIVO;
        $newUser["userpswdexp"] = date('Y-m-d', time() + 7776000);  //(3*30*24*60*60) (m d h mi s)
        $newUser["userest"] = Estados::ACTIVO;
        $newUser["useractcod"] = hash("sha256", $email.time());
        $newUser["usertipo"] = UsuarioTipo::PUBLICO;

        $sqlIns = "INSERT INTO `usuario` (`useremail`, `username`, `userpswd`,
            `userfching`, `userpswdest`, `userpswdexp`, `userest`, `useractcod`,
            `userpswdchg`, `usertipo`)
            VALUES
            ( :useremail, :username, :userpswd,
            now(), :userpswdest, :userpswdexp, :userest, :useractcod,
            now(), :usertipo);";

        return self::executeNonQuery($sqlIns, $newUser);

    }

    static public function getUsuarioByEmail($email)
    {
        $sqlstr = "SELECT * from `usuario` where `useremail` = :useremail ;";
        $params = array("useremail"=>$email);

        return self::obtenerUnRegistro($sqlstr, $params);
    }

    static private function _saltPassword($password)
    {
        return hash_hmac(
            "sha256",
            $password,
            \Utilities\Context::getContextByKey("PWD_HASH")
        );
    }

    static private function _hashPassword($password)
    {
        return password_hash(self::_saltPassword($password), PASSWORD_ALGORITHM);
    }

    static public function verifyPassword($raw_password, $hash_password)
    {
        return password_verify(
            self::_saltPassword($raw_password),
            $hash_password
        );
    }


    static private function _usuarioStruct()
    {
        return array(
            "usercod"      => "",
            "useremail"    => "",
            "username"     => "",
            "userpswd"     => "",
            "userfching"   => "",
            "userpswdest"  => "",
            "userpswdexp"  => "",
            "userest"      => "",
            "useractcod"   => "",
            "userpswdchg"  => "",
            "usertipo"     => "",
        );
    }

    static public function getFeature($fncod)
    {
        $sqlstr = "SELECT * from funciones where fncod=:fncod;";
        $featuresList = self::obtenerRegistros($sqlstr, array("fncod"=>$fncod));
        return count($featuresList) > 0;
    }

    static public function addNewFeature($fncod, $fndsc, $fnest, $fntyp )
    {
        $sqlins = "INSERT INTO `funciones` (`fncod`, `fndsc`, `fnest`, `fntyp`)
            VALUES (:fncod , :fndsc , :fnest , :fntyp );";

        return self::executeNonQuery(
            $sqlins,
            array(
                "fncod" => $fncod,
                "fndsc" => $fndsc,
                "fnest" => $fnest,
                "fntyp" => $fntyp
            )
        );
    }

    static public function getFeatureByUsuario($userCod, $fncod)
    {
        $sqlstr = "select * from
        funciones_roles a inner join roles_usuarios b on a.rolescod = b.rolescod
        where a.fnrolest = 'ACT' and b.roleuserest='ACT' and b.usercod=:usercod
        and a.fncod=:fncod limit 1;";
        $resultados = self::obtenerRegistros(
            $sqlstr,
            array(
                "usercod"=> $userCod,
                "fncod" => $fncod
            )
        );
        return count($resultados) > 0;
    }

    static public function getRol($rolescod)
    {
        $sqlstr = "SELECT * from roles where rolescod=:rolescod;";
        $featuresList = self::obtenerRegistros($sqlstr, array("rolescod" => $rolescod));
        return count($featuresList) > 0;
    }

    static public function addNewRol($rolescod, $rolesdsc, $rolesest)
    {
        $sqlins = "INSERT INTO `roles` (`rolescod`, `rolesdsc`, `rolesest`)
        VALUES (:rolescod, :rolesdsc, :rolesest);";

        return self::executeNonQuery(
            $sqlins,
            array(
                "rolescod" => $rolescod,
                "rolesdsc" => $rolesdsc,
                "rolesest" => $rolesest
            )
        );
    }

    static public function isUsuarioInRol($userCod, $rolescod)
    {
        $sqlstr = "select * from roles a inner join
        roles_usuarios b on a.rolescod = b.rolescod where a.rolesest = 'ACT'
        and b.usercod=:usercod and a.rolescod=:rolescod limit 1;";
        $resultados = self::obtenerRegistros(
            $sqlstr,
            array(
                "usercod" => $userCod,
                "rolescod" => $rolescod
            )
        );
        return count($resultados) > 0;
    }

    static public function getRolesByUsuario($userCod)
    {
        $sqlstr = "select * from roles a inner join
        roles_usuarios b on a.rolescod = b.rolescod where a.rolesest = 'ACT'
        and b.usercod=:usercod;";
        $resultados = self::obtenerRegistros(
            $sqlstr,
            array(
                "usercod" => $userCod
            )
        );
        return $resultados;
    }

    static public function removeRolFromUser($userCod, $rolescod)
    {
        $sqldel = "UPDATE roles_usuarios set roleuserest='INA' 
        where rolescod=:rolescod and usercod=:usercod;";
        return self::executeNonQuery(
            $sqldel,
            array("rolescod"=>$rolescod, "usercod"=>$userCod)
        );
    }

    static public function removeFeatureFromRol($fncod, $rolescod)
    {
        $sqldel = "UPDATE funciones_roles SET fnrolest='INA'
        WHERE fncod=:fncod AND rolescod=:rolescod;";
        return self::executeNonQuery(
            $sqldel,
            array("fncod" => $fncod, "rolescod" => $rolescod)
        );
    }

    /** Lista los usuarios disponibles para asignar roles. */
    static public function getAllUsers()
    {
        $sql = "SELECT usercod, useremail, username, userest
                FROM usuario ORDER BY username, useremail;";
        return self::obtenerRegistros($sql, array());
    }

    /** Lista todos los roles registrados. */
    static public function getAllRoles()
    {
        $sql = "SELECT rolescod, rolesdsc, rolesest FROM roles
                ORDER BY rolesdsc, rolescod;";
        return self::obtenerRegistros($sql, array());
    }

    /** Lista las funciones registradas. */
    static public function getAllFeatures()
    {
        $sql = "SELECT fncod, fndsc, fnest, fntyp FROM funciones
                ORDER BY fndsc, fncod;";
        return self::obtenerRegistros($sql, array());
    }

    /** Devuelve los roles asignados a un usuario, activos e inactivos. */
    static public function getUserRoleAssignments($userCod)
    {
        $sql = "SELECT r.rolescod, r.rolesdsc, r.rolesest,
                       ur.roleuserest, ur.roleuserfch, ur.roleuserexp
                FROM roles_usuarios ur
                INNER JOIN roles r ON r.rolescod = ur.rolescod
                WHERE ur.usercod = :usercod
                ORDER BY r.rolesdsc, r.rolescod;";
        return self::obtenerRegistros($sql, array("usercod" => (int)$userCod));
    }

    /** Devuelve roles que el usuario todavía no tiene activos. */
    static public function getUnAssignedRoles($userCod)
    {
        $sql = "SELECT r.rolescod, r.rolesdsc
                FROM roles r
                WHERE r.rolesest = 'ACT'
                  AND NOT EXISTS (
                    SELECT 1 FROM roles_usuarios ur
                    WHERE ur.usercod = :usercod
                      AND ur.rolescod = r.rolescod
                      AND ur.roleuserest = 'ACT'
                  )
                ORDER BY r.rolesdsc, r.rolescod;";
        return self::obtenerRegistros($sql, array("usercod" => (int)$userCod));
    }

    /** Asigna un rol; si existía inactivo, lo reactiva. */
    static public function assignRoleToUser($userCod, $rolescod)
    {
        $sql = "INSERT INTO roles_usuarios
                    (usercod, rolescod, roleuserest, roleuserfch, roleuserexp)
                VALUES
                    (:usercod, :rolescod, 'ACT', NOW(), DATE_ADD(NOW(), INTERVAL 1 YEAR))
                ON DUPLICATE KEY UPDATE
                    roleuserest = 'ACT', roleuserfch = NOW(),
                    roleuserexp = DATE_ADD(NOW(), INTERVAL 1 YEAR);";
        return self::executeNonQuery($sql, array(
            "usercod" => (int)$userCod,
            "rolescod" => (string)$rolescod
        ));
    }

    /** Activa o inactiva la relación usuario-rol sin borrar el registro. */
    static public function setUserRoleStatus($userCod, $rolescod, $status)
    {
        $status = $status === 'ACT' ? 'ACT' : 'INA';
        $sql = "UPDATE roles_usuarios SET roleuserest = :status
                WHERE usercod = :usercod AND rolescod = :rolescod;";
        return self::executeNonQuery($sql, array(
            "status" => $status,
            "usercod" => (int)$userCod,
            "rolescod" => (string)$rolescod
        ));
    }

    /** Devuelve las funciones asignadas a un rol, activas e inactivas. */
    static public function getRoleFeatureAssignments($rolescod)
    {
        $sql = "SELECT f.fncod, f.fndsc, f.fnest, f.fntyp,
                       fr.fnrolest, fr.fnexp
                FROM funciones_roles fr
                INNER JOIN funciones f ON f.fncod = fr.fncod
                WHERE fr.rolescod = :rolescod
                ORDER BY f.fndsc, f.fncod;";
        return self::obtenerRegistros($sql, array("rolescod" => (string)$rolescod));
    }

    /** Devuelve funciones que el rol todavía no tiene activas. */
    static public function getUnAssignedFeatures($rolescod)
    {
        $sql = "SELECT f.fncod, f.fndsc, f.fntyp
                FROM funciones f
                WHERE f.fnest = 'ACT'
                  AND NOT EXISTS (
                    SELECT 1 FROM funciones_roles fr
                    WHERE fr.rolescod = :rolescod
                      AND fr.fncod = f.fncod
                      AND fr.fnrolest = 'ACT'
                  )
                ORDER BY f.fndsc, f.fncod;";
        return self::obtenerRegistros($sql, array("rolescod" => (string)$rolescod));
    }

    /** Asigna una función; si existía inactiva, la reactiva. */
    static public function assignFeatureToRole($fncod, $rolescod)
    {
        $sql = "INSERT INTO funciones_roles (rolescod, fncod, fnrolest, fnexp)
                VALUES (:rolescod, :fncod, 'ACT', DATE_ADD(NOW(), INTERVAL 1 YEAR))
                ON DUPLICATE KEY UPDATE
                    fnrolest = 'ACT', fnexp = DATE_ADD(NOW(), INTERVAL 1 YEAR);";
        return self::executeNonQuery($sql, array(
            "rolescod" => (string)$rolescod,
            "fncod" => (string)$fncod
        ));
    }

    /** Activa o inactiva la relación rol-función sin borrar el registro. */
    static public function setRoleFeatureStatus($fncod, $rolescod, $status)
    {
        $status = $status === 'ACT' ? 'ACT' : 'INA';
        $sql = "UPDATE funciones_roles SET fnrolest = :status
                WHERE fncod = :fncod AND rolescod = :rolescod;";
        return self::executeNonQuery($sql, array(
            "status" => $status,
            "fncod" => (string)$fncod,
            "rolescod" => (string)$rolescod
        ));
    }
    private function __construct()
    {
    }
    private function __clone()
    {
    }
}


?>
