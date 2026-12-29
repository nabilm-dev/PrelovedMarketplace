<?php

namespace App\Core;

use PDO;

// OOP/PBO - Abstraction & Encapsulation: kelas abstrak induk untuk model dengan koneksi DB protected
abstract class BaseModel
{
    protected PDO $db;

    public function __construct()
    {
        $this->db = Database::getInstance()->getConnection();
    }

    protected function db(): Database
    {
        return Database::getInstance();
    }
}
