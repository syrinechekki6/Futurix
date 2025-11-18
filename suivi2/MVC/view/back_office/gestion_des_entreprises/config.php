<?php

class config{
    private static $pdo=null ;
    public static function get_connection(){
        if(!isset(self::$pdo)){
            try{
                $servername="127.0.0.1";
                $nombd="entreprise";
                $user="root";
                $pass="";
                self::$pdo=new PDO("mysql:host=$servername;dbname=$nombd",
                $user,$pass ,
                [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);

echo "bravoo";   
            }
            catch(Exception $e){
                die ("erreur".$e->getMessage());
            }
        }
        return self::$pdo;
    }
}
config::get_connection();

?>