<?php

declare(strict_types=1);

namespace Krag\Sroute;

use PDO;
use PDOStatement;

/** Short, safe database calls. Values never become part of the SQL text. */
class Db
{
    private ?PDO $pdo = null;

    public function __construct(private readonly string $dsn, private readonly ?string $user = null, #[\SensitiveParameter] private readonly ?string $password = null) {}

    public function pdo(): PDO
    {
        return $this->pdo ??= new PDO($this->dsn, $this->user, $this->password, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
    }

    /** @param array<int|string, mixed> $values */
    public function run(string $sql, array $values = []): PDOStatement
    {
        $statement = $this->pdo()->prepare($sql);
        foreach ($values as $key => $value) {
            if (! is_scalar($value) && $value !== null) {
                throw new SrouteException('A database value must be text, a number, true, false or null.');
            }
            $statement->bindValue(is_int($key) ? $key + 1 : $key, $value, match (true) {
                is_int($value) => PDO::PARAM_INT,
                is_bool($value) => PDO::PARAM_BOOL,
                $value === null => PDO::PARAM_NULL,
                default => PDO::PARAM_STR,
            });
        }
        $statement->execute();

        return $statement;
    }

    /**
     * @param  array<int|string, mixed>  $values
     * @return list<array<string, mixed>>
     */
    public function all(string $sql, array $values = []): array
    {
        return $this->run($sql, $values)->fetchAll();
    }

    /**
     * @param  array<int|string, mixed>  $values
     * @return array<string, mixed>|null
     */
    public function one(string $sql, array $values = []): ?array
    {
        return $this->run($sql, $values)->fetch() ?: null;
    }

    /** @param array<int|string, mixed> $values */
    public function value(string $sql, array $values = []): mixed
    {
        $value = $this->run($sql, $values)->fetchColumn();

        return $value === false ? null : $value;
    }

    /** @return array<string, mixed>|null */
    public function find(string $table, int|string $id): ?array
    {
        return $this->one('SELECT * FROM '.$this->name($table).' WHERE '.$this->name('id').' = ?', [$id]);
    }

    /** @param array<string, mixed> $row */
    public function insert(string $table, array $row): string
    {
        if (! $row) {
            throw new SrouteException("insert('$table') needs at least one value.");
        }
        $columns = implode(', ', array_map($this->name(...), array_keys($row)));
        $this->run('INSERT INTO '.$this->name($table)." ($columns) VALUES (".implode(', ', array_fill(0, count($row), '?')).')', array_values($row));

        return (string) $this->pdo()->lastInsertId();
    }

    /** @param array<string, mixed> $changes */
    public function update(string $table, int|string $id, array $changes): int
    {
        if (! $changes) {
            return 0;
        }
        $set = implode(', ', array_map(fn ($c) => $this->name($c).' = ?', array_keys($changes)));

        return $this->run('UPDATE '.$this->name($table)." SET $set WHERE ".$this->name('id').' = ?', [...array_values($changes), $id])->rowCount();
    }

    public function delete(string $table, int|string $id): int
    {
        return $this->run('DELETE FROM '.$this->name($table).' WHERE '.$this->name('id').' = ?', [$id])->rowCount();
    }

    /** Runs everything or nothing. */
    public function together(callable $work): mixed
    {
        $this->pdo()->beginTransaction();
        try {
            $result = $work($this);
            $this->pdo()->commit();

            return $result;
        } catch (\Throwable $e) {
            if ($this->pdo()->inTransaction()) {
                $this->pdo()->rollBack();
            }
            throw $e;
        }
    }

    private function name(string $name): string
    {
        if (! preg_match('/^[a-zA-Z_][a-zA-Z0-9_]*$/', $name)) {
            throw new SrouteException("\"$name\" is not a safe table or column name.");
        }
        $quote = $this->pdo()->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql' ? '`' : '"';

        return $quote.$name.$quote;
    }
}
