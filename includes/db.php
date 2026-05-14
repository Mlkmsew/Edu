<?php
class Database {
  
    private $host = "localhost";
    private $port = 3307;
    private $db_name = "eduflow_db";
    private $username = "root";
    private $password = "";
    public $conn;

    public function getConnection() {
        $this->conn = null;
        try {
            $this->conn = new PDO("mysql:host=" . $this->host . ";port=" . $this->port . ";dbname=" . $this->db_name, 
                                  $this->username, $this->password);
            $this->conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $this->conn->exec("set names utf8");
        } catch(PDOException $exception) {
            echo "Connection error: " . $exception->getMessage();
            exit();
        }

        ensureInstructorCourseAssignmentsTable($this->conn);
        return $this->conn;
    }
}

function ensureInstructorCourseAssignmentsTable(PDO $pdo) {
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS instructor_course_assignments (
            id int(11) NOT NULL AUTO_INCREMENT,
            instructor_id int(11) NOT NULL,
            course_id int(11) NOT NULL,
            dept_id int(11) NOT NULL,
            created_at timestamp NOT NULL DEFAULT current_timestamp(),
            PRIMARY KEY (id),
            UNIQUE KEY unique_instructor_course (instructor_id, course_id),
            KEY idx_course_id (course_id),
            KEY idx_dept_id (dept_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci
    ");

    $pdo->exec("
        INSERT IGNORE INTO instructor_course_assignments (instructor_id, course_id, dept_id)
        SELECT instructor_id, id, dept_id
        FROM courses
        WHERE instructor_id IS NOT NULL
    ");
}

function getDB() {
    $database = new Database();
    return $database->getConnection();
}
?>