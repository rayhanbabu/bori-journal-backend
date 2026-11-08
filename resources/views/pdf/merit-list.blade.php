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
            padding: 4px;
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
        Merit List of
        {{ $result->isNotEmpty() ? $result->first()->exam->exam_name : '' }} {{ $result->isNotEmpty() ? $result->first()->enroll->sessionyear->exam_year : '' }}
      
    </h4>

    <p>
        Session Year:   {{ $result->isNotEmpty() ? $result->first()->enroll->sessionyear->sessionyear_name : '' }},
        Class:  {{ $result->isNotEmpty() ? $result->first()->enroll->department->department_name : '' }},
        Group:  {{ $result->isNotEmpty() ? $result->first()->enroll->faculty->faculty_name : '' }}
    </p>
</center>


<table width="100%">
    <thead>
        <tr>
            <th align="left" width="40">Stu ID</th>
            <th align="left" width="20">Roll</th>
            <th align="left" width="160">Name</th>
            <th align="left" width="40">Section</th>
            <th align="center" width="40">Total Mark</th>
            <th align="center" width="40">Gpa</th>
            <th align="center" width="40">Result</th>
            <th align="center" width="40">Section M.P</th>
            <th align="center" width="50">Class M.P</th>
        </tr>
    </thead>
    <tbody>
        @foreach($result as $row)
            <tr>
                <td align="left">{{ $row->enroll->student->id ?? '' }}</td>
                <td align="left">{{ $row->enroll->roll ?? '' }}</td>
                <td align="left">{{ \Illuminate\Support\Str::limit($row->enroll->student->english_name ?? '', 20, '') }}</td>
                <td align="left">{{ $row->enroll->section->section_name ?? '' }}</td>
                <td align="center"> {{ $row->calculation_total_mark ?? '' }}</td>
                <td align="center">{{ $row->gpa ?? '' }}</td>
                <td align="center"> @if($row->gpa == 0) Failed @else Passed @endif</td>
                <td align="center">{{ ($row->merit_position ?? 0) > 0 ? $row->merit_position : '' }}</td>
                <td align="center">{{ ($row->class_merit_position ?? 0) > 0 ? $row->class_merit_position : '' }}</td>
            </tr>
        @endforeach
    </tbody>
</table>

</body>
</html>
