<?php
// classes/User.php
class User {
    private \PDO $pdo;

    public function __construct(PDO $pdo) {
        $this->pdo = $pdo;
    }

    /** Create a new user (register)
     *  Expects a raw password; hashes internally.
     *  Returns bool.
     */
    public function create(
        string $name,
        string $password,
        string $address,
        string $phone,
        string $email,
        int $is_admin = 0,
        string $province = 'ON'
    ): bool {
        $hashed = password_hash($password, PASSWORD_DEFAULT);

        $sql = "INSERT INTO users (name, password, address, phone, email, is_admin, province)
                VALUES (:name, :password, :address, :phone, :email, :is_admin, :province)";
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute([
            ':name'     => $name,
            ':password' => $hashed,
            ':address'  => $address,
            ':phone'    => $phone,
            ':email'    => $email,
            ':is_admin' => $is_admin ? 1 : 0,
            ':province' => $province,
        ]);
    }

    /** Check if an email is already registered */
    public function existsByEmail(string $email): bool {
        $stmt = $this->pdo->prepare("SELECT 1 FROM users WHERE email = :email LIMIT 1");
        $stmt->execute([':email' => $email]);
        return (bool)$stmt->fetchColumn();
    }

    /** Get user by email (for login) */
    public function getByEmail(string $email): ?array {
        $sql = "SELECT id, name, email, password, phone, address, is_admin, province
                FROM users
                WHERE email = :email
                LIMIT 1";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':email' => $email]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    /** Get a single user by ID */
    public function getById(int $id): ?array {
        $sql = "SELECT id, name, email, password, phone, address, is_admin, province
                FROM users
                WHERE id = :id
                LIMIT 1";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    /** Update a user (name, address, phone, email, province, is_admin, optional password)
     *  Pass $password = null if you don't want to change it.
     */
    public function update(
        int $id,
        string $name,
        string $address,
        string $phone,
        string $email,
        int $is_admin = 0,
        ?string $password = null,
        string $province = 'ON'
    ): bool {
        $fields = [
            'name = :name',
            'address = :address',
            'phone = :phone',
            'email = :email',
            'is_admin = :is_admin',
            'province = :province',
        ];
        $params = [
            ':name'     => $name,
            ':address'  => $address,
            ':phone'    => $phone,
            ':email'    => $email,
            ':is_admin' => $is_admin ? 1 : 0,
            ':province' => $province,
            ':id'       => $id,
        ];

        if (!empty($password)) {
            $fields[] = 'password = :password';
            $params[':password'] = password_hash($password, PASSWORD_DEFAULT);
        }

        $sql = "UPDATE users SET " . implode(', ', $fields) . " WHERE id = :id";
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute($params);
    }

    /** Update only profile fields commonly edited at checkout */
    public function updateProfileFields(
        int $id,
        string $name,
        string $phone,
        string $address,
        string $province = 'ON'
    ): bool {
        $sql = "UPDATE users
                SET name = :name, phone = :phone, address = :address, province = :province
                WHERE id = :id";
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute([
            ':name'     => $name,
            ':phone'    => $phone,
            ':address'  => $address,
            ':province' => $province,
            ':id'       => $id,
        ]);
    }

    /** Delete a user */
    public function delete(int $id): bool {
        $stmt = $this->pdo->prepare("DELETE FROM users WHERE id = :id");
        return $stmt->execute([':id' => $id]);
    }

    /** Get all users (avoid SELECT *; list explicit cols) */
    public function getAll(): array {
        $stmt = $this->pdo->query("SELECT id, name, email, phone, address, is_admin, province FROM users ORDER BY id DESC");
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    /** Build a safe session payload (use after login) */
    public static function sessionPayload(array $u): array {
        return [
            'id'       => (int)($u['id'] ?? 0),
            'name'     => $u['name']     ?? '',
            'email'    => $u['email']    ?? '',
            'phone'    => $u['phone']    ?? '',
            'address'  => $u['address']  ?? '',
            'province' => $u['province'] ?? 'ON',
        ];
    }
}
