<?php

declare(strict_types=1);

namespace App\Domain\Academic;

interface AcademicRepositoryInterface
{
    /**
     * Save an academic class entity.
     */
    public function saveClass(AcademicClass $class): AcademicClass;

    /**
     * Find an academic class by ID.
     */
    public function findClassById(int $id): ?AcademicClass;

    /**
     * Find all classes for a specific school.
     *
     * @return array<AcademicClass>
     */
    public function findClassesBySchool(int $schoolId): array;

    /**
     * Check if a school has any classes.
     *
     * Used for data integrity checks to prevent school deletion when classes exist.
     *
     * @param int $schoolId School ID to check
     *
     * @return bool True if school has classes, false otherwise
     */
    public function hasClasses(int $schoolId): bool;

    /**
     * Check if a class with the same school, academic year, and name already exists.
     */
    public function classExists(int $schoolId, string $academicYear, string $name): bool;

    /**
     * Check if a class can be deleted (no students or schedules attached).
     *
     * TODO: Implement logic to check for:
     * - Students assigned to this class
     * - Schedules linked to this class
     * - Attendance sessions for this class
     *
     * Returns false if any dependencies exist, true otherwise.
     */
    public function canDeleteClass(int $id): bool;

    /**
     * Delete an academic class.
     */
    public function deleteClass(int $id): void;
}

