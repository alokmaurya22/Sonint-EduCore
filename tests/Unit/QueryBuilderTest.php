<?php

namespace Tests\Unit;

use Tests\TestCase;
use App\Core\QueryBuilder;

/**
 * QueryBuilder Unit Tests
 * Tests query builder functionality
 */
class QueryBuilderTest extends TestCase
{
    public function testBasicSelect()
    {
        // Create test data
        $this->createTestSchool(['name' => 'Query Test School', 'code' => 'QTS123']);
        
        $query = new QueryBuilder($this->db, 'schools');
        $results = $query->select(['name', 'code'])->get();
        
        $this->assertIsArray($results);
        $this->assertGreaterThan(0, count($results));
        $this->assertArrayHasKey('name', $results[0]);
        $this->assertArrayHasKey('code', $results[0]);
    }

    public function testWhereCondition()
    {
        // Create test data
        $school1 = $this->createTestSchool(['name' => 'School One', 'code' => 'SCH1']);
        $school2 = $this->createTestSchool(['name' => 'School Two', 'code' => 'SCH2']);
        
        $query = new QueryBuilder($this->db, 'schools');
        $results = $query->where('name', '=', 'School One')->get();
        
        $this->assertCount(1, $results);
        $this->assertEquals('School One', $results[0]['name']);
    }

    public function testOrWhereCondition()
    {
        // Create test data
        $this->createTestSchool(['name' => 'School One', 'code' => 'SCH1']);
        $this->createTestSchool(['name' => 'School Two', 'code' => 'SCH2']);
        $this->createTestSchool(['name' => 'School Three', 'code' => 'SCH3']);
        
        $query = new QueryBuilder($this->db, 'schools');
        $results = $query->where('name', '=', 'School One')
                        ->orWhere('name', '=', 'School Two')
                        ->get();
        
        $this->assertCount(2, $results);
    }

    public function testWhereInCondition()
    {
        // Create test data
        $this->createTestSchool(['name' => 'School One', 'code' => 'SCH1']);
        $this->createTestSchool(['name' => 'School Two', 'code' => 'SCH2']);
        $this->createTestSchool(['name' => 'School Three', 'code' => 'SCH3']);
        
        $query = new QueryBuilder($this->db, 'schools');
        $results = $query->whereIn('name', ['School One', 'School Three'])->get();
        
        $this->assertCount(2, $results);
    }

    public function testWhereBetweenCondition()
    {
        // Create test data with different IDs
        $school1 = $this->createTestSchool(['name' => 'School One', 'code' => 'SCH1']);
        $school2 = $this->createTestSchool(['name' => 'School Two', 'code' => 'SCH2']);
        $school3 = $this->createTestSchool(['name' => 'School Three', 'code' => 'SCH3']);
        
        $query = new QueryBuilder($this->db, 'schools');
        $results = $query->whereBetween('id', [$school1['id'], $school2['id']])->get();
        
        $this->assertGreaterThanOrEqual(2, count($results));
    }

    public function testOrderBy()
    {
        // Create test data
        $this->createTestSchool(['name' => 'Zebra School', 'code' => 'ZEB']);
        $this->createTestSchool(['name' => 'Alpha School', 'code' => 'ALP']);
        $this->createTestSchool(['name' => 'Beta School', 'code' => 'BET']);
        
        $query = new QueryBuilder($this->db, 'schools');
        $results = $query->orderBy('name', 'ASC')->get();
        
        $this->assertEquals('Alpha School', $results[0]['name']);
        
        // Test descending order
        $query = new QueryBuilder($this->db, 'schools');
        $results = $query->orderBy('name', 'DESC')->get();
        
        $this->assertEquals('Zebra School', $results[0]['name']);
    }

    public function testLimit()
    {
        // Create multiple test schools
        for ($i = 1; $i <= 10; $i++) {
            $this->createTestSchool(['name' => "School {$i}", 'code' => "SCH{$i}"]);
        }
        
        $query = new QueryBuilder($this->db, 'schools');
        $results = $query->limit(5)->get();
        
        $this->assertCount(5, $results);
    }

    public function testOffset()
    {
        // Create test data
        for ($i = 1; $i <= 10; $i++) {
            $this->createTestSchool(['name' => "School {$i}", 'code' => "SCH{$i}"]);
        }
        
        $query = new QueryBuilder($this->db, 'schools');
        $results = $query->orderBy('id', 'ASC')->limit(3)->offset(2)->get();
        
        $this->assertCount(3, $results);
    }

