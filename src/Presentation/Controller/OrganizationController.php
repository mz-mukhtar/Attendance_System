<?php

declare(strict_types=1);

namespace App\Presentation\Controller;

use App\Application\Service\OrganizationService;
use App\Domain\User\UserRepositoryInterface;
use App\Presentation\Exception\ValidationException;
use App\Presentation\Validation\RequestValidator;

/**
 * Controller for organizational hierarchy management.
 */
final class OrganizationController extends BaseController
{
    public function __construct(
        UserRepositoryInterface $userRepository,
        private readonly OrganizationService $organizationService,
        private readonly RequestValidator $validator,
    ) {
        parent::__construct($userRepository);
    }

    /**
     * Create a new Campus.
     * Body: { "name": "Main Campus", "code": "MAIN" }
     */
    public function createCampus(): void
    {
        $this->handleCreation(function (array $data, $actor, $context) {
            return $this->organizationService->createCampus(
                $actor,
                (string) $data['name'],
                (string) $data['code'],
                $context
            );
        }, [
            'name' => 'required|string',
            'code' => 'required|string',
        ]);
    }

    /**
     * Create a new College.
     * Body: { "name": "College of Engineering", "campusId": 1 }
     */
    public function createCollege(): void
    {
        $this->handleCreation(function (array $data, $actor, $context) {
            return $this->organizationService->createCollege(
                $actor,
                (string) $data['name'],
                (int) $data['campusId'],
                $context
            );
        }, [
            'name' => 'required|string',
            'campusId' => 'required|integer',
        ]);
    }

    /**
     * Create a new School.
     * Body: { "name": "School of Computer Science", "collegeId": 1, "programDurationYears": 4 }
     */
    public function createSchool(): void
    {
        $this->handleCreation(function (array $data, $actor, $context) {
            return $this->organizationService->createSchool(
                $actor,
                (string) $data['name'],
                (int) $data['collegeId'],
                (int) $data['programDurationYears'],
                $context
            );
        }, [
            'name' => 'required|string',
            'collegeId' => 'required|integer',
            'programDurationYears' => 'required|integer',
        ]);
    }

    /**
     * List all campuses.
     * GET /api/organization/campuses
     */
    public function listCampuses(): void
    {
        try {
            $actor = $this->getAuthenticatedUser();
            $context = $this->getAuditContext();

            $campuses = $this->organizationService->getAllCampuses($actor, $context);

            $this->jsonResponse([
                'data' => array_map(function ($campus) {
                    return [
                        'id' => $campus->getId(),
                        'name' => $campus->getName(),
                        'code' => $campus->getCode(),
                    ];
                }, $campuses),
            ]);
        } catch (\Throwable $e) {
            throw $e;
        }
    }

    /**
     * List colleges for a campus.
     * GET /api/organization/colleges?campusId=1
     */
    public function listColleges(): void
    {
        try {
            $campusId = isset($_GET['campusId']) ? (int)$_GET['campusId'] : null;
            if ($campusId === null) {
                $this->errorResponse('campusId query parameter is required', 400);
                return;
            }

            $actor = $this->getAuthenticatedUser();
            $context = $this->getAuditContext();

            $colleges = $this->organizationService->getCollegesByCampus($actor, $campusId, $context);

            $this->jsonResponse([
                'data' => array_map(function ($college) {
                    return [
                        'id' => $college->getId(),
                        'name' => $college->getName(),
                        'campus_id' => $college->getCampusId(),
                    ];
                }, $colleges),
            ]);
        } catch (\Throwable $e) {
            throw $e;
        }
    }

    /**
     * List schools for a college.
     * GET /api/organization/schools?collegeId=1
     */
    public function listSchools(): void
    {
        try {
            $collegeId = isset($_GET['collegeId']) ? (int)$_GET['collegeId'] : null;
            if ($collegeId === null) {
                $this->errorResponse('collegeId query parameter is required', 400);
                return;
            }

            $actor = $this->getAuthenticatedUser();
            $context = $this->getAuditContext();

            $schools = $this->organizationService->getSchoolsByCollege($actor, $collegeId, $context);

            $this->jsonResponse([
                'data' => array_map(function ($school) {
                    return [
                        'id' => $school->getId(),
                        'name' => $school->getName(),
                        'college_id' => $school->getCollegeId(),
                        'program_duration_years' => $school->getProgramDurationYears(),
                    ];
                }, $schools),
            ]);
        } catch (\Throwable $e) {
            throw $e;
        }
    }

    /**
     * Delete a School.
     * Path Param: id
     */
    public function deleteSchool(int $id): void
    {
        try {
            $actor = $this->getAuthenticatedUser();
            $context = $this->getAuditContext();

            $this->organizationService->deleteSchool($actor, $id, $context);

            $this->jsonResponse(['message' => 'School deleted successfully'], 200);
        } catch (\Throwable $e) {
            throw $e;
        }
    }

    private function handleCreation(callable $serviceMethod, array $rules): void
    {
        try {
            $rawBody = file_get_contents('php://input');
            if ($rawBody === false) {
                $this->errorResponse('Invalid request body', 400);
                return;
            }

            $data = json_decode($rawBody, true);
            if (!is_array($data)) {
                $this->errorResponse('Malformed JSON payload', 400);
                return;
            }

            try {
                $validatedData = $this->validator->validate($data, $rules);
            } catch (ValidationException $e) {
                $this->jsonResponse([
                    'error' => [
                        'code' => 'VALIDATION_ERROR',
                        'message' => 'Validation failed',
                        'details' => $e->getErrors(),
                    ],
                ], 422);
                return;
            }

            $actor = $this->getAuthenticatedUser();
            $context = $this->getAuditContext();

            $entity = $serviceMethod($validatedData, $actor, $context);

            // Return full entity data based on type
            $data = [
                'id' => $entity->getId(),
                'name' => $entity->getName(),
            ];

            // Add type-specific fields
            if (method_exists($entity, 'getCode')) {
                $data['code'] = $entity->getCode();
            }
            if (method_exists($entity, 'getCampusId')) {
                $data['campus_id'] = $entity->getCampusId();
            }
            if (method_exists($entity, 'getCollegeId')) {
                $data['college_id'] = $entity->getCollegeId();
            }
            if (method_exists($entity, 'getProgramDurationYears')) {
                $data['program_duration_years'] = $entity->getProgramDurationYears();
            }

            $this->jsonResponse([
                'message' => 'Created successfully',
                'data' => $data,
            ], 201);
        } catch (\Throwable $e) {
            throw $e;
        }
    }
}
