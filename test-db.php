<?php

require_once 'config/database.php';
require_once 'core/Database.php';

try {
    $db = DataBase::connect();

    echo "Database Connected Successfully";

} catch(Exception $e){

    echo $e->getMessage();
}