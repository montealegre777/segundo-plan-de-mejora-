<?php

class Database
{
    private $hostname = "127.0.0.1";
    private $database = "Montealegre_Angel";
    private $username = "root";
    private $password = "";          
    private $charset  = "utf8mb4";

    function conectar()
    {
        try {
            
            $dsn = "mysql:host={$this->hostname};dbname={$this->database};charset={$this->charset}";

            $options = [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,  // si hay error SQL lanza PDOException
                PDO::ATTR_EMULATE_PREPARES   => false,                  // sentencias preparadas reales (anti inyección)
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC         // resultados como array asociativo
            ];

            $pdo = new PDO($dsn, $this->username, $this->password, $options);
            return $pdo;

        } catch (PDOException $e) {
            // Mostrar el error en desarrollo
            echo '<strong>Error de Conexión:</strong> ' . $e->getMessage();
            echo '<br><strong>Código:</strong> ' . $e->getCode();
            exit;
        }
    }
}
?>