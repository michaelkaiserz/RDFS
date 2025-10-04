<?php
class File {
    private $pdo;
    public $data = [];

    public function __construct($pdo) {
        $this->pdo = $pdo;
    }

    /**
     * Load a file's data from the database.
     *
     * @param int $file_id The ID of the file to load.
     * @return bool True on success, false on failure.
     */
    public function load($file_id) {
        $stmt = $this->pdo->prepare("SELECT * FROM files WHERE id = ?");
        $stmt->execute([$file_id]);
        $this->data = $stmt->fetch(PDO::FETCH_ASSOC);
        return (bool) $this->data;
    }

    /**
     * Get a specific piece of file data.
     *
     * @param string $key The key of the data to retrieve.
     * @return mixed|null The value or null if not found.
     */
    public function get($key) {
        return $this->data[$key] ?? null;
    }

    /**
     * Check if the file is owned by a specific user.
     *
     * @param int $user_id The user ID to check against.
     * @return bool
     */
    public function isOwnedBy($user_id) {
        return $this->get('owner_id') == $user_id;
    }

    /**
     * Get all files owned by a user, optionally in a specific folder.
     *
     * @param int $user_id The owner's ID.
     * @param int|null $parent_id The ID of the parent folder.
     * @param string $statusFilter SQL condition for file status.
     * @return array List of files.
     */
    public static function getUserFiles($pdo, $user_id, $parent_id = null, $statusFilter = "status != 'trash'") {
        $sql = "SELECT f.*, (fav.user_id IS NOT NULL) as is_favorited
                FROM files f
                LEFT JOIN favorites fav ON f.id = fav.file_id AND fav.user_id = ?
                WHERE f.owner_id = ? AND {$statusFilter}";
        $params = [$user_id, $user_id];

        if ($parent_id === null) {
            $sql .= " AND f.parent_id IS NULL";
        } else {
            $sql .= " AND f.parent_id = ?";
            $params[] = $parent_id;
        }

        $sql .= " ORDER BY f.is_folder DESC, f.filename ASC";

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Get all favorited files for a user.
     *
     * @param PDO $pdo The database connection.
     * @param int $user_id The user's ID.
     * @return array List of favorited files.
     */
    public static function getFavorites($pdo, $user_id) {
        $sql = "SELECT f.*, 1 as is_favorited
                FROM files f
                JOIN favorites fav ON f.id = fav.file_id
                WHERE fav.user_id = ? AND f.status != 'trash'
                ORDER BY f.is_folder DESC, f.filename ASC";

        $stmt = $pdo->prepare($sql);
        $stmt->execute([$user_id]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
?>