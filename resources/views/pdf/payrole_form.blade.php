<!DOCTYPE html>
<html>
<head>
    <style>
        table, td, th {
            border: 1px solid black;
            border-collapse: collapse;
            color: black;
        }

        table {
            border-collapse: collapse;
        }

        th, td {
            padding: 2px;
            font-size: 16px;
        }

        h2, h4, p {
            margin: 4px 0;
        }
    </style>
</head>
<body>

<center>
    <h2>{{ $school->english_name ?? 'School Name' }}</h2>
    <h4>
         Payrole Sheet Summary {{ $month ?? '' }} {{ $year ?? '' }}
    </h4>

  
</center>


<table width="100%">
    <thead>
        <tr>
            <th align="left" width="60">Name</th>
            <th align="left" width="30">Designation</th>
            <th align="center" width="40">Total Gross</th>
            <th align="center" width="40">Total deduction</th>
            <th align="center" width="50">Total Sallary</th>
            <th align="center" width="60">Comment</th>
        </tr>
    </thead>
    <tbody>
        @foreach($result as $row)
            <tr>
                <td align="left"> {{ $row->user->name ?? '' }}</td>
                <td align="left"> Designation </td>
                <td align="center"> {{ $row->total_gross ?? '' }}</td>
                <td align="center"> {{ $row->total_deduction ?? '' }}</td>
                <td align="center"> {{ $row->total_net ?? '' }}</td>
                <td align="center"> </td>
            </tr>
        @endforeach
    </tbody>
</table>

</body>
</html>
