<?php

namespace App\Core;

use PDO;
use PDOException;
use Exception;

/**
 * Base Model class
 * Provides common database operations and ORM-like functionality
 */
abstract class Model
{
    protected $db;
    protected $table;
    protected $primaryKey = 'id';
    protected $fillable = [];
    protected $guarded = ['id', 'created_at', 'updated_at'];
    protected $timestamps = true;
    protected $attributes = [];
    protected $original = [];
    protected $exists = false;

    public function __construct(Database $db = null)
    {
        $this->db = $db ?? Container::getInstance()->resolve(Database::class);
    }

    /**
     * Find a record by primary key
     */
    public static function find($id): ?self
    {
        $instance = new static();
        $sql = "SELECT * FROM {$instance->table} WHERE {$instance->primaryKey} = ? LIMIT 1";
        
        $stmt = $instance->db->prepare($sql);
        $stmt->execute([$id]);
        
        $data = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($data) {
            return $instance->newFromBuilder($data);
        }
        
        return null;
    }

    /**
     * Find multiple records
     */
    public static function where(string $column, $operator, $value = null): QueryBuilder
    {
        $instance = new static();
        $query = new QueryBuilder($instance->db, $instance->table);
        
        if ($value === null) {
            $value = $operator;
            $operator = '=';
        }
        
        return $query->where($column, $operator, $value);
    }

    /**
     * Get all records
     */
    public static function all(): array
    {
        $instance = new static();
        $sql = "SELECT * FROM {$instance->table}";
        
        $stmt = $instance->db->prepare($sql);
        $stmt->execute();
        
        $results = [];
        while ($data = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $results[] = $instance->newFromBuilder($data);
        }
        
        return $results;
    }

    /**
     * Create a new record
     */
    public static function create(array $attributes): self
    {
        $instance = new static();
        $instance->fill($attributes);
        $instance->save();
        
        return $instance;
    }

    /**
     * Save the model
     */
    public function save(): bool
    {
        if ($this->exists) {
            return $this->performUpdate();
        } else {
            return $this->performInsert();
        }
    }

    /**
     * Delete the model
     */
    public function delete(): bool
    {
        if (!$this->exists) {
            return false;
        }

        $sql = "DELETE FROM {$this->table} WHERE {$this->primaryKey} = ?";
        $stmt = $this->db->prepare($sql);
        
        return $stmt->execute([$this->getAttribute($this->primaryKey)]);
    }

    /**
     * Fill model attributes
     */
    public function fill(array $attributes): self
    {
        foreach ($attributes as $key => $value) {
            if ($this->isFillable($key)) {
                $this->setAttribute($key, $value);
            }
        }
        
        return $this;
    }

    /**
     * Set an attribute
     */
    public function setAttribute(string $key, $value): void
    {
        $this->attributes[$key] = $value;
    }

    /**
     * Get an attribute
     */
    public function getAttribute(string $key, $default = null)
    {
        return $this->attributes[$key] ?? $default;
    }

    /**
     * Check if attribute is fillable
     */
    protected function isFillable(string $key): bool
    {
        if (in_array($key, $this->guarded)) {
            return false;
        }
        
        if (empty($this->fillable)) {
            return true;
        }
        
        return in_array($key, $this->fillable);
    }

    /**
     * Perform database insert
     */
    protected function performInsert(): bool
    {
        if ($this->timestamps) {
            $this->setAttribute('created_at', date('Y-m-d H:i:s'));
            $this->setAttribute('updated_at', date('Y-m-d H:i:s'));
        }

        $attributes = $this->attributes;
        $columns = implode(', ', array_keys($attributes));
        $placeholders = ':' . implode(', :', array_keys($attributes));
        
        $sql = "INSERT INTO {$this->table} ({$columns}) VALUES ({$placeholders})";
        $stmt = $this->db->prepare($sql);
        
        $result = $stmt->execute($attributes);
        
        if ($result) {
            $this->setAttribute($this->primaryKey, $this->db->lastInsertId());
            $this->exists = true;
            $this->syncOriginal();
        }
        
        return $result;
    }

    /**
     * Perform database update
     */
    protected function performUpdate(): bool
    {
        if ($this->timestamps) {
            $this->setAttribute('updated_at', date('Y-m-d H:i:s'));
        }

        $attributes = $this->attributes;
        $id = $attributes[$this->primaryKey];
        unset($attributes[$this->primaryKey]);
        
        $sets = [];
        foreach (array_keys($attributes) as $column) {
            $sets[] = "{$column} = :{$column}";
        }
        
        $sql = "UPDATE {$this->table} SET " . implode(', ', $sets) . " WHERE {$this->primaryKey} = :id";
        $attributes['id'] = $id;
        
        $stmt = $this->db->prepare($sql);
        $result = $stmt->execute($attributes);
        
        if ($result) {
            $this->syncOriginal();
        }
        
        return $result;
    }

