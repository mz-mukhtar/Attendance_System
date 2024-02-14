<?php

declare(strict_types=1);

namespace App\Presentation\Controller;

use App\Application\Service\TeacherAttendanceService;
use App\Domain\User\UserRepositoryInterface;
use App\Presentation\Exception\ValidationException;
use App\Presentation\Validation\RequestValidator;

/**
 * Controller for teacher attendance management.
 */
final class TeacherAttendanceController extends BaseController
{
    public function __construct(
        UserRepositoryInterface $userRepository,
        private readonly TeacherAttendanceService $attendanceService,
        private readonly RequestValidator $validator,
    ) {
        parent::__construct($userRepository);
    }

    /**
     * Mark teacher attendance for a session.
     *
     * Expected request body:
     * {
     *   "sessionId": 123,
     *   "status": "ARRIVED" // or "ABSENT"
     * }
     */
    public function mark(): void
    {
        try {
            // Parse request body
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

            // Validate input
            try {
                $validatedData = $this->validator->validate($data, [
                    'sessionId' => 'required|integer',
                    'status' => 'required|string',
                ]);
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

            // Get authenticated user and audit context
            $actor = $this->getAuthenticatedUser();
            $context = $this->getAuditContext();

            // Delegate to service layer
            $attendance = $this->attendanceService->markAttendance(
                actor: $actor,
                sessionId: (int) $validatedData['sessionId'],
                input: (string) $validatedData['status'],
                auditContext: $context,
            );

            // Return success response
            $this->jsonResponse([
                'message' => 'Teacher attendance recorded successfully',
                'data' => [
                    'id' => $attendance->id,
                    'sessionId' => $attendance->sessionId,
                    'teacherId' => $attendance->teacherId,
                    'status' => $attendance->systemStatus->name,
                    'arrivalTimestamp' => $attendance->arrivalTimestamp?->format('c'),
                ],
            ], 201);
        } catch (\Throwable $e) {
            // Let GlobalExceptionHandler handle domain exceptions
            throw $e;
        }
    }
}
