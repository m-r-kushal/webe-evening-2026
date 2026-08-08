<?php

declare(strict_types=1);

namespace App;

use PDO;
use PDOException;

/**
 * All database access for users. Every method uses a prepared statement —
 * no value is ever glued into the SQL string.
 */
final class UserRepository
{
    public function __construct(private readonly PDO $pdo) {}

    /** @return User[] */
    public function all(): array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM users ORDER BY id');
        $stmt->execute();
        $rows = $stmt->fetchAll();

        return array_map([$this, 'hydrate'], $rows);
    }

    public function find(int $id): ?User
    {
        $stmt = $this->pdo->prepare('SELECT * FROM users WHERE id = :id');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();

        return $row ? $this->hydrate($row) : null;
    }

    public function create(User $user): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO users (name, age, address, email, status)
             VALUES (:name, :age, :address, :email, :status)'
        );
        $stmt->execute([
            'name'    => $user->name,
            'age'     => $user->age,
            'address' => $user->address,
            'email'   => $user->email,
            'status'  => $user->status->value,
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    public function update(int $id, Status $status): bool
    {
        $stmt = $this->pdo->prepare('UPDATE users SET status = :status WHERE id = :id');

        return $stmt->execute(['status' => $status->value, 'id' => $id]);
    }

    public function delete(int $id): bool
    {
        $stmt = $this->pdo->prepare('DELETE FROM users WHERE id = :id');

        return $stmt->execute(['id' => $id]);
    }

    /**
     * Insert many users as one unit of work: either all rows land, or none do.
     *
     * @param User[] $users
     */
    public function seedMany(array $users): void
    {
        $this->pdo->beginTransaction();

        try {
            foreach ($users as $user) {
                $this->create($user);
            }
            $this->pdo->commit();
        } catch (PDOException $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    /** Turn one database row into a User object. */
    private function hydrate(array $row): User
    {
        return new User(
            name: $row['name'],
            age: (int) $row['age'],
            address: $row['address'],
            email: $row['email'],
            status: Status::from($row['status']),
            id: (int) $row['id'],
        );
    }
}
