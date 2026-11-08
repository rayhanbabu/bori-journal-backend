<!DOCTYPE html>
<html>
<head>
<style>

	   td,table
             {
           border: 1px solid black;
		    border-collapse:collapse;
              color:black;
		   }

             table{
		      border: 4px dotted black; 
		   }


		td
		{
           padding:1px;
	     text-align:center;
	     font-family:Cambria,"Hoefler text","Liberation Serf",Times,"Times New Roman",serif;	
           font-size:16px;
           height:16px;						   
		} 
		 
		 th{
			 padding:2px;
			 text-align:left;
			 font-size:17px;
			 font-family:Cambria,"Hoefler text","Liberation Serf",Times,"Times New Roman",serif;
                height:30px;		
		  }
			
			th span{
		   margin-left:8px;
			}
	    #school{
		   font-size:19px;
		   text-align:center;
               padding:5px; 
               height:35px;
	   }	
	    #up{
		 font-size:16px;
		 text-align:center;
         padding:1px;

	   }		
    #exam{
	   font-size:16px;
	   text-align:center;
       padding:1px;
      }	

     #rightside{
       margin-left:10px;
       text-align:center;
     }
     
     #footer{
        height:75px;
        text-align:right;
        font-size:15px;
      }

      #headerhight{
         height:24px;
      }

      #leftside{
         text-align:left;
       }

       .page-break{
          page-break-after:always;
       }

       #sig{
          font-size:17px;
       }

       .water_mark {
       position: absolute;
       left:50px;
       top:180px;
       z-index: -1;
       opacity: .1;
     }	 
     
     .square-square{
  height: 15px;
  width: 15px;
  background-color:black;
  margin-left:12px;
}

.circle-circle {
  height: 15px;
  width: 15px;
  background-color: black;
  border-radius: 50%;
  margin-left:12px;
}

.triangle-up {
	width: 0;
	height: 0;
	border-left: 10px solid transparent;
	border-right: 10px solid transparent;
	border-bottom: 20px solid black;
     margin-left:12px;
}


 .signature {
       position: absolute;
       left:50px;
       top:690px;
       z-index: -1;
       opacity: .9;
     }	 
     

  </style>	   

</head>
<body>


@foreach($result as $row)
    
@if(!empty($school->user->profile_picture) && file_exists(public_path('/uploads/admin/'.$school->user->profile_picture)))
    <div class="water_mark">
        <img src="{{ public_path('/uploads/admin/'.$school->user->profile_picture) }}" style="width:600px; height:600px;" />
    </div>
@endif




