<?php

declare(strict_types=1);

namespace App\Domain\Organization;

interface OrganizationRepositoryInterface
{
    public function findCollegeById(int $id): ?College;

    public function findSchoolById(int $id): ?School;

    /**
     * @return array<College>
     */
    public function getAllColleges(): array;

    /**
     * @return array<School>
     */
    public function getSchoolsByCollege(int $collegeId): array;

    /**
     * Check if a school is soft-locked due to academic activity.
     */
    public function isSchoolLocked(int $schoolId): bool;

    public function saveCollege(College $college): College;

    public function saveSchool(School $school): School;
}
