@include('pdf/fpdf182/fpdf')
   <?php

    function fpdf_watermark_image($sourcePath, $opacityPercent = 10)
    {
        static $cache = [];

        $cacheKey = $sourcePath . ':' . $opacityPercent;
        if (isset($cache[$cacheKey])) {
            return $cache[$cacheKey];
        }

        $info = @getimagesize($sourcePath);
        if (!$info) {
            return $sourcePath;
        }

        switch ($info[2]) {
            case IMAGETYPE_JPEG:
                $image = imagecreatefromjpeg($sourcePath);
                break;
            case IMAGETYPE_PNG:
                $image = imagecreatefrompng($sourcePath);
                break;
            case IMAGETYPE_GIF:
                $image = imagecreatefromgif($sourcePath);
                break;
            default:
                return $sourcePath;
        }

        if (!$image) {
            return $sourcePath;
        }

        $width = imagesx($image);
        $height = imagesy($image);
        $watermark = imagecreatetruecolor($width, $height);
        $white = imagecolorallocate($watermark, 255, 255, 255);
        imagefill($watermark, 0, 0, $white);
        imagecopymerge($watermark, $image, 0, 0, 0, 0, $width, $height, $opacityPercent);
        imagedestroy($image);

        $tmpPath = sys_get_temp_dir() . '/fpdf_wm_' . md5($cacheKey) . '.png';
        imagepng($watermark, $tmpPath);
        imagedestroy($watermark);

        $cache[$cacheKey] = $tmpPath;

        return $tmpPath;
    }

    $pdf = new FPDF();
    $pdf->AddPage();		
    $pdf->SetDrawColor(0, 0, 0); // Black border color
    $pdf->SetTextColor(0, 0, 0); // Black text color

    $school = $data['school'];
    $exam = $data['exam'];
    $student=$data['result'];
    $admit=$data['admit'];
    foreach($student as $row){
      $pdf->Cell(190,5,'',0,1);
      $cardStartY = $pdf->GetY();

      if(!empty($school->user->profile_picture) && file_exists(public_path('/uploads/admin/'.$school->user->profile_picture))) {
        $pdf->Image(public_path('uploads/admin/'.$school->user->profile_picture),15,17,-350);
        $pdf->Image(public_path('uploads/admin/'.$school->user->profile_picture),15,150,-350);
    }

      if(!empty($school->user->profile_picture) && file_exists(public_path('/uploads/admin/'.$school->user->profile_picture))) {
          $watermarkPath = fpdf_watermark_image(public_path('uploads/admin/'.$school->user->profile_picture), 10);
          $pdf->Image($watermarkPath, 65, $cardStartY + 30, 80);
      }

      if(!empty($school->headteacher_signature)){
          $pdf->Image(public_path('uploads/admin/'. $school->headteacher_signature),150,112,-200);
          $pdf->Image(public_path('uploads/admin/'. $school->headteacher_signature),150,245,-200);
      }
        // if($i % 2 != 0){
        //     if(empty($row[$i]->image)){
        //        }else{
        //     $pdf->Image('uploads/student/'.$row[$i]->image,165,150,-310);
        //       }
        //  }else{
        //       if(empty($row[$i]->image)){
        //        }else{
        //         $pdf->Image('uploads/student/'.$row[$i]->image,165,17,-310);
        //        } 
        //  }
      $pdf->Cell(190,4,'','LRT',1,'R');
      $pdf->SetFont('Times','',18);	
      $pdf->Cell(190,10,$school->english_name,'LR',1 , 'C' );
      $pdf->SetFont('Times','',16);	 
      $pdf->Cell(190,7,$school->short_address,'LR',1 , 'C' );
      $pdf->SetFont('Times','B',15);	    
      $pdf->Cell(190,7,'Admit Card','LR',1 ,'C' );  
      $pdf->SetFont('Times','',13);



      $pdf->Cell(5,5,'','L',0 , 'L' );  
      $pdf->Cell(25,5,'Name ',0,0 , 'L' );
      $pdf->Cell(95,5,': '.$row->student->english_name,0,0 , 'L' );
      $pdf->Cell(15,5,'Exam ',0,0 , 'L' );
      $pdf->Cell(50,5,': '.$exam->exam_name,'R',1, 'L' );	



       $pdf->Cell(5,5,'','L',0 , 'L' );  
       $pdf->Cell(25,5,'Roll ',0,0 , 'L' );
       $pdf->Cell(30,5,': '.$row->roll,0,0 , 'L' );
       $pdf->Cell(20,5,'Stu ID',0,0 , 'L' );
       $pdf->Cell(45,5,': '.$row->student->id,0,0 , 'L' );
       $pdf->Cell(15,5,'Class',0,0 , 'L' );
       $pdf->Cell(50,5,': '.$row->department->department_name,'R',1, 'L' );

       $pdf->Cell(5,5,'','L',0 , 'L' );  
       $pdf->Cell(25,5,'Section ',0,0 , 'L' );
       $pdf->Cell(30,5,': '.$row->section->section_name,0,0 , 'L' );
       $pdf->Cell(20,5,'Shift',0,0 , 'L' );
       $pdf->Cell(45,5,': '.$row->section->shift_name,0,0,'L' );
       $pdf->Cell(15,5,'Group',0,0 , 'L' );
       $pdf->Cell(50,5,': '.$row->faculty->faculty_name,'R',1, 'L' );

       $pdf->SetFont('Times','B',14);	
       $pdf->Cell(190,7,'Exam Routine','LR',1, 'C');

        $pdf->SetFont('Times','',11);	
        $pdf->Cell(18,5,'Date',1,0 , 'C' );
        $pdf->Cell(20,5,'Start Time',1,0 , 'C' );
        $pdf->Cell(20,5,'End Time',1,0 , 'C' );
        $pdf->Cell(37,5,'Subjects',1,0 , 'C' );
        $pdf->Cell(18,5,'Date',1,0 , 'C' );
        $pdf->Cell(20,5,'Start Time',1,0 , 'C' );
        $pdf->Cell(20,5,'End Time',1,0 , 'C' );
        $pdf->Cell(37,5,'Subjects',1,1, 'C' );

$totalLines = 16;
$halfWidth = 95;

for ($row = 0; $row < $totalLines / 2; $row++) {
    $leftIndex = $row * 2;
    $rightIndex = $leftIndex + 1;
    $leftData = null;
    $rightData = null;

    if (isset($admit[$leftIndex]) && !empty($admit[$leftIndex]->subject?->subject_name)) {
        $item = $admit[$leftIndex];
        $timeParts = explode('-', $item->time ?? '', 2);
        $leftData = [
            date('d/m/y', strtotime($item->date)),
            trim($timeParts[0] ?? ''),
            trim($timeParts[1] ?? ''),
            strlen($item->subject->subject_name) > 18
                ? substr($item->subject->subject_name, 0, 18) . '...'
                : $item->subject->subject_name,
        ];
    }

    if (isset($admit[$rightIndex]) && !empty($admit[$rightIndex]->subject?->subject_name)) {
        $item = $admit[$rightIndex];
        $timeParts = explode('-', $item->time ?? '', 2);
        $rightData = [
            date('d/m/y', strtotime($item->date)),
            trim($timeParts[0] ?? ''),
            trim($timeParts[1] ?? ''),
            strlen($item->subject->subject_name) > 18
                ? substr($item->subject->subject_name, 0, 18) . '...'
                : $item->subject->subject_name,
        ];
    }

    if (!$leftData && !$rightData) {
        $pdf->Cell(190, 5, '', 'LR', 1, 'L');
        continue;
    }

    $rowStartX = $pdf->GetX();

    if ($leftData) {
        $pdf->Cell(18, 5, $leftData[0], 1, 0, 'L');
        $pdf->Cell(20, 5, $leftData[1], 1, 0, 'L');
        $pdf->Cell(20, 5, $leftData[2], 1, 0, 'L');
        $pdf->Cell(37, 5, $leftData[3], 1, 0, 'L');

        if (!$rightData) {
            $pdf->Cell(95, 5, '', 'R', 1, 'L');
        }
    } elseif ($rightData) {
        $pdf->Cell(95, 5, '', 'L', 0, 'L');
        $pdf->SetX($rowStartX + $halfWidth);
    }

    if ($rightData) {
        $pdf->Cell(18, 5, $rightData[0], 1, 0, 'L');
        $pdf->Cell(20, 5, $rightData[1], 1, 0, 'L');
        $pdf->Cell(20, 5, $rightData[2], 1, 0, 'L');
        $pdf->Cell(37, 5, $rightData[3], 1, 1, 'L');
    }
}


        $pdf->Cell(190,5,'','RL',1);

            

            
      
                                    

        $pdf->Cell(190,10,'','LR',1);
        $pdf->SetFont('Times','',12);
        $pdf->Cell(170,5,'Principal(Incharge) Signature','L',0,'R');
        $pdf->Cell(20,5,'','R',1,'R');


         $pdf->Cell(190,3,'','LRB',1,'R');

         $pdf->Cell(100,10,'',0,0);
         $pdf->Cell(90,10,'',0,1,'R');

     }
        $pdf->Output('admitcard.pdf','I');
        exit;


?>