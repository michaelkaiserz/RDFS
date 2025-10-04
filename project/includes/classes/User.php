<?php
class User {
    private $pdo;
    public $data = [];

    public function __construct($pdo, $user_id = null) {
        $this->pdo = $pdo;
        if ($user_id) {
            $this->load($user_id);
        }
    }

    /**
     * Load a user's data from the database.
     *
     * @param int $user_id The ID of the user to load.
     * @return bool True on success, false on failure.
     */
    public function load($user_id) {
        $stmt = $this->pdo->prepare(
            "SELECT u.*, r.name as role_name, r.storage_limit_gb, r.max_upload_size_mb, r.is_admin
             FROM users u
             JOIN roles r ON u.role_id = r.id
             WHERE u.id = ?"
        );
        $stmt->execute([$user_id]);
        $this->data = $stmt->fetch(PDO::FETCH_ASSOC);
        return (bool) $this->data;
    }

    /**
     * Check if the user is loaded.
     *
     * @return bool
     */
    public function isLoaded() {
        return !empty($this->data);
    }

    /**
     * Load a user's data from the database by email.
     *
     * @param string $email The email of the user to load.
     * @return bool True on success, false on failure.
     */
    public function loadByEmail($email) {
        $stmt = $this->pdo->prepare(
            "SELECT u.*, r.name as role_name, r.storage_limit_gb, r.max_upload_size_mb, r.is_admin
             FROM users u
             JOIN roles r ON u.role_id = r.id
             WHERE u.email = ?"
        );
        $stmt->execute([$email]);
        $this->data = $stmt->fetch(PDO::FETCH_ASSOC);
        return (bool) $this->data;
    }

    /**
     * Get a specific piece of user data.
     *
     * @param string $key The key of the data to retrieve.
     * @return mixed|null The value or null if not found.
     */
    public function get($key) {
        return $this->data[$key] ?? null;
    }

    /**
     * Check if the user has admin privileges based on their role.
     *
     * @return bool
     */
    public function isAdmin() {
        return $this->get('is_admin') == 1;
    }

    /**
     * Placeholder for a more complex permission system.
     * For now, it can check simple role-based permissions.
     *
     * @param string $permission_name The name of the permission to check.
     * @return bool
     */
    public function hasPermission($permission_name) {
        switch ($permission_name) {
            case 'can_upload':
                // All users can upload by default, but this could be a role permission
                return true;
            case 'can_use_passwords_for_shares':
                // Example: only Pro and Admin users can password-protect shares
                return in_array($this->get('role_name'), ['Pro', 'Admin']);
            case 'can_access_admin_panel':
                return $this->isAdmin();
            default:
                return false;
        }
    }
}
?>