<?php
class Result {
    private $conn;
    private $table_name = "results";

    public $id;
    public $student_id;
    public $subject_id;
    public $marks;
    public $exam_date;
    public $published;

    public function __construct($db) {
        $this->conn = $db;
    }

    public function create() {
        $query = "INSERT INTO " . $this->table_name . " 
                 (student_id, subject_id, marks, exam_date) 
                 VALUES (:student_id, :subject_id, :marks, :exam_date)";

        $stmt = $this->conn->prepare($query);

        $stmt->bindParam(":student_id", $this->student_id);
        $stmt->bindParam(":subject_id", $this->subject_id);
        $stmt->bindParam(":marks", $this->marks);
        $stmt->bindParam(":exam_date", $this->exam_date);

        if($stmt->execute()) {
            return true;
        }
        return false;
    }

    public function publish($id) {
        $query = "UPDATE " . $this->table_name . "
                 SET published = true 
                 WHERE id = :id";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":id", $id);

        if($stmt->execute()) {
            return true;
        }
        return false;
    }

    public function getStudentResults($student_id) {
        $query = "SELECT r.*, s.name as subject_name, s.code as subject_code 
                 FROM " . $this->table_name . " r
                 JOIN subjects s ON r.subject_id = s.id
                 WHERE r.student_id = :student_id AND r.published = true";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":student_id", $student_id);
        $stmt->execute();
        return $stmt;
    }
}
?> 