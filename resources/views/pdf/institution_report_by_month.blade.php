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

        th,
        th, td {
             padding: 2px;
             font-size: 14px;
         }

        tr:nth-child(even) {background-color: #f2f2f2;}

        @page { 
                    margin: 0cm 0cm;
                }
                body {
                    margin-left: 1cm; 
                    margin-right: 2cm; 
                    margin-top: 4.5cm; 
                    margin-bottom: 1.5cm; 
                }
                header {
                    position: fixed;
                    top: 0cm;
                    left: 0cm;
                    right: 0cm;
                    height: 4cm;

                    padding: 10px;
                    *background-color: #0011ff;
                }
                
                footer {
                    position: fixed;
                    bottom: 0cm;
                    left: 1cm;
                    right: 1cm;
                    height: 2cm;
                    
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
        <h4>  {{ $school->english_name }} <br>
               {{ $school->full_address }} <br>

                 <br>

                 @if($MonthlyReport)
                Payment Collection Monthly Summary  <br>
               Year : {{ $year }}, Month : {{ $month }}<br>
                    @else
                    Payment Collection Yearly Summary  <br>
                Year : {{ $year }}<br>
                    @endif

        <br>
             Type: {{ $category_type ? $category_type : 'All' }}

        </h4>

       
    </center>
</header>

        <footer>
          
               <div class="footer fixed-section">
                  <span class="page-number">Page  </span>  . printed on {{ $date }}
              </div>
         </footer>

      <main>
           
   <center>
      <table class="center">

     <tr>
         <th align="center" width="50"> Serial No </th>
         <th align="center" width="40"> @if($MonthlyReport) Day @else Month @endif</th>
         <th align="center" width="80"> No of Item</th>
         <th align="right" width="120"> Amount </th>
    </tr>

       @foreach($result as $row)
         <tr>
             <td align="center">  {{ $loop->iteration }} </td>
             <td align="center">  {{ $row->day }}  {{ $row->month }} </td>
             <td align="center">  {{ $row->total_number }} </td>
             <td align="right">   {{ $row->amount }} </td>
        </tr>
     @endforeach
        <tr>
            <td colspan="3" align="right"> Total </td>
            <td colspan="1">  {{ $result->sum('amount') }} </td>
        </tr>

      </table>

   </center>

 </main>

</body>

</html>