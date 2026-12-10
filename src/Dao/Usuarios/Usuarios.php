<?php
namespace Dao\Usuarios;

use Dao\Dao;

class Usuarios
{
    public static function listAll(string $search = "", string $status = ""): array
    {
        $sql = "SELECT `usercod`, `useremail`, `username`, `userest`, `usertipo` FROM `usuario` WHERE 1=1";
        $params = [];
        if ($search !== "") { $sql .= " AND (`useremail` LIKE :s1 OR `username` LIKE :s2)"; $params["s1"] = "%".$search."%"; $params["s2"] = "%".$search."%"; }
        if (in_array($status, ["ACT", "INA"], true)) { $sql .= " AND `userest` = :status"; $params["status"] = $status; }
        $sql .= " ORDER BY `usercod` DESC";
        $stmt = Dao::getConn()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(\PDO::FETCH_ASSOC);
    }

    public static function getById($id)
    {
        $stmt = Dao::getConn()->prepare("SELECT `usercod`, `useremail`, `username`, `userest`, `usertipo` FROM `usuario` WHERE `usercod` = :id");
        $stmt->execute(["id" => $id]);
        return $stmt->fetch(\PDO::FETCH_ASSOC);
    }

    public static function insert(array $data): int
    {
        $data["userpswd"] = self::hashPassword($data["password"]);
        unset($data["password"]);
        $data["pswdest"] = "ACT";
        $stmt = Dao::getConn()->prepare("INSERT INTO `usuario` (`useremail`, `username`, `userest`, `usertipo`, `userpswd`, `userfching`, `userpswdest`) VALUES (:useremail, :username, :userest, :usertipo, :userpswd, NOW(), :pswdest)");
        $stmt->execute($data);
        return (int)$stmt->rowCount();
    }

    public static function update($id, array $data): int
    {
        $data["pk"] = $id;
        $password = $data["password"] ?? "";
        unset($data["password"]);
        if ($password !== "") { $data["userpswd"] = self::hashPassword($password); }
        $sql = "UPDATE `usuario` SET `useremail`=:useremail, `username`=:username, `userest`=:userest, `usertipo`=:usertipo WHERE `usercod`=:pk";
        if ($password !== "") { $sql = str_replace(" WHERE `usercod`=:pk", ", `userpswd`=:userpswd WHERE `usercod`=:pk", $sql); }
        $stmt = Dao::getConn()->prepare($sql);
        $stmt->execute($data);
        return (int)$stmt->rowCount();
    }

    public static function delete($id): int
    {
        $stmt = Dao::getConn()->prepare("DELETE FROM `usuario` WHERE `usercod` = :id");
        $stmt->execute(["id" => $id]);
        return (int)$stmt->rowCount();
    }

    // Compatible with Dao\Security\Security::verifyPassword().
    private static function hashPassword(string $password): string
    {
        $peppered = hash_hmac("sha256", $password, \Utilities\Context::getContextByKey("PWD_HASH"));
        return password_hash($peppered, PASSWORD_BCRYPT);
    }
}
