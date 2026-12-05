<?php

require_once __DIR__ . '/env.php';

class Database
{
    public $conn;

    public function __construct()
    {
        $host = env('DB_HOST', 'localhost');
        $port = (int) env('DB_PORT', '3306');
        $username = env('DB_USER');
        $password = env('DB_PASSWORD', '');
        $database = env('DB_NAME', 'campushub');

        if ($username === null || $username === '') {
            error_log('CampusHub: DB_USER is not set. Copy .env.example to .env and fill it in.');
            throw new \RuntimeException('Database connection failed.');
        }

        try {
            $this->conn = new mysqli($host, $username, $password, $database, $port);

            if ($this->conn->connect_error) {
                throw new \RuntimeException('Database connection failed.');
            }

            $this->conn->set_charset('utf8mb4');
        } catch (mysqli_sql_exception $exception) {
            throw new \RuntimeException('Database connection failed.', 0, $exception);
        }
    }
}
