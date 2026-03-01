<?php
session_start();
if(!isset($_SESSION['student_id'])) {
    header("Location: ../admin/login.php");
    exit;
}

require_once('../vendor/autoload.php');
include_once '../config/database.php';

$database = new Database();
$db = $database->getConnection();

// Get student's results
$query = "SELECT r.*, s.name as subject_name, s.code as subject_code 
          FROM results r
          JOIN subjects s ON r.subject_id = s.id
          WHERE r.student_id = :student_id 
          AND r.published = true
          ORDER BY r.exam_date DESC, s.name";

$stmt = $db->prepare($query);
$stmt->bindParam(":student_id", $_SESSION['student_id']);
$stmt->execute();
$results = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Create new PDF document
class MYPDF extends \TCPDF {
    public function Header() {
        $this->SetFont('helvetica', 'B', 16);
        $this->Cell(0, 15, 'Result Management System', 0, false, 'C', 0, '', 0, false, 'M', 'M');
    }

    public function Footer() {
        $this->SetY(-15);
        $this->SetFont('helvetica', 'I', 8);
        $this->Cell(0, 10, 'Page '.$this->getAliasNumPage().'/'.$this->getAliasNbPages(), 0, false, 'C', 0, '', 0, false, 'T', 'M');
    }
}

// Create new PDF document
$pdf = new MYPDF(PDF_PAGE_ORIENTATION, PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);

// Set document information
$pdf->SetCreator(PDF_CREATOR);
$pdf->SetAuthor('Result Management System');
$pdf->SetTitle('Student Result');

// Set default header data
$pdf->SetHeaderData(PDF_HEADER_LOGO, PDF_HEADER_LOGO_WIDTH, PDF_HEADER_TITLE, PDF_HEADER_STRING);

// Set margins
$pdf->SetMargins(15, 25, 15);
$pdf->SetHeaderMargin(5);
$pdf->SetFooterMargin(10);

// Set auto page breaks
$pdf->SetAutoPageBreak(TRUE, 25);

// Add a page
$pdf->AddPage();

// Set font
$pdf->SetFont('helvetica', '', 12);

// Student Information
$pdf->SetFont('helvetica', 'B', 14);
$pdf->Cell(0, 10, 'Student Information', 0, 1, 'L');
$pdf->SetFont('helvetica', '', 12);
$pdf->Cell(40, 7, 'Name:', 0, 0);
$pdf->Cell(0, 7, $_SESSION['student_name'], 0, 1);
$pdf->Cell(40, 7, 'Class:', 0, 0);
$pdf->Cell(0, 7, $_SESSION['student_class'], 0, 1);
$pdf->Cell(40, 7, 'Roll Number:', 0, 0);
$pdf->Cell(0, 7, $_SESSION['student_roll'], 0, 1);

$pdf->Ln(10);

// Results
if($results) {
    $current_exam_date = null;
    foreach($results as $result) {
        if($current_exam_date != $result['exam_date']) {
            $current_exam_date = $result['exam_date'];
            
            $pdf->Ln(5);
            $pdf->SetFont('helvetica', 'B', 12);
            $pdf->Cell(0, 10, 'Exam Date: ' . date('d M Y', strtotime($result['exam_date'])), 0, 1, 'L');
            
            // Table Header
            $pdf->SetFont('helvetica', 'B', 11);
            $pdf->SetFillColor(240, 240, 240);
            $pdf->Cell(80, 7, 'Subject', 1, 0, 'C', 1);
            $pdf->Cell(30, 7, 'Code', 1, 0, 'C', 1);
            $pdf->Cell(30, 7, 'Marks', 1, 0, 'C', 1);
            $pdf->Cell(30, 7, 'Grade', 1, 1, 'C', 1);
        }
        
        // Calculate grade
        if($result['marks'] >= 90) $grade = 'A+';
        elseif($result['marks'] >= 80) $grade = 'A';
        elseif($result['marks'] >= 70) $grade = 'B';
        elseif($result['marks'] >= 60) $grade = 'C';
        elseif($result['marks'] >= 50) $grade = 'D';
        else $grade = 'F';
        
        $pdf->SetFont('helvetica', '', 11);
        $pdf->Cell(80, 7, $result['subject_name'], 1, 0, 'L');
        $pdf->Cell(30, 7, $result['subject_code'], 1, 0, 'C');
        $pdf->Cell(30, 7, $result['marks'], 1, 0, 'C');
        $pdf->Cell(30, 7, $grade, 1, 1, 'C');
    }
}

// Output the PDF
$pdf->Output('student_result.pdf', 'D'); 