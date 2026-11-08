<?php 
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\SchoolPanel\Setting\SessionyearController;
use App\Http\Controllers\SchoolPanel\Setting\LevelController;
use App\Http\Controllers\SchoolPanel\Setting\FacultyController;
use App\Http\Controllers\SchoolPanel\Setting\ProgramyearController;
use App\Http\Controllers\SchoolPanel\Setting\DepartmentController;
use App\Http\Controllers\SchoolPanel\Setting\SectionController;
use App\Http\Controllers\SchoolPanel\Setting\ReligionController;
use App\Http\Controllers\SchoolPanel\Setting\ExamController;
use App\Http\Controllers\SchoolPanel\Setting\SubjectController;
use App\Http\Controllers\SchoolPanel\Setting\DesignationController;
use App\Http\Controllers\SchoolPanel\Setting\MarkinfoController;
use App\Http\Controllers\SchoolPanel\Setting\GradeintervalController;
use App\Http\Controllers\SchoolPanel\Setting\MarkprocessController;
use App\Http\Controllers\SchoolPanel\Attendance\StudentshiftController;
use App\Http\Controllers\SchoolPanel\Setting\EmployeePermissionController;
use App\Http\Controllers\SchoolPanel\Setting\FeetypeController;
use App\Http\Controllers\SchoolPanel\Setting\ContactusController;
use App\Http\Controllers\SchoolPanel\Setting\BatchController;
use App\Http\Controllers\SchoolPanel\Setting\SettingController;



         Route::post('/{school_username}/contactus-add', [ContactusController::class, 'contactus_add']);
         Route::get('/{school_username}/batch', [BatchController::class, 'batch']);  
      Route::middleware('auth:sanctum')->group(function () {
             Route::get('/{school_username}/religion', [ReligionController::class, 'religion']);
             
             Route::get('/{school_username}/sessionyear', [SessionyearController::class, 'sessionyear']);
             Route::get('/{school_username}/programyear', [ProgramyearController::class, 'programyear']);
             Route::get('/{school_username}/programyear', [ProgramyearController::class, 'programyear']);
             Route::get('/{school_username}/level', [LevelController::class, 'level']);
             Route::get('/{school_username}/faculty', [FacultyController::class, 'faculty']);
             Route::get('/{school_username}/department', [DepartmentController::class, 'department']);
             Route::get('/{school_username}/section', [SectionController::class, 'section']);
             Route::get('/{school_username}/feetype', [FeetypeController::class, 'feetype']);

             Route::get('/{school_username}/exam', [ExamController::class, 'exam']);
             Route::get('/{school_username}/subject', [SubjectController::class, 'subject']);
             Route::get('/{school_username}/designation', [DesignationController::class, 'designation']);
             Route::get('/{school_username}/markinfo', [MarkinfoController::class, 'markinfo']);
             Route::get('/{school_username}/gradeinterval', [GradeintervalController::class, 'gradeinterval']);
             Route::get('/{school_username}/markprocess', [MarkprocessController::class, 'markprocess']);
             Route::get('/{school_username}/studentshift', [StudentshiftController::class, 'studentshift']);
             Route::get('/{school_username}/permission_role', [EmployeePermissionController::class, 'permission_role']);
             Route::get('/{school_username}/permission', [EmployeePermissionController::class, 'permission']);
             Route::get('/{school_username}/setting', [SettingController::class, 'setting']);

            Route::middleware('SettingMiddleware:{school_username}')->group(function(){

                 // setting
                 Route::post('/{school_username}/setting-add', [SettingController::class, 'setting_add']);
                 Route::post('/{school_username}/setting-update/{id}', [SettingController::class, 'setting_update']);


                 // religion
                 Route::post('/{school_username}/religion-add', [ReligionController::class, 'religion_add']);
                 Route::post('/{school_username}/religion-update/{id}', [ReligionController::class, 'religion_update']);
                 Route::delete('/{school_username}/religion-delete/{id}', [ReligionController::class, 'religion_delete']);

                   // batch
                 Route::post('/{school_username}/batch-add', [BatchController::class, 'batch_add']);
                 Route::post('/{school_username}/batch-update/{id}', [BatchController::class, 'batch_update']);
                 Route::delete('/{school_username}/batch-delete/{id}', [BatchController::class, 'batch_delete']);


                 // Session              
                 Route::post('/{school_username}/session-add', [SessionyearController::class, 'session_add']);
                 Route::post('/{school_username}/session-update/{id}', [SessionyearController::class, 'session_update']);
                 Route::delete('/{school_username}/session-delete/{id}', [SessionyearController::class, 'session_delete']);

                 // programyear
                 Route::post('/{school_username}/programyear-add', [ProgramyearController::class, 'programyear_add']);
                 Route::post('/{school_username}/programyear-update/{id}', [ProgramyearController::class, 'programyear_update']);
                 Route::delete('/{school_username}/programyear-delete/{id}', [ProgramyearController::class, 'programyear_delete']);
    
                 // level
                 Route::post('/{school_username}/level-add', [LevelController::class, 'level_add']);
                 Route::post('/{school_username}/level-update/{id}', [LevelController::class, 'level_update']);
                 Route::delete('/{school_username}/level-delete/{id}', [LevelController::class, 'level_delete']);

                 // faculty
                 Route::post('/{school_username}/faculty-add', [FacultyController::class, 'faculty_add']);
                 Route::post('/{school_username}/faculty-update/{id}', [FacultyController::class, 'faculty_update']);
                 Route::delete('/{school_username}/faculty-delete/{id}', [FacultyController::class, 'faculty_delete']);

                 // department
               
                 Route::post('/{school_username}/department-add', [DepartmentController::class, 'department_add']);
                 Route::post('/{school_username}/department-update/{id}', [DepartmentController::class, 'department_update']);
                 Route::delete('/{school_username}/department-delete/{id}', [DepartmentController::class, 'department_delete']);

                  // section 
                
                  Route::post('/{school_username}/section-add', [SectionController::class, 'section_add']);
                  Route::post('/{school_username}/section-update/{id}', [SectionController::class, 'section_update']);
                  Route::delete('/{school_username}/section-delete/{id}', [SectionController::class, 'section_delete']);

                  // exam 
                
                  Route::post('/{school_username}/exam-add', [ExamController::class, 'exam_add']);
                  Route::post('/{school_username}/exam-update/{id}', [ExamController::class, 'exam_update']);
                  Route::delete('/{school_username}/exam-delete/{id}', [ExamController::class, 'exam_delete']);


                  // subject 
                  Route::post('/{school_username}/subject-export', [SubjectController::class, 'subject_export']);
                  Route::post('/{school_username}/subject-import', [SubjectController::class, 'subject_import']);
                  Route::post('/{school_username}/subject-transfer', [SubjectController::class, 'subject_transfer']);
                  Route::post('/{school_username}/subject-add', [SubjectController::class, 'subject_add']);
                  Route::post('/{school_username}/subject-update/{id}', [SubjectController::class, 'subject_update']);
                  Route::delete('/{school_username}/subject-delete/{id}', [SubjectController::class, 'subject_delete']); 


               // designation
             
               Route::post('/{school_username}/designation-add', [DesignationController::class, 'designation_add']);
               Route::post('/{school_username}/designation-update/{id}', [DesignationController::class, 'designation_update']);
               Route::delete('/{school_username}/designation-delete/{id}', [DesignationController::class, 'designation_delete']);


                //marks Info
               Route::post('/{school_username}/markinfo-export', [MarkinfoController::class, 'markinfo_export']);
               Route::post('/{school_username}/markinfo-import', [MarkinfoController::class, 'markinfo_import']);
               Route::post('/{school_username}/markinfo-transfer', [MarkinfoController::class, 'markinfo_transfer']);
               Route::post('/{school_username}/markinfo-add', [MarkinfoController::class, 'markinfo_add']);
               Route::post('/{school_username}/markinfo-update/{id}', [MarkinfoController::class, 'markinfo_update']);
               Route::delete('/{school_username}/markinfo-delete/{id}', [MarkinfoController::class, 'markinfo_delete']);

               //Grade Interval
               Route::post('/{school_username}/gradeinterval-add', [GradeintervalController::class, 'gradeinterval_add']);
               Route::post('/{school_username}/gradeinterval-update/{id}', [GradeintervalController::class, 'gradeinterval_update']);
               Route::delete('/{school_username}/gradeinterval-delete/{id}', [GradeintervalController::class, 'gradeinterval_delete']);

               //Mark Process
               Route::post('/{school_username}/markprocess-add', [MarkprocessController::class, 'markprocess_add']);
               Route::post('/{school_username}/markprocess-update/{id}', [MarkprocessController::class, 'markprocess_update']);
               Route::delete('/{school_username}/markprocess-delete/{id}', [MarkprocessController::class, 'markprocess_delete']);

               //Student Shift
               Route::post('/{school_username}/studentshift-add', [StudentshiftController::class, 'studentshift_add']);
               Route::post('/{school_username}/studentshift-update/{id}', [StudentshiftController::class, 'studentshift_update']);
               Route::delete('/{school_username}/studentshift-delete/{id}', [StudentshiftController::class, 'studentshift_delete']);

          
               // Fee Type
               Route::post('/{school_username}/feetype-add', [FeetypeController::class, 'feetype_add']);
               Route::post('/{school_username}/feetype-update/{id}', [FeetypeController::class, 'feetype_update']);
               Route::delete('/{school_username}/feetype-delete/{id}', [FeetypeController::class, 'feetype_delete']);

           });

          Route::middleware('ContactUsMiddleware:{school_username}')->group(function(){
              // Contactus 
             Route::get('/{school_username}/contactus', [ContactusController::class, 'contactus']);
             Route::post('/{school_username}/contactus-update/{id}', [ContactusController::class, 'contactus_update']);
             Route::delete('/{school_username}/contactus-delete/{id}', [ContactusController::class, 'contactus_delete']);
           
             });  


             //Employee  Permission 
             Route::middleware('PermissionMiddleware:{school_username}')->group(function(){
                Route::post('/{school_username}/permission-add', [employeePermissionController::class, 'permission_add']);
                Route::post('/{school_username}/permission-update/{id}', [employeePermissionController::class, 'permission_update']);
                Route::delete('/{school_username}/permission-delete/{id}', [employeePermissionController::class, 'permission_delete']);
            });

     });

?>