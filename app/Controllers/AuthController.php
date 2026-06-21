<?php

class AuthController extends Controller
{
    private $user;

    public function __construct()
    {
        $this->user = new User();
    }

    public function login()
    {
        if($_SERVER['REQUEST_METHOD'] == 'POST')
        {
            $email = trim($_POST['email']);
            $password = trim($_POST['password']);

            $user = $this->user->findByEmail($email);

            if(!$user)
            {
                $_SESSION['error'] = "Invalid Email";
                header("Location: /login");
                exit;
            }

            if(password_verify($password,$user['password_hash']))
            {
                $_SESSION['customer_id'] = $user['id'];
                $_SESSION['customer_name'] =
                    $user['first_name'].' '.$user['last_name'];

                header("Location: /dashboard");
                exit;
            }

            $_SESSION['error'] = "Wrong Password";
            header("Location: /login");
        }

        require "../app/Views/auth/login.php";
    }

    public function register()
    {
        if($_SERVER['REQUEST_METHOD'] == 'POST')
        {
            $passwordHash = password_hash(
                $_POST['password'],
                PASSWORD_DEFAULT
            );

            $this->user->create([
                'first_name' => $_POST['first_name'],
                'last_name'  => $_POST['last_name'],
                'email'      => $_POST['email'],
                'phone'      => $_POST['phone'],
                'password'   => $passwordHash
            ]);

            header("Location: /login");
            exit;
        }

        require "../app/Views/auth/register.php";
    }

    public function logout()
    {
        session_destroy();

        header("Location: /");
        exit;
    }
}