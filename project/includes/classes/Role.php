<?php
class Role {
    private $pdo;
    public $data = [];

    public function __construct($pdo) {
        $this->pdo = $pdo;
    }

    /**
     * Load a role's data from the database.
     *
     * @param int $role_id The ID of the role to load.
     * @return bool True on success, false on failure.
     */
    public function load($role_id) {
        $stmt = $this->pdo->prepare("SELECT * FROM roles WHERE id = ?");
        $stmt->execute([$role_id]);
        $this->data = $stmt->fetch(PDO::FETCH_ASSOC);
        return (bool) $this->data;
    }

    /**
     * Get a specific piece of role data.
     *
     * @param string $key The key of the data to retrieve.
     * @return mixed|null The value or null if not found.
     */
    public function get($key) {
        return $this->data[$key] ?? null;
    }

    /**
     * Get all roles from the database.
     *
     * @param PDO $pdo The database connection.
     * @return array List of roles.
     */
    public static function getAllRoles($pdo) {
        $stmt = $pdo->query("SELECT * FROM roles ORDER BY id ASC");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
?>