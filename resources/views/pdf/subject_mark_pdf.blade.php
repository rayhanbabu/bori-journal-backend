<!DOCTYPE html>
<html>

<head>
    <style>
        table,
        td,
        th {
            border: 1px solid #acacac;
            *text-align: left;
        }

        table {
            border-collapse: collapse;
            *width: 100%;
        }

        .center {
           margin-left: auto;
            margin-right: auto;
         }

        th, td {
             padding: 2px;
             font-size: 16px;
         }

        tr:nth-child(even) {background-color: #f2f2f2;}

        @page { 
                    margin: 0cm 0cm;
                }
                body {
                    margin-left: 1cm; 
                    margin-right: 2cm; 
                    margin-top: 4cm; 
                    margin-bottom: 2.5cm; 
                }
                header {
                    position: fixed;
                    top: 0cm;
                    left: 0cm;
                    right: 0cm;
                    height: 2cm;

                    padding: 10px;
                    *background-color: #0011ff;
                }
                footer {
                    position: fixed;
                    bottom: 0cm;
                    left: 1cm;
                    right: 1cm;
                    height: 2.5cm;
                    
                    padding: 10px;
                    *background-color: #0011ff;
                }

                .fixed-section{
                    font-size: 11px;
                }
    </style>
</head>

<body>

<style>
.footer .page-number:after { content: counter(page); }
</style>


<header>
<center>
        <h4>   {{ $school->english_name }} 
               {{ $school->short_address }} <br>

               <br>
             
           {{$result[0]->exam->exam_name}} {{$result[0]->enroll->sessionyear->exam_year}} 
               
               <br>

                Session: {{ $result[0]->enroll->sessionyear->sessionyear_name }};
                Program: {{ $result[0]->enroll->programyear->programyear_name }};
                Level: {{ $result[0]->enroll->level->level_name }};
                Group: {{ $result[0]->enroll->faculty->faculty_name }};
                Class: {{ $result[0]->enroll->department->department_name }}
               <br>

               Subject Title: {{$result[0]->subject->subject_name}}
        </h4>
    </center>
</header>

          <footer>
          <h5> {{$result[0]->final_submited_by_name}} <br>
             (Course Teacher) </h5>
               <div class="footer fixed-section">
                  <span class="page-number">Page </span>
              </div>
         </footer>

      <main>
            

      <table class="center">

      <tr>
          <th align="center" width="50"> Roll</th>
          <th align="center" width="190">Name </th>
          <th align="center" width="50">CQ </th>
          <th align="center" width="50">MCQ </th>
          <th align="center" width="50">Practical </th>
          <th align="center" width="50"> CT </th>
          <th align="center" width="50">Total</th>
      </tr>

       <tbody>

     @foreach($result as $row)
        <tr>
             <td align="center">   {{$row->enroll->roll}} </td>
             <td align="left">    {{$row->student->english_name}} </td>
             <td align="center">  {{$row->level1_mark?$row->level1_mark:""}}  </td>
             <td align="center">  {{$row->level2_mark?$row->level2_mark:""}}  </td>
             <td align="center">  {{$row->level3_mark?$row->level3_mark:""}}  </td>
              <td align="center"> {{$row->level4_mark?$row->level4_mark:""}} </td>
             <td  align="center" >  {{$row->sub_total}}  </td>
        </tr>
    @endforeach

    </table>


 </main>

</body>

</html>