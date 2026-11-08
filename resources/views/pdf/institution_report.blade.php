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
          <h4>   {{ $school->english_name }} <br>
               {{ $school->full_address }} <br>

                 <br>
                Payment Statement Summary  <br>
                Date Range {{ $start_date ? $start_date : 'N/A' }} to {{ $end_date ? $end_date : 'N/A' }} <br>
      

        <br>
             Type: {{ $category_type ? $category_type : 'All' }}, 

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
         <th align="center" width="20"> S/N </th>
         <th align="center" width="60"> Date </th>
         <th align="center" width="40"> Type </th>
         <th align="center" width="170"> Description </th>
         <th align="right" width="40"> Debit </th>
         <th align="right" width="40"> Credit </th>
         <th align="right" width="40"> Balance </th>
         <th align="center" width="70"> verified By </th>
     </tr>

        @foreach($result as $row)
         <tr>
             <td align="center"> {{ $loop->iteration }} </td>
             <td align="center"> {{ $row->date }}  </td>
             <td align="left"> {{ $row->category_type }} </td>
             <td align="left"> {{ $row->category->category_name }} - {{ $row->comment }} </td>
             <td align="right"> @if($row->category_type=='Debit') {{ $row->amount }} @endif </td>
             <td align="right"> @if($row->category_type=='Credit') {{ $row->amount }} @endif </td>
             <td align="right"> {{ $row->balance }}   </td>
             <td align="left"> {{ Str::limit($row->verified?->name ?? '', 10) }}    </td>
          </tr>
       @endforeach
      </table>

   </center>

 </main>

</body>

</html>