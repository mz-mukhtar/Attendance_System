<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence;

use App\Application\Exception\DuplicateEntityException;
use App\Domain\Organization\College;
use App\Domain\Organization\OrganizationRepositoryInterface;
use App\Domain\Organization\School;
use DateTimeImmutable;
use PDO;
use PDOException;

class SqlOrganizationRepository implements OrganizationRepositoryInterface
{
    public function __construct(
        private readonly PDO $pdo
    ) {
    }

    public function findCollegeById(int $id): ?College
    {
        $stmt = $this->pdo->prepare("SELECT * FROM colleges WHERE id = :id");
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$row) {
            return null;
        }

        return new College(
            (int) $row['id'],
            $row['name'],
            new DateTimeImmutable($row['created_at'])
        );
    }

    public function findSchoolById(int $id): ?School
    {
        $stmt = $this->pdo->prepare("SELECT * FROM schools WHERE id = :id");
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$row) {
            return null;
        }

        return new School(
            (int) $row['id'],
            $row['name'],
            (int) $row['college_id'],
            (int) $row['program_duration_years'],
            new DateTimeImmutable($row['created_at'])
        );
    }

    public function getAllColleges(): array
    {
        $stmt = $this->pdo->query("SELECT * FROM colleges ORDER BY name");
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $colleges = [];
        foreach ($rows as $row) {
            $colleges[] = new College(
                (int) $row['id'],
                $row['name'],
                new DateTimeImmutable($row['created_at'])
            );
        }

        return $colleges;
    }

    public function getSchoolsByCollege(int $collegeId): array
    {
        $stmt = $this->pdo->prepare("SELECT * FROM schools WHERE college_id = :college_id ORDER BY name");
        $stmt->execute(['college_id' => $collegeId]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $schools = [];
        foreach ($rows as $row) {
            $schools[] = new School(
                (int) $row['id'],
                $row['name'],
                (int) $row['college_id'],
                (int) $row['program_duration_years'],
                new DateTimeImmutable($row['created_at'])
            );
        }

        return $schools;
    }

    public function isSchoolLocked(int $schoolId): bool
    {
        $stmt = $this->pdo->prepare("SELECT COUNT(*) FROM classes WHERE school_id = :id");
        $stmt->execute(['id' => $schoolId]);
        if ($stmt->fetchColumn() > 0) {
            return true;
        }

        $stmt = $this->pdo->prepare("SELECT COUNT(*) FROM attendance_policies WHERE school_id = :id");
        $stmt->execute(['id' => $schoolId]);
        if ($stmt->fetchColumn() > 0) {
            return true;
        }

        return false;
    }

    public function saveCollege(College $college): College
    {
        if ($college->getId() === 0) {
            try {
                $stmt = $this->pdo->prepare("
                    INSERT INTO colleges (name, created_at) 
                    VALUES (:name, :created_at)
                ");
                $stmt->execute([
                    'name' => $college->getName(),
                    'created_at' => $college->getCreatedAt()->format('Y-m-d H:i:s'),
                ]);
                $id = (int) $this->pdo->lastInsertId();

                return new College(
                    $id,
                    $college->getName(),
                    $college->getCreatedAt()
                );
            } catch (PDOException $e) {
                $errorCode = (string) $e->getCode();
                if ($errorCode === '23000' || str_contains($e->getMessage(), 'Duplicate entry')) {
                    throw new DuplicateEntityException('college', 'name', $college->getName());
                }
                throw $e;
            }
        }
        return $college;
    }

    public function saveSchool(School $school): School
    {
        if ($school->getId() === 0) {
            try {
                $stmt = $this->pdo->prepare("
                    INSERT INTO schools (name, college_id, program_duration_years, created_at) 
                    VALUES (:name, :college_id, :duration, :created_at)
                ");
                $stmt->execute([
                    'name' => $school->getName(),
                    'college_id' => $school->getCollegeId(),
                    'duration' => $school->getProgramDurationYears(),
                    'created_at' => $school->getCreatedAt()->format('Y-m-d H:i:s'),
                ]);
                $id = (int) $this->pdo->lastInsertId();

                return new School(
                    $id,
                    $school->getName(),
                    $school->getCollegeId(),
                    $school->getProgramDurationYears(),
                    $school->getCreatedAt()
                );
            } catch (PDOException $e) {
                $errorCode = (string) $e->getCode();
                if ($errorCode === '23000' || str_contains($e->getMessage(), 'Duplicate entry')) {
                    throw new DuplicateEntityException('school', 'name', $school->getName());
                }
                throw $e;
            }
        }
        return $school;
    }
}
