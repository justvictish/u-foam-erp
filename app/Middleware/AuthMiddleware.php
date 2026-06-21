<?php

class AuthMiddleware
{
    public static function check()
    {
        if(!isset($_SESSION['customer_id']))
        {
            header("Location: /login");
            exit;
        }
    }
}