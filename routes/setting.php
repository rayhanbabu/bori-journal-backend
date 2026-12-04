<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\SchoolPanel\Setting\DesignationController;
use App\Http\Controllers\SchoolPanel\Setting\EmployeePermissionController;
use App\Http\Controllers\SchoolPanel\Setting\ContactusController;
use App\Http\Controllers\SchoolPanel\Setting\ArticletypeController;
use App\Http\Controllers\SchoolPanel\Setting\SupplementaryfileController;
use App\Http\Controllers\SchoolPanel\Setting\VolumeController;
use App\Http\Controllers\SchoolPanel\Setting\IssueController;
use App\Http\Controllers\SchoolPanel\Setting\UniversityController;
use App\Http\Controllers\SchoolPanel\Setting\DepartmentController;
use App\Http\Controllers\SchoolPanel\Setting\QuestionController;
use App\Http\Controllers\SchoolPanel\Setting\ContributionController;
use App\Http\Controllers\SchoolPanel\Setting\ArchiveController;
use App\Http\Controllers\SchoolPanel\Setting\ArchiveauthorController;
use App\Http\Controllers\SchoolPanel\Setting\EmailtamplateController;



         Route::post('/{school_username}/contactus-add', [ContactusController::class, 'contactus_add']);
      Route::middleware('auth:sanctum')->group(function () {
             Route::get('/{school_username}/designation', [DesignationController::class, 'designation']);
             Route::get('/{school_username}/articletype', [ArticletypeController::class, 'articletype']);
             Route::get('/{school_username}/supplementaryfile', [SupplementaryfileController::class, 'supplementaryfile']);
             Route::get('/{school_username}/volume', [VolumeController::class, 'volume']);
             Route::get('/{school_username}/issue', [IssueController::class, 'issue']);
             Route::get('/{school_username}/university', [UniversityController::class, 'university']);
             Route::get('/{school_username}/department', [DepartmentController::class, 'department']);
             Route::get('/{school_username}/question', [QuestionController::class, 'question']);
             Route::get('/{school_username}/contribution', [ContributionController::class, 'contribution']);
             Route::get('/{school_username}/archive', [ArchiveController::class, 'archive']);
             Route::get('/{school_username}/archiveauthor', [ArchiveauthorController::class, 'archiveauthor']);
             Route::get('/{school_username}/emailtamplate', [EmailtamplateController::class, 'emailtamplate']);
             Route::get('/{school_username}/permission_role', [EmployeePermissionController::class, 'permission_role']);
             Route::get('/{school_username}/permission', [EmployeePermissionController::class, 'permission']);

            Route::middleware('SettingMiddleware:{school_username}')->group(function(){

               // designation
               Route::post('/{school_username}/designation-add', [DesignationController::class, 'designation_add']);
               Route::post('/{school_username}/designation-update/{id}', [DesignationController::class, 'designation_update']);
               Route::delete('/{school_username}/designation-delete/{id}', [DesignationController::class, 'designation_delete']);

               // article type
               Route::post('/{school_username}/articletype-add', [ArticletypeController::class, 'articletype_add']);
               Route::post('/{school_username}/articletype-update/{id}', [ArticletypeController::class, 'articletype_update']);
               Route::delete('/{school_username}/articletype-delete/{id}', [ArticletypeController::class, 'articletype_delete']);

               // supplementary file
               Route::post('/{school_username}/supplementaryfile-add', [SupplementaryfileController::class, 'supplementaryfile_add']);
               Route::post('/{school_username}/supplementaryfile-update/{id}', [SupplementaryfileController::class, 'supplementaryfile_update']);
               Route::delete('/{school_username}/supplementaryfile-delete/{id}', [SupplementaryfileController::class, 'supplementaryfile_delete']);

               // volume
               Route::post('/{school_username}/volume-add', [VolumeController::class, 'volume_add']);
               Route::post('/{school_username}/volume-update/{id}', [VolumeController::class, 'volume_update']);
               Route::delete('/{school_username}/volume-delete/{id}', [VolumeController::class, 'volume_delete']);

               // issue
               Route::post('/{school_username}/issue-add', [IssueController::class, 'issue_add']);
               Route::post('/{school_username}/issue-update/{id}', [IssueController::class, 'issue_update']);
               Route::delete('/{school_username}/issue-delete/{id}', [IssueController::class, 'issue_delete']);

               // university
               Route::post('/{school_username}/university-add', [UniversityController::class, 'university_add']);
               Route::post('/{school_username}/university-update/{id}', [UniversityController::class, 'university_update']);
               Route::delete('/{school_username}/university-delete/{id}', [UniversityController::class, 'university_delete']);

               // department
               Route::post('/{school_username}/department-add', [DepartmentController::class, 'department_add']);
               Route::post('/{school_username}/department-update/{id}', [DepartmentController::class, 'department_update']);
               Route::delete('/{school_username}/department-delete/{id}', [DepartmentController::class, 'department_delete']);

               // question
               Route::post('/{school_username}/question-add', [QuestionController::class, 'question_add']);
               Route::post('/{school_username}/question-update/{id}', [QuestionController::class, 'question_update']);
               Route::delete('/{school_username}/question-delete/{id}', [QuestionController::class, 'question_delete']);

               // contribution
               Route::post('/{school_username}/contribution-add', [ContributionController::class, 'contribution_add']);
               Route::post('/{school_username}/contribution-update/{id}', [ContributionController::class, 'contribution_update']);
               Route::delete('/{school_username}/contribution-delete/{id}', [ContributionController::class, 'contribution_delete']);

               // archive
               Route::post('/{school_username}/archive-add', [ArchiveController::class, 'archive_add']);
               Route::post('/{school_username}/archive-update/{id}', [ArchiveController::class, 'archive_update']);
               Route::delete('/{school_username}/archive-delete/{id}', [ArchiveController::class, 'archive_delete']);

               // archive author
               Route::post('/{school_username}/archiveauthor-add', [ArchiveauthorController::class, 'archiveauthor_add']);
               Route::post('/{school_username}/archiveauthor-update/{id}', [ArchiveauthorController::class, 'archiveauthor_update']);
               Route::delete('/{school_username}/archiveauthor-delete/{id}', [ArchiveauthorController::class, 'archiveauthor_delete']);

               // email template
               Route::post('/{school_username}/emailtamplate-add', [EmailtamplateController::class, 'emailtamplate_add']);
               Route::post('/{school_username}/emailtamplate-update/{id}', [EmailtamplateController::class, 'emailtamplate_update']);
               Route::delete('/{school_username}/emailtamplate-delete/{id}', [EmailtamplateController::class, 'emailtamplate_delete']);

           });

          Route::middleware('ContactUsMiddleware:{school_username}')->group(function(){
              // Contactus
             Route::get('/{school_username}/contactus', [ContactusController::class, 'contactus']);
             Route::post('/{school_username}/contactus-update/{id}', [ContactusController::class, 'contactus_update']);
             Route::delete('/{school_username}/contactus-delete/{id}', [ContactusController::class, 'contactus_delete']);

             });


             //Employee  Permission
             Route::middleware('PermissionMiddleware:{school_username}')->group(function(){
                Route::post('/{school_username}/permission-add', [EmployeePermissionController::class, 'permission_add']);
                Route::post('/{school_username}/permission-update/{id}', [EmployeePermissionController::class, 'permission_update']);
                Route::delete('/{school_username}/permission-delete/{id}', [EmployeePermissionController::class, 'permission_delete']);
            });

     });

?>
