<?php

require_once __DIR__ . "/../config/Database.php";

// Abstract class sebagai induk seluruh model (inheritance).
abstract class Model
{
    protected PDO $db;

    public function __construct(?PDO $connection = null)
    {
        $this->db = $connection ?? (new Database())->getConnection();
    }

    protected function run(string $sql, array $params = []): PDOStatement
    {
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return $stmt;
    }
}