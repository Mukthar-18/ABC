<?php
/**
 * Smart College Management System - Database Class
 * Singleton pattern with prepared statements
 */

class Database
{
    private static $instance = null;
    private $connection;
    private $error;

    private function __construct()
    {
        $this->connect();
    }

    private function __clone() {}

    public function __wakeup()
    {
        throw new Exception("Cannot unserialize singleton");
    }

    private function connect()
    {
        try {
            mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
            $this->connection = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
            $this->connection->set_charset('utf8mb4');
        } catch (mysqli_sql_exception $e) {
            $this->error = 'Connection failed: ' . $e->getMessage();
            error_log($this->error);
            die('Database connection failed. Please try again later.');
        }
    }

    public static function getInstance()
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public function getConnection()
    {
        return $this->connection;
    }

    public function query($sql, $params = [])
    {
        try {
            $stmt = $this->prepare($sql, $params);
            $stmt->execute();
            return $stmt;
        } catch (mysqli_sql_exception $e) {
            error_log('Query error: ' . $e->getMessage());
            return false;
        }
    }

    public function prepare($sql, $params = [])
    {
        $stmt = $this->connection->prepare($sql);
        if ($stmt === false) {
            throw new Exception('Prepare failed: ' . $this->connection->error);
        }
        if (!empty($params)) {
            $types = '';
            $bindParams = [];
            foreach ($params as $param) {
                if (is_int($param)) {
                    $types .= 'i';
                } elseif (is_float($param)) {
                    $types .= 'd';
                } elseif (is_string($param)) {
                    $types .= 's';
                } else {
                    $types .= 'b';
                }
                $bindParams[] = $param;
            }
            $stmt->bind_param($types, ...$bindParams);
        }
        return $stmt;
    }

    public function fetchAll($sql, $params = [])
    {
        $stmt = $this->query($sql, $params);
        if ($stmt) {
            $result = $stmt->get_result();
            return $result->fetch_all(MYSQLI_ASSOC);
        }
        return [];
    }

    public function fetchOne($sql, $params = [])
    {
        $stmt = $this->query($sql, $params);
        if ($stmt) {
            $result = $stmt->get_result();
            return $result->fetch_assoc();
        }
        return null;
    }

    public function insert($table, $data)
    {
        $columns = implode(', ', array_keys($data));
        $placeholders = implode(', ', array_fill(0, count($data), '?'));
        $sql = "INSERT INTO {$table} ({$columns}) VALUES ({$placeholders})";
        $stmt = $this->query($sql, array_values($data));
        if ($stmt) {
            return $this->connection->insert_id;
        }
        return false;
    }

    public function update($table, $data, $where, $whereParams = [])
    {
        $setClause = implode(', ', array_map(function ($col) {
            return "{$col} = ?";
        }, array_keys($data)));

        $sql = "UPDATE {$table} SET {$setClause} WHERE {$where}";
        $params = array_merge(array_values($data), $whereParams);
        $stmt = $this->query($sql, $params);
        return $stmt && $stmt->affected_rows > 0;
    }

    public function delete($table, $where, $params = [])
    {
        $sql = "DELETE FROM {$table} WHERE {$where}";
        $stmt = $this->query($sql, $params);
        return $stmt && $stmt->affected_rows > 0;
    }

    public function getError()
    {
        return $this->error;
    }
}