    /**
     * Create new instance from database result
     */
    protected function newFromBuilder(array $attributes): self
    {
        $instance = new static();
        $instance->attributes = $attributes;
        $instance->exists = true;
        $instance->syncOriginal();
        
        return $instance;
    }

    /**
     * Sync original attributes
     */
    protected function syncOriginal(): void
    {
        $this->original = $this->attributes;
    }

    /**
     * Get table name
     */
    public function getTable(): string
    {
        return $this->table;
    }

    /**
     * Magic getter
     */
    public function __get(string $key)
    {
        return $this->getAttribute($key);
    }

    /**
     * Magic setter
     */
    public function __set(string $key, $value): void
    {
        $this->setAttribute($key, $value);
    }

    /**
     * Convert to array
     */
    public function toArray(): array
    {
        return $this->attributes;
    }

    /**
     * Convert to JSON
     */
    public function toJson(): string
    {
        return json_encode($this->toArray());
    }

    /**
     * Update or create record
     */
    public static function updateOrCreate(array $attributes, array $values = []): self
    {
        $instance = new static();
        $query = new QueryBuilder($instance->db, $instance->table);
        
        foreach ($attributes as $column => $value) {
            $query->where($column, '=', $value);
        }
        
        $existing = $query->first();
        
        if ($existing) {
            $model = $instance->newFromBuilder($existing);
            $model->fill($values);
            $model->save();
            return $model;
        } else {
            return static::create(array_merge($attributes, $values));
        }
    }

    /**
     * Find or create record
     */
    public static function firstOrCreate(array $attributes, array $values = []): self
    {
        $instance = new static();
        $query = new QueryBuilder($instance->db, $instance->table);
        
        foreach ($attributes as $column => $value) {
            $query->where($column, '=', $value);
        }
        
        $existing = $query->first();
        
        if ($existing) {
            return $instance->newFromBuilder($existing);
        } else {
            return static::create(array_merge($attributes, $values));
        }
    }

    /**
     * Paginate results
     */
    public static function paginate(int $perPage = 15, int $page = 1): array
    {
        $instance = new static();
        $query = new QueryBuilder($instance->db, $instance->table);
        
        $total = $query->count();
        $offset = ($page - 1) * $perPage;
        
        $results = $query->limit($perPage)->offset($offset)->get();
        $models = [];
        
        foreach ($results as $result) {
            $models[] = $instance->newFromBuilder($result);
        }
        
        return [
            'data' => $models,
            'total' => $total,
            'per_page' => $perPage,
            'current_page' => $page,
            'last_page' => ceil($total / $perPage),
            'from' => $offset + 1,
            'to' => min($offset + $perPage, $total)
        ];
    }

    /**
     * Validate model attributes
     */
    public function validate(array $rules = []): array
    {
        $validator = new Validator();
        return $validator->validate($this->attributes, $rules);
    }

    /**
     * Get dirty attributes (changed since last save)
     */
    public function getDirty(): array
    {
        $dirty = [];
        
        foreach ($this->attributes as $key => $value) {
            if (!array_key_exists($key, $this->original) || $this->original[$key] !== $value) {
                $dirty[$key] = $value;
            }
        }
        
        return $dirty;
    }

    /**
     * Check if model is dirty
     */
    public function isDirty(): bool
    {
        return !empty($this->getDirty());
    }

    /**
     * Refresh model from database
     */
    public function refresh(): self
    {
        if (!$this->exists) {
            return $this;
        }
        
        $fresh = static::find($this->getAttribute($this->primaryKey));
        
        if ($fresh) {
            $this->attributes = $fresh->attributes;
            $this->syncOriginal();
        }
        
        return $this;
    }

    /**
     * Clone model
     */
    public function replicate(array $except = []): self
    {
        $attributes = $this->attributes;
        
        // Remove primary key and timestamps
        unset($attributes[$this->primaryKey]);
        if ($this->timestamps) {
            unset($attributes['created_at'], $attributes['updated_at']);
        }
        
        // Remove specified attributes
        foreach ($except as $attribute) {
            unset($attributes[$attribute]);
        }
        
        $instance = new static();
        $instance->fill($attributes);
        
        return $instance;
    }

    /**
     * Scope query to specific school
     */
    public static function forSchool(int $schoolId): QueryBuilder
    {
        $instance = new static();
        return (new QueryBuilder($instance->db, $instance->table))->where('school_id', '=', $schoolId);
    }
}