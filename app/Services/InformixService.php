<?php

namespace App\Services;

use PDO;

class InformixService
{
    protected $conn;

    public function __construct()
    {
        $this->conn = new PDO(
            "odbc:SINCE",
            "usud1",
            "usud11"
        );

        $this->conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    }

    public function query($sql, $params = [])
    {
        $stmt = $this->conn->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}