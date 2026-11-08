@include('pdf/fpdf182/fpdf')
<?php

class PDF extends FPDF
{
    protected $col = 0; // Current column
    protected $y0;      // Ordinate of column start

    function Header()
    {
        global $title;
        $this->SetFont('Arial','B',15);
        $w = $this->GetStringWidth($title) + 6;
        $this->SetX((210 - $w) / 2);
        $this->Cell($w, 5, '', 0, 1, 'C');
        $this->y0 = $this->GetY();
    }

    function Footer()
    {
        $this->SetY(-15);
        $this->SetFont('Arial','I',8);
        $this->SetTextColor(128);
        $this->Cell(0,10,'Page '.$this->PageNo(),0,0,'C');
    }

    function SetCol($col)
    {
        $this->col = $col;
        $x = 10 + $col * 97.5;
        $this->SetLeftMargin($x);
        $this->SetX($x);
    }

    function AcceptPageBreak()
    {
        if ($this->col < 1) {
            $this->SetCol($this->col + 1);
            $this->SetY($this->y0);
            return false;
        } else {
            $this->SetCol(0);
            return true;
        }
    }

    function ChapterBody($student, $examinfo, $school)
    {
        $this->SetFont('Times','',12);

        $imagePath = public_path('uploads/admin/'.$school->admitcard_image);
        $hasImage = file_exists($imagePath);

        foreach ($student as $row) {
            // Track Y before adding image
            $y = $this->GetY();
            $x = $this->GetX();

          
            if ($hasImage) {
                // Place image slightly above text (dynamic per record)
                $this->Image($imagePath, $x + 0, $y + 0, 70);
            }

            // Header for each student
            $this->SetFont('Times','B',1);
         
            $this->Cell(97.5,12,'',0,1,'L');

            $this->SetFont('Times','',10);
            $this->Cell(15,5,'Stu Id','L',0,'L');
            $this->Cell(68,5,': '.($row->student_id),'R',0,'L');
            $this->Cell(14.5,5,'',0,1,'L');

            $this->Cell(15,5,'Roll','L',0,'L');
            $this->Cell(24,5,': '.($row->roll),0,0,'L');
            $this->Cell(15,5,'Section',0,0,'L');
            $this->Cell(29,5,': '.($row->section->section_name),'R',0,'L');
            $this->Cell(14.5,5,'',0,1,'L');

            $this->Cell(15,5,'Name','L',0,'L');
            $this->Cell(68,5,substr(': '.($row->student->english_name),0,24),'R',0,'L');
            $this->Cell(14.5,5,'',0,1,'L');

            $this->Cell(15,5,'Class','BL',0,'L');
            $this->SetFont('Times','B',12);
            $this->Cell(24,5,': '.($row->department->department_name),'B',0,'L');
            $this->SetFont('Times','',12);
            $this->Cell(15,5,'Group','B',0,'L');
            $this->SetFont('Times','B',12);
            $this->Cell(29,5,': '.($row->faculty->faculty_name),'RB',0,'L');
            $this->Cell(14.5,5,'',0,1,'L');

            $this->Cell(15,5,'Class','BL',0,'L');
            $this->SetFont('Times','B',12);
            $this->Cell(24,5,': '.($row->department->department_name),'B',0,'L');
            $this->SetFont('Times','',12);
            $this->Cell(15,5,'Group','B',0,'L');
            $this->SetFont('Times','B',12);
            $this->Cell(29,5,': '.($row->faculty->faculty_name),'RB',0,'L');
            $this->Cell(14.5,5,'',0,1,'L');

            $this->Cell(15,5,'Class','BL',0,'L');
            $this->SetFont('Times','B',12);
            $this->Cell(24,5,': '.($row->department->department_name),'B',0,'L');
            $this->SetFont('Times','',12);
            $this->Cell(15,5,'Group','B',0,'L');
            $this->SetFont('Times','B',12);
            $this->Cell(29,5,': '.($row->faculty->faculty_name),'RB',0,'L');
            $this->Cell(14.5,5,'',0,1,'L');

             $this->Cell(15,5,'Class','BL',0,'L');
            $this->SetFont('Times','B',12);
            $this->Cell(24,5,': '.($row->department->department_name),'B',0,'L');
            $this->SetFont('Times','',12);
            $this->Cell(15,5,'Group','B',0,'L');
            $this->SetFont('Times','B',12);
            $this->Cell(29,5,': '.($row->faculty->faculty_name),'RB',0,'L');
            $this->Cell(14.5,5,'',0,1,'L');

             $this->Cell(15,5,'Class','BL',0,'L');
            $this->SetFont('Times','B',12);
            $this->Cell(24,5,': '.($row->department->department_name),'B',0,'L');
            $this->SetFont('Times','',12);
            $this->Cell(15,5,'Group','B',0,'L');
            $this->SetFont('Times','B',12);
            $this->Cell(29,5,': '.($row->faculty->faculty_name),'RB',0,'L');
            $this->Cell(14.5,5,'',0,1,'L');

             $this->Cell(15,5,'Class','BL',0,'L');
            $this->SetFont('Times','B',12);
            $this->Cell(24,5,': '.($row->department->department_name),'B',0,'L');
            $this->SetFont('Times','',12);
            $this->Cell(15,5,'Group','B',0,'L');
            $this->SetFont('Times','B',12);
            $this->Cell(29,5,': '.($row->faculty->faculty_name),'RB',0,'L');
            $this->Cell(14.5,5,'',0,1,'L');

            // Add gap before next record
            $this->Ln(7);
        }
    }

    function PrintChapter($student, $examinfo, $school)
    {
        $this->AddPage();
        $this->ChapterBody($student, $examinfo, $school);
    }
}

// Initialize PDF
$pdf = new PDF();
$pdf->SetFont('Courier','',14);
$title = 'SeatPlan';
$pdf->SetTitle($title);
$pdf->SetAuthor('Admin');

// Print student details
$pdf->PrintChapter($student, $examinfo, $school);

// Output PDF in browser
$pdf->Output($file, 'I');
exit;

?>
