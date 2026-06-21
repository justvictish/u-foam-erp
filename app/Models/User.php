<?php

class User extends Model
{
    protected $table = 'customers';

    public function findByEmail($email)
    {
        $sql = "SELECT * FROM customers WHERE email = ? LIMIT 1";

        $stmt = $this->db->prepare($sql);

        $stmt->execute([$email]);

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function create($data)
    {
        $sql = "
        INSERT INTO customers
        (
            first_name,
            last_name,
            email,
            phone,
            password_hash
        )
        VALUES
        (
            ?, ?, ?, ?, ?
        )";

        $stmt = $this->db->prepare($sql);

        return $stmt->execute([
            $data['first_name'],
            $data['last_name'],
            $data['email'],
            $data['phone'],
            $data['password']
        ]);
    }
}