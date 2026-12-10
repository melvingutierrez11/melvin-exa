<?php
namespace Dao\Funciones;

use Dao\Dao;

class Funciones
{
    public static function listAll(string $search = "", string $status = ""): array
    {
        $sql = "SELECT `fncod`, `fndsc`, `fnest`, `fntyp` FROM `funciones` WHERE 1=1";
        $params = [];
        if ($search !== "") { $sql .= " AND (`fncod` LIKE :s1 OR `fndsc` LIKE :s2)"; $params["s1"] = "%".$search."%"; $params["s2"] = "%".$search."%"; }
        if (in_array($status, ["ACT", "INA"], true)) { $sql .= " AND `fnest` = :status"; $params["status"] = $status; }
        $sql .= " ORDER BY `fncod` DESC";
        $stmt = Dao::getConn()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(\PDO::FETCH_ASSOC);
    }

    public static function getById($id)
    {
        $stmt = Dao::getConn()->prepare("SELECT `fncod`, `fndsc`, `fnest`, `fntyp` FROM `funciones` WHERE `fncod` = :id");
        $stmt->execute(["id" => $id]);
        return $stmt->fetch(\PDO::FETCH_ASSOC);
    }

    public static function insert(array $data): int
    {
        $stmt = Dao::getConn()->prepare("INSERT INTO `funciones` (`fncod`, `fndsc`, `fnest`, `fntyp`) VALUES (:fncod, :fndsc, :fnest, :fntyp)");
        $stmt->execute($data);
        return (int)$stmt->rowCount();
    }

    public static function update($id, array $data): int
    {
        $data["pk"] = $id;
        $stmt = Dao::getConn()->prepare("UPDATE `funciones` SET `fndsc`=:fndsc, `fnest`=:fnest, `fntyp`=:fntyp WHERE `fncod`=:pk");
        $stmt->execute($data);
        return (int)$stmt->rowCount();
    }

    public static function delete($id): int
    {
        $stmt = Dao::getConn()->prepare("DELETE FROM `funciones` WHERE `fncod` = :id");
        $stmt->execute(["id" => $id]);
        return (int)$stmt->rowCount();
    }
}
