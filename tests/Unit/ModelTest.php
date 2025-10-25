<?php

namespace Tests\Unit;

use Tests\TestCase;
use App\Models\School;
use App\Models\User;
use App\Models\Student;

/**
 * Model Unit Tests
 * Tests base model functionality and CRUD operations
 */
class ModelTest extends TestCase
{
    public function testModelCreation()
    {
        $school = new School($this->db);
        $school->fill([
            'name' => 'Test School',
            'code' => 'TEST123',
            'email' => 'test@school.com'
        ]);
        
        $this->assertTrue($school->save());
        $this->assertNotNull($school->id);
        $this->assertEquals('Test School', $school->name);
    }

    public function testModelFind()
    {
        // Create test school
        $schoolData = $this->createTestSchool();
        
        // Test find
        $school = new School($this->db);
        $found = $school::find($schoolData['id']);
        
        $this->assertInstanceOf(School::class, $found);
        $this->assertEquals($schoolData['name'], $found->name);
        $this->assertEquals($schoolData['code'], $found->code);
    }

    public function testModelUpdate()
    {
        // Create test school
        $schoolData = $this->createTestSchool();
        
        // Find and update
        $school = new School($this->db);
        $found = $school::find($schoolData['id']);
        $found->name = 'Updated School Name';
        
        $this->assertTrue($found->save());
        
        // Verify update
        $updated = $school::find($schoolData['id']);
        $this->assertEquals('Updated School Name', $updated->name);
    }

    public function testModelDelete()
    {
        // Create test school
        $schoolData = $this->createTestSchool();
        
        // Find and delete
        $school = new School($this->db);
        $found = $school::find($schoolData['id']);
        
        $this->assertTrue($found->delete());
        
        // Verify deletion
        $deleted = $school::find($schoolData['id']);
        $this->assertNull($deleted);
    }

    public function testModelWhere()
    {
        // Create test schools
        $school1Data = $this->createTestSchool(['name' => 'School One', 'code' => 'SCH1']);
        $school2Data = $this->createTestSchool(['name' => 'School Two', 'code' => 'SCH2']);
        
        // Test where query
        $school = new School($this->db);
        $results = $school::where('name', 'School One')->get();
        
        $this->assertCount(1, $results);
        $this->assertEquals('School One', $results[0]['name']);
    }

    public function testModelAll()
    {
        // Create test schools
        $this->createTestSchool(['name' => 'School One', 'code' => 'SCH1']);
        $this->createTestSchool(['name' => 'School Two', 'code' => 'SCH2']);
        
        // Test all
        $school = new School($this->db);
        $results = $school::all();
        
        $this->assertGreaterThanOrEqual(2, count($results));
    }

    public function testModelCreate()
    {
        $school = new School($this->db);
        $created = $school::create([
            'name' => 'Created School',
            'code' => 'CREATE123',
            'email' => 'created@school.com'
        ]);
        
        $this->assertInstanceOf(School::class, $created);
        $this->assertNotNull($created->id);
        $this->assertEquals('Created School', $created->name);
    }

    public function testModelFillable()
    {
        $school = new School($this->db);
        $school->fill([
            'name' => 'Test School',
            'code' => 'TEST123',
            'id' => 999, // Should be ignored (guarded)
            'created_at' => '2020-01-01' // Should be ignored (guarded)
        ]);
        
        $this->assertEquals('Test School', $school->name);
        $this->assertEquals('TEST123', $school->code);
        $this->assertNull($school->id); // Should not be set
    }

    public function testModelTimestamps()
    {
        $school = new School($this->db);
        $school->fill([
            'name' => 'Timestamp Test',
            'code' => 'TIME123',
            'email' => 'time@test.com'
        ]);
        
        $school->save();
        
        $this->assertNotNull($school->created_at);
        $this->assertNotNull($school->updated_at);
    }

