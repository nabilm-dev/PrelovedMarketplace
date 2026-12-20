<?php

namespace App\Core;

use PDO;

/**
 * [PBO/OOP] Inheritance & Encapsulation:
 * Parent class untuk seluruh Model agar mewarisi koneksi database ($db) tanpa duplikasi konstruktor.
 */
abstract class BaseModel
{
    protected PDO $db;

    public function __construct()
    {
        $this->db = Database::getInstance()->getConnection();
    }
}
