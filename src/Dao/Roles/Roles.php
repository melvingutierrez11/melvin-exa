<?php
namespace Dao\Roles;

use Dao\Dao;

class Roles
{
    public static function listAll(string $search = "", string $status = ""): array
    {
        $sql = "SELECT `rolescod`, `rolesdsc`, `rolesest` FROM `roles` WHERE 1=1";
        $params = [];
        if ($search !== "") { $sql .= " AND (`rolescod` LIKE :s1 OR `rolesdsc` LIKE :s2)"; $params["s1"] = "%".$search."%"; $params["s2"] = "%".$search."%"; }
        if (in_array($status, ["ACT", "INA"], true)) { $sql .= " AND `rolesest` = :status"; $params["status"] = $status; }
        $sql .= " ORDER BY `rolescod` DESC";
        $stmt = Dao::getConn()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(\PDO::FETCH_ASSOC);
    }

    public static function getById($id)
    {
        $stmt = Dao::getConn()->prepare("SELECT `rolescod`, `rolesdsc`, `rolesest` FROM `roles` WHERE `rolescod` = :id");
        $stmt->execute(["id" => $id]);
        return $stmt->fetch(\PDO::FETCH_ASSOC);
    }

    public static function insert(array $data): int
    {
        $stmt = Dao::getConn()->prepare("INSERT INTO `roles` (`rolescod`, `rolesdsc`, `rolesest`) VALUES (:rolescod, :rolesdsc, :rolesest)");
        $stmt->execute($data);
        return (int)$stmt->rowCount();
    }

    public static function update($id, array $data): int
    {
        $data["pk"] = $id;
        $stmt = Dao::getConn()->prepare("UPDATE `roles` SET `rolesdsc`=:rolesdsc, `rolesest`=:rolesest WHERE `rolescod`=:pk");
        $stmt->execute($data);
        return (int)$stmt->rowCount();
    }

    public static function delete($id): int
    {
        $stmt = Dao::getConn()->prepare("DELETE FROM `roles` WHERE `rolescod` = :id");
        $stmt->execute(["id" => $id]);
        return (int)$stmt->rowCount();
    }
}
