<?php

declare(strict_types=1);

namespace App\Core;

use App\Config\Database;
use InvalidArgumentException;
use PDO;
use PDOStatement;

abstract class Model
{
    protected PDO $db;
    protected string $table = '';
    protected string $primaryKey = 'id';

    public function __construct(?PDO $pdo = null)
    {
        $this->db = $pdo ?? Database::getConnection();
    }

    /**
     * Menjalankan SQL query menggunakan PDO Prepared Statement.
     *
     * @param array<int|string, mixed> $params
     */
    public function query(string $sql, array $params = []): PDOStatement
    {
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return $stmt;
    }

    /**
     * Mengambil satu baris hasil query.
     *
     * @param array<int|string, mixed> $params
     * @return array<string, mixed>|null
     */
    public function fetchOne(string $sql, array $params = []): ?array
    {
        $row = $this->query($sql, $params)->fetch();

        return is_array($row) ? $row : null;
    }

    /**
     * Mengambil seluruh baris hasil query.
     *
     * @param array<int|string, mixed> $params
     * @return array<int, array<string, mixed>>
     */
    public function fetchAll(string $sql, array $params = []): array
    {
        return $this->query($sql, $params)->fetchAll();
    }

    /**
     * Mengambil nilai kolom tunggal dari baris pertama hasil query.
     *
     * @param array<int|string, mixed> $params
     */
    public function fetchValue(string $sql, array $params = []): mixed
    {
        return $this->query($sql, $params)->fetchColumn();
    }

    /**
     * Mengambil satu record berdasarkan primary key.
     *
     * @return array<string, mixed>|null
     */
    public function find(int $id): ?array
    {
        $table = $this->assertValidIdentifier($this->table);
        $pk = $this->assertValidIdentifier($this->primaryKey);

        $sql = "SELECT * FROM {$table} WHERE {$pk} = :id LIMIT 1";

        return $this->fetchOne($sql, ['id' => $id]);
    }

    /**
     * Mengambil seluruh record dari tabel model.
     *
     * @return array<int, array<string, mixed>>
     */
    public function all(): array
    {
        $table = $this->assertValidIdentifier($this->table);

        return $this->fetchAll("SELECT * FROM {$table}");
    }

    /**
     * Menyimpan record baru dan mengembalikan ID terakhir.
     *
     * @param array<string, mixed> $data
     */
    public function create(array $data): int
    {
        if ($data === []) {
            throw new InvalidArgumentException('Data insert tidak boleh kosong.');
        }

        $table = $this->assertValidIdentifier($this->table);
        $columns = [];
        $placeholders = [];
        $params = [];

        foreach ($data as $column => $value) {
            $safeCol = $this->assertValidIdentifier((string) $column);
            $columns[] = $safeCol;
            $placeholders[] = ':' . $safeCol;
            $params[$safeCol] = $value;
        }

        $sql = sprintf(
            'INSERT INTO %s (%s) VALUES (%s)',
            $table,
            implode(', ', $columns),
            implode(', ', $placeholders)
        );

        $this->query($sql, $params);

        return (int) $this->db->lastInsertId();
    }

    /**
     * Memperbarui record berdasarkan primary key.
     *
     * @param array<string, mixed> $data
     */
    public function update(int $id, array $data): bool
    {
        if ($data === []) {
            throw new InvalidArgumentException('Data update tidak boleh kosong.');
        }

        $table = $this->assertValidIdentifier($this->table);
        $pk = $this->assertValidIdentifier($this->primaryKey);

        $assignments = [];
        $params = ['_pk_id' => $id];

        foreach ($data as $column => $value) {
            $safeCol = $this->assertValidIdentifier((string) $column);
            $assignments[] = "{$safeCol} = :set_{$safeCol}";
            $params['set_' . $safeCol] = $value;
        }

        $sql = sprintf(
            'UPDATE %s SET %s WHERE %s = :_pk_id',
            $table,
            implode(', ', $assignments),
            $pk
        );

        return $this->query($sql, $params)->rowCount() > 0;
    }

    /**
     * Menghapus record berdasarkan primary key.
     */
    public function delete(int $id): bool
    {
        $table = $this->assertValidIdentifier($this->table);
        $pk = $this->assertValidIdentifier($this->primaryKey);

        $sql = "DELETE FROM {$table} WHERE {$pk} = :id";

        return $this->query($sql, ['id' => $id])->rowCount() > 0;
    }

    public function beginTransaction(): bool
    {
        return $this->db->beginTransaction();
    }

    public function commit(): bool
    {
        return $this->db->commit();
    }

    public function rollBack(): bool
    {
        return $this->db->rollBack();
    }

    protected function assertValidIdentifier(string $identifier): string
    {
        if (preg_match('/^[a-zA-Z_][a-zA-Z0-9_]*$/', $identifier) !== 1) {
            throw new InvalidArgumentException("Identifier SQL tidak valid: {$identifier}");
        }

        return $identifier;
    }
}
