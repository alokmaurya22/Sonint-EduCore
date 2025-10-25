<?php

namespace Tests\Unit;

use Tests\TestCase;
use App\Core\Database;

/**
 * Database Unit Tests
 * Tests core database functionality
 */
class DatabaseTest extends TestCase
{
    public function testDatabaseConnection()
    {
        $this->assertInstanceOf(Database::class, $this->db);
        $this->assertNotNull($this->db->getConnection());
    }

    public function testInsertOperation()
    {
        $data = [
            'name' => 'Test School',
            'code' => 'TEST123',
            'email' => 'test@school.com'
        ];

        $id = $this->db->insert('schools', $data);
        
        $this->assertIsString($id);
        $this->assertGreaterThan(0, (int)$id);
    }

    public function testSelectOperation()
    {
        // Insert test data
        $schoolData = [
            'name' => 'Test School',
            'code' => 'TEST123',
            'email' => 'test@school.com'
        ];
        
        $schoolId = $this->db->insert('schools', $schoolData);
        
        // Test select
        $stmt = $this->db->execute("SELECT * FROM schools WHERE id = ?", [$schoolId]);
        $result = $stmt->fetch();
        
        $this->assertNotFalse($result);
        $this->assertEquals('Test School', $result['name']);
        $this->assertEquals('TEST123', $result['code']);
    }

    public function testUpdateOperation()
    {
        // Insert test data
        $schoolData = [
            'name' => 'Test School',
            'code' => 'TEST123',
            'email' => 'test@school.com'
        ];
        
        $schoolId = $this->db->insert('schools', $schoolData);
        
        // Test update
        $updateData = ['name' => 'Updated School Name'];
        $affectedRows = $this->db->update('schools', $updateData, ['id' => $schoolId]);
        
        $this->assertEquals(1, $affectedRows);
        
        // Verify update
        $stmt = $this->db->execute("SELECT name FROM schools WHERE id = ?", [$schoolId]);
        $result = $stmt->fetch();
        
        $this->assertEquals('Updated School Name', $result['name']);
    }

    public function testDeleteOperation()
    {
        // Insert test data
        $schoolData = [
            'name' => 'Test School',
            'code' => 'TEST123',
            'email' => 'test@school.com'
        ];
        
        $schoolId = $this->db->insert('schools', $schoolData);
        
        // Test delete
        $affectedRows = $this->db->delete('schools', ['id' => $schoolId]);
        
        $this->assertEquals(1, $affectedRows);
        
        // Verify deletion
        $stmt = $this->db->execute("SELECT * FROM schools WHERE id = ?", [$schoolId]);
        $result = $stmt->fetch();
        
        $this->assertFalse($result);
    }

    public function testTransactionCommit()
    {
        $this->db->beginTransaction();
        
        $schoolData = [
            'name' => 'Transaction Test School',
            'code' => 'TRANS123',
            'email' => 'trans@school.com'
        ];
        
        $schoolId = $this->db->insert('schools', $schoolData);
        $this->db->commit();
        
        // Verify data exists after commit
        $stmt = $this->db->execute("SELECT * FROM schools WHERE id = ?", [$schoolId]);
        $result = $stmt->fetch();
        
        $this->assertNotFalse($result);
        $this->assertEquals('Transaction Test School', $result['name']);
    }

    public function testTransactionRollback()
    {
        $this->db->beginTransaction();
        
        $schoolData = [
            'name' => 'Rollback Test School',
            'code' => 'ROLL123',
            'email' => 'rollback@school.com'
        ];
        
        $schoolId = $this->db->insert('schools', $schoolData);
        $this->db->rollback();
        
        // Verify data doesn't exist after rollback
        $stmt = $this->db->execute("SELECT * FROM schools WHERE id = ?", [$schoolId]);
        $result = $stmt->fetch();
        
        $this->assertFalse($result);
    }

    public function testTransactionCallback()
    {
        $result = $this->db->transaction(function($db) {
            $schoolData = [
                'name' => 'Callback Test School',
                'code' => 'CALL123',
                'email' => 'callback@school.com'
            ];
            
            return $db->insert('schools', $schoolData);
        });
        
        $this->assertIsString($result);
        
        // Verify data exists
        $stmt = $this->db->execute("SELECT * FROM schools WHERE id = ?", [$result]);
        $record = $stmt->fetch();
        
        $this->assertNotFalse($record);
        $this->assertEquals('Callback Test School', $record['name']);
    }

    public function testTableExists()
    {
        $this->assertTrue($this->db->tableExists('schools'));
        $this->assertFalse($this->db->tableExists('nonexistent_table'));
    }

    public function testPreparedStatements()
    {
        // Insert test data
        $schoolData = [
            'name' => 'Prepared Statement Test',
            'code' => 'PREP123',
            'email' => 'prep@school.com'
        ];
        
        $schoolId = $this->db->insert('schools', $schoolData);
        
        // Test prepared statement
        $stmt = $this->db->prepare("SELECT * FROM schools WHERE id = ? AND code = ?");
        $stmt->execute([$schoolId, 'PREP123']);
        $result = $stmt->fetch();
        
        $this->assertNotFalse($result);
        $this->assertEquals('Prepared Statement Test', $result['name']);
    }

    public function testConnectionPooling()
    {
        $db1 = Database::getPooledConnection();
        $db2 = Database::getPooledConnection();
        
        $this->assertInstanceOf(Database::class, $db1);
        $this->assertInstanceOf(Database::class, $db2);
        
        // Test that connections work independently
        $school1Data = ['name' => 'Pool Test 1', 'code' => 'POOL1', 'email' => 'pool1@test.com'];
        $school2Data = ['name' => 'Pool Test 2', 'code' => 'POOL2', 'email' => 'pool2@test.com'];
        
        $id1 = $db1->insert('schools', $school1Data);
        $id2 = $db2->insert('schools', $school2Data);
        
        $this->assertNotEquals($id1, $id2);
        
        // Return connections to pool
        $db1->returnToPool();
        $db2->returnToPool();
    }
}