<table>

      <tr>
          <th></th>
      <th colspan="2" rowspan="3" >
         @if(!empty($school->user->profile_picture) && file_exists(public_path('/uploads/admin/'.$school->user->profile_picture)))
          <img src="{{ public_path('/uploads/admin/'.$school->user->profile_picture) }}" style=" width:100px; height:100px; "/> 
         @endif
         </th> 
         <th id="school" colspan="9"> {{ strtoupper($school->english_name) }} </th>
         <th></th>
          <th></th>
      </tr>

      <tr>
         <th></th>
         <th id="up" colspan="9"> {{ $school->short_address }} </th>
         <th></th>
          <th></th>
      </tr>

      <tr>
         <th></th>
         <th id="up" colspan="9">{{$row->exam->exam_name}} {{$row->enroll->sessionyear->exam_year}} </th>
         <th></th>
          <th></th>
      </tr>
   
   

      <tr>
           <th></th>
           <th colspan="2"> Name</th>
           <th colspan="7">: {{$row->student->english_name}}</th>
           <th></th>
           <th colspan="3" rowspan="4"> <img src="{{ public_path('images/grade.jpg') }}" style="width:100px; height:120px; " /> </th>
         
      </tr>

      <tr>
           <th></th>
           <th colspan="2">Student ID</th>
           <th colspan="3">: {{$row->student->id}}</th>
           <th colspan="2">Roll</th>
           <th colspan="3">: {{$row->enroll->roll}}</th>
      </tr>

      <tr>
           <th></th>
           <th colspan="2"> Group/Faculty </th>
           <th colspan="3">: {{$row->enroll->faculty->faculty_name}}</th>
           <th colspan="2"> Class/Dept. </th>
           <th colspan="3">: {{$row->enroll->department->department_name}} </th>
      </tr>


       <tr>
           <th></th>
           <th colspan="2">Shift</th>
           <th colspan="3">: @if($row->enroll->level->level_name=="Primary") Morning @else Day @endif</th>
           <th colspan="2">Section</th>
           <th colspan="3">: {{$row->enroll->section->section_name}}</th>
      </tr>


      <tr>
           <th></th>
           <th colspan="3"> GPA</th>
           <th colspan="2">: {{$row->gpa}}</th>
           <th colspan="3"> Grade</th>
           <th >: {{$row->grade}}</th>
           <th></th>
           <th></th>
           <th></th>
           <th></th>
      </tr>


      <tr>
           <th></th>
           <th colspan="3">  @if($school->section_merit_label) {{$school->section_merit_label}}
             @endif </th>
           <th colspan="2">  @if($school->section_merit_status) : {{$row->merit_position}}
           @endif   </th>
           <th colspan="3"> @if($school->class_merit_label) {{$school->class_merit_label}}
           @endif</th>
           <th>  @if($school->class_merit_status) : {{$row->class_merit_position}}
           @endif   </th>
           <th></th>
           <th></th>
           <th></th>
           <th></th>
      </tr>

       @if($school->marksheet_attendance_show == 'Yes')
      <tr>
           <th></th>
           <th colspan="2"> Total Class </th>
           <th colspan="1"> : {{$row->total_class}} </th>
           <th colspan="4"> Presence of Class </th>
           <th>:  {{ ( ($row->total_class ?? 0) - ($row->absent_class ?? 0) ) }} </th>
           <th colspan="3" > Absence of Class</th>
           <th > : {{$row->absent_class}} </th>
           <th> </th>
      </tr>
      @else
       <tr>
           <th></th>
           <th colspan="2">  </th>
           <th colspan="1">  </th>
           <th colspan="4"> </th>
           <th> </th>
           <th colspan="3" > </th>
           <th >  </th>
           <th> </th>
      </tr>
      @endif


    
       
   

    

      <tr>
          <th width="15"></th> 
          <th width="15"></th>
          <th width="70"></th>
          <th width="50"></th>
          <th width="35"></th>
          <th width="20"></th>
          <th width="35"></th>
          <th width="30"></th>
          <th width="30"></th>
          <th width="30"></th>
          <th width="30"></th>
          <th width="30"></th>
          <th width="30"></th> 
          <th width="35"></th>
     </tr>

      <tr>
           <td colspan="2">Serial </td>
           <td id="leftside" colspan="4">Name of Subject</td>
           <td >CQ</td>
           <td >MCQ</td>
           <td >Practical</td>
            <td > CT</td>
           <td >Total</td>
           <td >Highest</td>
           <td >GPA</td>
           <td >Grade</td>
          
      </tr>

     


     @foreach($row->subject as $item)
           <tr>          
              <td  colspan="2">{{ $loop->iteration }}</td>  
              <td  id="leftside" colspan="4"> {{$item->subject->subject_name}} @if($item->enroll->additional_subject==$item->id)  (A.S.) @endif  </td>
              <td> @if($item->subject->input_lavel1) {{ formatGpa($item->level1_mark) }}  @endif </td>
              <td> @if($item->subject->input_lavel2) {{ formatGpa($item->level2_mark) }}  @endif </td>
              <td> @if($item->subject->input_lavel3) {{ formatGpa($item->level3_mark) }}  @endif </td>
              <td> @if($item->subject->input_lavel4) {{ formatGpa($item->level4_mark) }}  @endif </td>
              <td> @if($item->subject->subject_type == "Combined" && $item->subject->gpa_calculation == 0)  @else {{ formatGpa($item->total) }}  @endif   </td>
              <td> {{ formatGpa($item->highest_mark) }}   </td>
              <td> @if($item->subject->subject_type == "Combined" && $item->subject->gpa_calculation == 0)  @elseif($item->enroll->additional_subject==$item->id) {{ formatGpa($row->gpa_additional)}} @else {{ formatGpa($item->gpa) }}  @endif   </td>
              <td> @if($item->subject->subject_type == "Combined" && $item->subject->gpa_calculation == 0)  @elseif($item->enroll->additional_subject==$item->id) {{ formatGpa($item->gpa) }}-{{$item->grade }} @else {{ $item->grade }}  @endif   </td>
          </tr>
       @endforeach
      
   

     <tr>
          <td colspan="2"></td>
          <td id="leftside" colspan="4">Total Marks</td>
          <td  colspan="4"> {{$row->calculation_total_mark}} </td>
          <td></td>
          <td></td>
          <td></td>
           <td></td>
     </tr>

    

    

     

       @if($student_panel=='No')
         
     <tr>
       <th  colspan="5" > </th>
        <th colspan="5" > @if($school->marksheet_signature_show=='Yes')
            @if(!empty($school->headteacher_signature) && file_exists(public_path('/uploads/admin/'.$school->headteacher_signature)))
            <div class="signature12">
               <img src="{{ public_path('/uploads/admin/'.$school->headteacher_signature) }}" style="width:160px; height:80px;" />
            </div>
         @endif
         @endif  </th> 

         <th  colspan="4" > </th>
     </tr>

  <tr>
         <th></th>
         <th id="sig" colspan="4" >Class Teacher Signature</th>
          <th id="sig" colspan="5" >Head Teacher Signature</th>
          <th  id="sig" colspan="4" >Guardian Signature</th>
        
     </tr>

    @else 
       <tr>
              <th> </th>
              <th colspan="13" > NB: This system generates marksheets for students through the student panel</th> 
       </tr>
    @endif

</table>
  <div class="page-break"></div>

@endforeach  










</body>
</html>


