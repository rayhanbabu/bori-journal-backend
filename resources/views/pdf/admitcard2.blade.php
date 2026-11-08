<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title> Admit Card</title>
    <style>
        @page { margin: 20px; }
       body {
            font-family: sans-serif;
            font-size: 10px;
        } 

        h2 {
            text-align: center;
            margin-bottom: 10px;
        }

        /* Flex layout for rows */
        .row-container {
            display: flex;
            width: 100%;
            gap: 10px;
            margin-bottom: 10px;
            page-break-inside: avoid;
        }

        /* Each card takes 50% width */
        .seat-card {
            flex: 1;
            border: 1px solid #000;
            padding: 10px;
            border-radius: 5px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            box-sizing: border-box;
        }

        .card-header {
            text-align: center;
            margin-bottom: 8px;
        }

        .card-header img {
            max-width: 100%;
            max-height: 60px;
            object-fit: contain;
        }

        .seat-card table {
            width: 100%;
            border-collapse: collapse;
            flex-grow: 1;
        }

        .seat-card td {
            padding: 5px;
            vertical-align: top;
        }

        .label { width: 40%; font-weight: bold; }
        .value { width: 60%; }

        .footer {
            font-size: 9px;
            color: #666;
            margin-top: 8px;
            text-align: right;
        }

        .page-table {
            border: 1px solid #000;
            border-collapse: collapse;
        }

        .page-table td {
            padding: 2px;
            vertical-align: top;
        }

        .card-cell {
            position: relative;
            padding: 8px;
            vertical-align: top;
        }

        .water_mark {
            position: absolute;
            left: 110px;
            top: 80px;
            z-index: -1;
            opacity: .1;
        }

        .water_mark img {
            width: 200px;
            height: 200px;
        }
    </style>
</head>
<body>


   <table width="100%">
@foreach(collect($student->chunk(2)) as $subjectGroup)
      <tr> 
        @foreach($subjectGroup as $row)
         <td class="card-cell" width="50%">
            @if(!empty($school->user->profile_picture) && file_exists(public_path('/uploads/admin/'.$school->user->profile_picture)))
                <div class="water_mark">
                    <img src="{{ public_path('/uploads/admin/'.$school->user->profile_picture) }}" style="width:150px; height:150px;" />
                </div> 
            @endif
            <table class="page-table" width="100%" cellspacing="0" cellpadding="0">
                <tr>
                    <td colspan="4" class="card-header" style="text-align: center; height: 60px;">
                        @if(!empty($school->admitcard_image))
                          <img src="{{ public_path('uploads/admin/'.$school->admitcard_image) }}" alt="Header Image">
                        @else
                             <br><br>
                            <strong>{{ $school->english_name ?? 'School Name' }}</strong><br>
                            <strong>{{ $school->short_address ?? 'Address' }}</strong>

                        @endif
                    </td>
                </tr>

                <tr>
                    <td  width="45"></td>
                    <td  width="75" ></td>
                    <td  width="40"></td>
                    <td  width="80" ></td>
                </tr>

                 <tr>
                    <td colspan="4" align="center" style="color: green; font-size: 14px;">Admit Card</td>
                </tr>

                  <tr>
                    <td colspan="4" align="center" style="font-size: 14px;"> {{$examinfo?->exam_full_name}} {{$row->sessionyear->exam_year}} </td>
                </tr>

                <tr>
                    <td class="label">  &nbsp; Name</td>
                    <td colspan="3" class="value">: {{ $row->student->english_name ?? '' }}</td>

                </tr>
                <tr>
                    <td class="label">  &nbsp; Roll</td>
                    <td class="value">: {{ $row->roll ?? '' }}</td>
                    <td class="label">  &nbsp; Student ID</td>
                    <td class="value">: {{ $row->student->id ?? '' }}</td>
                </tr>
              
                <tr>
                    <td class="label">  &nbsp; Class/ Dept </td>
                    <td class="value">: {{ $row->department->department_name ?? '' }}</td>
                    <td class="label">  &nbsp;Section</td>
                    <td class="value">: {{ $row->section->section_name ?? '' }}</td>
                </tr>
                <tr>
                    <td class="label">  &nbsp; Group</td>
                    <td class="value">: {{ $row->faculty->faculty_name ?? '' }}</td>

                    <td class="label">  &nbsp; Shift</td>
                    <td class="value">: {{ $row->section->shift_name ?? '' }}</td>
                   
                </tr>

                            <tr>
                    <td colspan="2" align="center" class="label" style="height:30px;">
                        @if($school->marksheet_signature_show == 'Yes')
                            @if(!empty($school->headteacher_signature) && file_exists(public_path('/uploads/admin/'.$school->headteacher_signature)))
                                <div class="signature12">
                                    <img src="{{ public_path('/uploads/admin/'.$school->headteacher_signature) }}" style="width:90px; height:30px;" />
                                </div>
                            @endif
                        @endif
                    </td>
                    <td colspan="2" class="label" style="height:30px;"></td>
                </tr>

                 <tr>
                    <td colspan="2" align="center" class="label"> Head Teacher </td>
                    <td colspan="2" align="center" class="label"> Class Teacher </td>
                </tr>
                 <tr>
                    <td colspan="4" style="height:20px;"> </td>
                    
                </tr>
                
            </table>
         </td>
        @endforeach
       
      </tr>

@endforeach
   </table>

</body>
</html>