    public function testFirst()
    {
        // Create test data
        $schoolData = $this->createTestSchool(['name' => 'First School', 'code' => 'FIRST']);
        
        $query = new QueryBuilder($this->db, 'schools');
        $result = $query->where('code', '=', 'FIRST')->first();
        
        $this->assertIsArray($result);
        $this->assertEquals('First School', $result['name']);
    }

    public function testCount()
    {
        // Create test data
        for ($i = 1; $i <= 5; $i++) {
            $this->createTestSchool(['name' => "Count School {$i}", 'code' => "CNT{$i}"]);
        }
        
        $query = new QueryBuilder($this->db, 'schools');
        $count = $query->where('name', 'LIKE', 'Count School%')->count();
        
        $this->assertEquals(5, $count);
    }

    public function testExists()
    {
        // Create test data
        $this->createTestSchool(['name' => 'Exists School', 'code' => 'EXISTS']);
        
        $query = new QueryBuilder($this->db, 'schools');
        $exists = $query->where('code', '=', 'EXISTS')->exists();
        
        $this->assertTrue($exists);
        
        // Test non-existent
        $query = new QueryBuilder($this->db, 'schools');
        $notExists = $query->where('code', '=', 'NONEXISTENT')->exists();
        
        $this->assertFalse($notExists);
    }

    public function testJoin()
    {
        // Create test data
        $school = $this->createTestSchool(['name' => 'Join Test School', 'code' => 'JOIN']);
        $user = $this->createTestUser(['school_id' => $school['id'], 'username' => 'joinuser']);
        
        $query = new QueryBuilder($this->db, 'users');
        $results = $query->select(['users.username', 'schools.name as school_name'])
                        ->join('schools', 'users.school_id', '=', 'schools.id')
                        ->where('users.username', '=', 'joinuser')
                        ->get();
        
        $this->assertCount(1, $results);
        $this->assertEquals('joinuser', $results[0]['username']);
        $this->assertEquals('Join Test School', $results[0]['school_name']);
    }

    public function testLeftJoin()
    {
        // Create test data
        $school = $this->createTestSchool(['name' => 'Left Join School', 'code' => 'LJOIN']);
        $user = $this->createTestUser(['school_id' => $school['id'], 'username' => 'leftjoinuser']);
        
        $query = new QueryBuilder($this->db, 'users');
        $results = $query->select(['users.username', 'schools.name as school_name'])
                        ->leftJoin('schools', 'users.school_id', '=', 'schools.id')
                        ->where('users.username', '=', 'leftjoinuser')
                        ->get();
        
        $this->assertCount(1, $results);
        $this->assertEquals('leftjoinuser', $results[0]['username']);
    }

    public function testGroupBy()
    {
        // Create test data with same school
        $school = $this->createTestSchool(['name' => 'Group Test School', 'code' => 'GROUP']);
        $this->createTestUser(['school_id' => $school['id'], 'role' => 'teacher']);
        $this->createTestUser(['school_id' => $school['id'], 'role' => 'teacher']);
        $this->createTestUser(['school_id' => $school['id'], 'role' => 'student']);
        
        $query = new QueryBuilder($this->db, 'users');
        $results = $query->select(['role', 'COUNT(*) as count'])
                        ->where('school_id', '=', $school['id'])
                        ->groupBy('role')
                        ->get();
        
        $this->assertGreaterThan(0, count($results));
        
        // Find teacher group
        $teacherGroup = null;
        foreach ($results as $result) {
            if ($result['role'] === 'teacher') {
                $teacherGroup = $result;
                break;
            }
        }
        
        $this->assertNotNull($teacherGroup);
        $this->assertEquals(2, $teacherGroup['count']);
    }

    public function testToSql()
    {
        $query = new QueryBuilder($this->db, 'schools');
        $sql = $query->select(['name', 'code'])
                    ->where('name', '=', 'Test School')
                    ->orderBy('name', 'ASC')
                    ->limit(10)
                    ->toSql();
        
        $this->assertStringContainsString('SELECT name, code', $sql);
        $this->assertStringContainsString('FROM schools', $sql);
        $this->assertStringContainsString('WHERE name = ?', $sql);
        $this->assertStringContainsString('ORDER BY name ASC', $sql);
        $this->assertStringContainsString('LIMIT 10', $sql);
    }
}