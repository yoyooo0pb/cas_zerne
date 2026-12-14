<?php
// Connexion PDO unique à la base cas zerne
class Database
{
    private static ?PDO $pdo = null; 

    public static function getConnexion(): PDO
    {
        if (self::$pdo === null) {
            self::$pdo = new PDO(
                'mysql:host=localhost;dbname=caszerne;charset=utf8mb4',
                'root',   // utilisateur par défaut de XAMPP
                '',       // mot de passe vide par défaut
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, // pour que les erreurs SQL déclenchent et se voient
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, //résultats sous forme de tableau associatif
                ]
            );
        }
        return self::$pdo;
    }
}