    public function testModelUpdateOrCreate()
    {
        $school = new School($this->db);
        
        // First call should create
        $created = $school::updateOrCreate(
            ['code' => 'UOC123'],
            ['name' => 'Update or Create School', 'email' => 'uoc@test.com']
        );
        
        $this->assertInstanceOf(School::class, $created);
        $this->assertEquals('Update or Create School', $created->name);
        
        // Second call should update
        $updated = $school::updateOrCreate(
            ['code' => 'UOC123'],
            ['name' => 'Updated School Name']
        );
        
        $this->assertEquals($created->id, $updated->id);
        $this->assertEquals('Updated School Name', $updated->name);
    }

    public function testModelFirstOrCreate()
    {
        $school = new School($this->db);
        
        // First call should create
        $created = $school::firstOrCreate(
            ['code' => 'FOC123'],
            ['name' => 'First or Create School', 'email' => 'foc@test.com']
        );
        
        $this->assertInstanceOf(School::class, $created);
        $this->assertEquals('First or Create School', $created->name);
        
        // Second call should return existing
        $existing = $school::firstOrCreate(
            ['code' => 'FOC123'],
            ['name' => 'Different Name']
        );
        
        $this->assertEquals($created->id, $existing->id);
        $this->assertEquals('First or Create School', $existing->name); // Should not change
    }

    public function testModelPagination()
    {
        // Create multiple test schools
        for ($i = 1; $i <= 25; $i++) {
            $this->createTestSchool([
                'name' => "School {$i}",
                'code' => "SCH{$i}"
            ]);
        }
        
        $school = new School($this->db);
        $paginated = $school::paginate(10, 1);
        
        $this->assertArrayHasKey('data', $paginated);
        $this->assertArrayHasKey('total', $paginated);
        $this->assertArrayHasKey('per_page', $paginated);
        $this->assertArrayHasKey('current_page', $paginated);
        
        $this->assertCount(10, $paginated['data']);
        $this->assertEquals(25, $paginated['total']);
        $this->assertEquals(10, $paginated['per_page']);
        $this->assertEquals(1, $paginated['current_page']);
    }

    public function testModelDirtyTracking()
    {
        // Create and save school
        $schoolData = $this->createTestSchool();
        $school = new School($this->db);
        $found = $school::find($schoolData['id']);
        
        // Initially should not be dirty
        $this->assertFalse($found->isDirty());
        
        // Change attribute
        $found->name = 'Changed Name';
        
        // Should now be dirty
        $this->assertTrue($found->isDirty());
        
        $dirty = $found->getDirty();
        $this->assertArrayHasKey('name', $dirty);
        $this->assertEquals('Changed Name', $dirty['name']);
    }

    public function testModelReplicate()
    {
        // Create test school
        $schoolData = $this->createTestSchool();
        $school = new School($this->db);
        $original = $school::find($schoolData['id']);
        
        // Replicate
        $replica = $original->replicate(['email']);
        
        $this->assertNull($replica->id); // Should not have ID
        $this->assertEquals($original->name, $replica->name);
        $this->assertEquals($original->code, $replica->code);
        $this->assertNull($replica->email); // Should be excluded
    }

    public function testModelForSchool()
    {
        // Create schools and users
        $school1 = $this->createTestSchool(['code' => 'SCH1']);
        $school2 = $this->createTestSchool(['code' => 'SCH2']);
        
        $this->createTestUser(['school_id' => $school1['id'], 'username' => 'user1']);
        $this->createTestUser(['school_id' => $school1['id'], 'username' => 'user2']);
        $this->createTestUser(['school_id' => $school2['id'], 'username' => 'user3']);
        
        // Test school-specific query
        $user = new User($this->db);
        $school1Users = $user::forSchool($school1['id'])->get();
        
        $this->assertCount(2, $school1Users);
        
        foreach ($school1Users as $userData) {
            $this->assertEquals($school1['id'], $userData['school_id']);
        }
    }
}