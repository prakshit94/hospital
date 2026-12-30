<?php

namespace Tests\Feature;

use App\Http\Controllers\EmployeeHealthRecordController;
use App\Models\Company;
use App\Models\Employee;
use App\Models\HealthCheckup;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Mockery;
use Tests\TestCase;

class EmployeePhotoTest extends TestCase
{
    public function test_photo_is_optional_and_rejects_invalid_or_oversized_files(): void
    {
        $controller = new EmployeeHealthRecordController;
        $rules = (new \ReflectionMethod($controller, 'getValidationRules'))->invoke($controller);
        $photoRules = ['photo' => $rules['photo']];

        $this->assertTrue(Validator::make([], $photoRules)->passes());
        $this->assertTrue(Validator::make(['photo' => UploadedFile::fake()->image('portrait.jpg')], $photoRules)->passes());
        $this->assertFalse(Validator::make(['photo' => UploadedFile::fake()->create('document.pdf')], $photoRules)->passes());
        $this->assertTrue(Validator::make(['photo' => UploadedFile::fake()->image('large.png')->size(20480)], $photoRules)->passes());
        $this->assertFalse(Validator::make(['photo' => UploadedFile::fake()->image('too-large.png')->size(20481)], $photoRules)->passes());
    }

    public function test_upload_is_stored_privately_and_old_photo_is_deleted_only_after_commit(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('employee-photos/old.jpg', 'old photo');
        $employee = Mockery::mock(Employee::class)->makePartial();
        $employee->uuid = 'sample';
        $employee->photo_path = 'employee-photos/old.jpg';
        $employee->shouldReceive('update')->once()->withArgs(function ($data) use ($employee) {
            $employee->photo_path = $data['photo_path'];
            return true;
        })->andReturnTrue();
        $afterCommit = null;
        DB::shouldReceive('afterCommit')->once()->andReturnUsing(function ($callback) use (&$afterCommit) {
            $afterCommit = $callback;
        });
        $request = Request::create('/', 'POST', [], [], ['photo' => UploadedFile::fake()->image('portrait.png', 150, 200)]);
        $controller = new EmployeeHealthRecordController;
        (new \ReflectionMethod($controller, 'saveEmployeePhoto'))->invoke($controller, $request, $employee);

        Storage::disk('local')->assertExists($employee->photo_path);
        Storage::disk('local')->assertExists('employee-photos/old.jpg');
        $this->assertStringStartsWith('data:image/png;base64,', $employee->photo_data_uri);
        $afterCommit();
        Storage::disk('local')->assertMissing('employee-photos/old.jpg');
    }

    public function test_edit_without_upload_preserves_photo_and_missing_file_has_a_safe_fallback(): void
    {
        Storage::fake('local');
        $employee = Mockery::mock(Employee::class)->makePartial();
        $employee->photo_path = 'employee-photos/missing.jpg';
        $employee->shouldNotReceive('update');
        $controller = new EmployeeHealthRecordController;
        (new \ReflectionMethod($controller, 'saveEmployeePhoto'))->invoke($controller, Request::create('/', 'POST'), $employee);
        $this->assertSame('employee-photos/missing.jpg', $employee->photo_path);
        $this->assertNull($employee->photo_data_uri);
        $employee->photo_path = '../secret';
        $this->assertNull($employee->photo_data_uri);
    }

    public function test_card_embeds_uploaded_photo_and_renders_a_pdf(): void
    {
        Storage::fake('local');
        $path = UploadedFile::fake()->image('portrait.jpg', 150, 200)->store('employee-photos/sample', 'local');
        $employee = new Employee(['full_name' => 'Sample Employee', 'employee_id' => '123', 'photo_path' => $path]);
        $employee->setRelation('company', new Company(['name' => 'Sample Company']));
        $record = new HealthCheckup(['examination_date' => '2026-12-11']);
        $record->setRelation('employee', $employee);
        $html = view('health-records.print_card', compact('employee', 'record'))->render();
        $this->assertStringContainsString('data:image/jpeg;base64,', $html);
        $response = (new EmployeeHealthRecordController)->printCard($record);
        $this->assertStringStartsWith('%PDF-', $response->getContent());
        file_put_contents('/tmp/medical-card-photo-test.pdf', $response->getContent());
    }
}
