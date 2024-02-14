<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence;

use App\Domain\Academic\AcademicClass;
use App\Domain\Academic\AcademicRepositoryInterface;
use DateTimeImmutable;
use PDO;

class SqlAcademicRepository implements AcademicRepositoryInterface
{
    public function __construct(
        private readonly PDO $pdo
    ) {
    }

    public function findClassById(int $id): ?AcademicClass
    {
        $stmt = $this->pdo->prepare("SELECT * FROM classes WHERE id = :id");
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$row) {
            return null;
        }

        return $this->hydrate($row);
    }

    public function hasClasses(int $schoolId): bool
    {
        $stmt = $this->pdo->prepare("SELECT COUNT(*) FROM classes WHERE school_id = :id");
        $stmt->execute(['id' => $schoolId]);
        return $stmt->fetchColumn() > 0;
    }

    public function canDeleteClass(int $classId): bool
    {
        $stmt = $this->pdo->prepare("SELECT COUNT(*) FROM schedules WHERE class_id = :id");
        $stmt->execute(['id' => $classId]);
        if ($stmt->fetchColumn() > 0) {
            return false;
        }
        return true;
    }

    public function save(AcademicClass $class): AcademicClass
    {
        return $this->saveClass($class);
    }

    public function classExists(int $schoolId, string $academicYear, string $name): bool
    {
        $stmt = $this->pdo->prepare("
            SELECT COUNT(*) FROM classes 
            WHERE school_id = :school_id AND academic_year = :academic_year AND name = :name
        ");
        $stmt->execute([
            'school_id' => $schoolId,
            'academic_year' => $academicYear,
            'name' => $name,
        ]);
        return $stmt->fetchColumn() > 0;
    }

    public function deleteClass(int $id): void
    {
        $stmt = $this->pdo->prepare("DELETE FROM classes WHERE id = :id");
        $stmt->execute(['id' => $id]);
    }

    public function findClassesBySchool(int $schoolId): array
    {
        $stmt = $this->pdo->prepare("SELECT * FROM classes WHERE school_id = :school_id ORDER BY year_level, name");
        $stmt->execute(['school_id' => $schoolId]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $classes = [];
        foreach ($rows as $row) {
            $classes[] = $this->hydrate($row);
        }

        return $classes;
    }

    public function saveClass(AcademicClass $class): AcademicClass
    {
        if ($class->id === null) {
            $stmt = $this->pdo->prepare("
                INSERT INTO classes (school_id, name, year_level, academic_year, created_at)
                VALUES (:school_id, :name, :year_level, :academic_year, :created_at)
            ");
            $stmt->execute([
                'school_id' => $class->schoolId,
                'name' => $class->name,
                'year_level' => $class->yearLevel,
                'academic_year' => $class->academicYear,
                'created_at' => $class->createdAt->format('Y-m-d H:i:s'),
            ]);
            $id = (int) $this->pdo->lastInsertId();

            return new AcademicClass(
                id: $id,
                schoolId: $class->schoolId,
                name: $class->name,
                yearLevel: $class->yearLevel,
                academicYear: $class->academicYear,
                createdAt: $class->createdAt,
            );
        }

        return $class;
    }

    private function hydrate(array $row): AcademicClass
    {
        return new AcademicClass(
            id: (int) $row['id'],
            schoolId: (int) $row['school_id'],
            name: $row['name'],
            yearLevel: (int) ($row['year_level'] ?? 1),
            academicYear: $row['academic_year'],
            createdAt: new DateTimeImmutable($row['created_at']),
        );
    }
}
