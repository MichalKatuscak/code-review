<?php

namespace App\Models;

use App\Config\Database;
use PDO;

abstract class Model
{
    protected static string $table;
    protected static array $fillable = [];

    protected array $attributes = [];
    protected array $original = [];

    public function __construct(array $attributes = [])
    {
        $this->fill($attributes);
        $this->original = $this->attributes;
    }

    public function fill(array $attributes): self
    {
        foreach ($attributes as $key => $value) {
            // Always allow id, created_at, and updated_at regardless of fillable
            if ($key === 'id' || $key === 'created_at' || $key === 'updated_at') {
                $this->attributes[$key] = $value;
            } elseif (in_array($key, static::$fillable) || empty(static::$fillable)) {
                $this->attributes[$key] = $value;
            }
        }
        return $this;
    }

    public function __get(string $key)
    {
        return $this->attributes[$key] ?? null;
    }

    public function __set(string $key, $value): void
    {
        if (in_array($key, static::$fillable) || empty(static::$fillable)) {
            $this->attributes[$key] = $value;
        }
    }

    public static function find(int $id): ?static
    {
        $db = Database::getInstance();
        $stmt = $db->prepare("SELECT * FROM " . static::$table . " WHERE id = ?");
        $stmt->execute([$id]);
        $data = $stmt->fetch();

        return $data ? new static($data) : null;
    }

    public static function findBy(string $column, $value): ?static
    {
        $db = Database::getInstance();
        $stmt = $db->prepare("SELECT * FROM " . static::$table . " WHERE $column = ? LIMIT 1");
        $stmt->execute([$value]);
        $data = $stmt->fetch();

        return $data ? new static($data) : null;
    }

    public static function all(): array
    {
        $db = Database::getInstance();
        $stmt = $db->query("SELECT * FROM " . static::$table);
        $results = [];

        while ($row = $stmt->fetch()) {
            $results[] = new static($row);
        }

        return $results;
    }

    public static function where(string $column, $value): array
    {
        $db = Database::getInstance();
        $stmt = $db->prepare("SELECT * FROM " . static::$table . " WHERE $column = ?");
        $stmt->execute([$value]);
        $results = [];

        while ($row = $stmt->fetch()) {
            $results[] = new static($row);
        }

        return $results;
    }

    public function save(): bool
    {
        $db = Database::getInstance();

        if (isset($this->attributes['id'])) {
            error_log("Model::save() - UPDATE mode, ID=" . $this->attributes['id']);
            return $this->update();
        }

        // Insert
        error_log("Model::save() - INSERT mode");
        $this->attributes['created_at'] = date('Y-m-d H:i:s');
        if (array_key_exists('updated_at', $this->attributes) || in_array('updated_at', static::$fillable)) {
            $this->attributes['updated_at'] = date('Y-m-d H:i:s');
        }

        $columns = array_keys($this->attributes);
        $placeholders = array_fill(0, count($columns), '?');

        $sql = sprintf(
            "INSERT INTO %s (%s) VALUES (%s)",
            static::$table,
            implode(', ', $columns),
            implode(', ', $placeholders)
        );

        error_log("Model::save() - SQL: " . $sql);
        error_log("Model::save() - Values: " . json_encode(array_values($this->attributes)));

        $stmt = $db->prepare($sql);

        try {
            $result = $stmt->execute(array_values($this->attributes));

            if ($result) {
                $this->attributes['id'] = $db->lastInsertId();
                $this->original = $this->attributes;
                error_log("Model::save() - INSERT success, new ID=" . $this->attributes['id']);
            }

            return $result;
        } catch (\PDOException $e) {
            error_log("Model::save() - INSERT failed: " . $e->getMessage());
            throw $e;
        }
    }

    public function update(): bool
    {
        $db = Database::getInstance();

        // Only set updated_at if the column exists in the attributes
        if (array_key_exists('updated_at', $this->attributes) || in_array('updated_at', static::$fillable)) {
            $this->attributes['updated_at'] = date('Y-m-d H:i:s');
        }

        $sets = [];
        $values = [];

        foreach ($this->attributes as $key => $value) {
            if ($key !== 'id' && $key !== 'created_at') {
                $sets[] = "$key = ?";
                $values[] = $value;
            }
        }

        $values[] = $this->attributes['id'];

        $sql = sprintf(
            "UPDATE %s SET %s WHERE id = ?",
            static::$table,
            implode(', ', $sets)
        );

        $stmt = $db->prepare($sql);
        $result = $stmt->execute($values);

        if ($result) {
            $this->original = $this->attributes;
        }

        return $result;
    }

    public function delete(): bool
    {
        if (!isset($this->attributes['id'])) {
            return false;
        }

        $db = Database::getInstance();
        $stmt = $db->prepare("DELETE FROM " . static::$table . " WHERE id = ?");
        return $stmt->execute([$this->attributes['id']]);
    }

    public function toArray(): array
    {
        return $this->attributes;
    }

    public function toJson(): string
    {
        return json_encode($this->attributes);
    }
}
