<?php

declare(strict_types=1);

namespace App\Presentation\Controller;

use App\Application\Service\ScheduleService;
use App\Domain\User\UserRepositoryInterface;
use App\Presentation\Exception\ValidationException;
use App\Presentation\Validation\RequestValidator;

/**
 * Controller for schedule management endpoints.
 *
 * This controller demonstrates the thin controller pattern:
 * - Parses HTTP request
 * - Validates input
 * - Delegates to service layer
 * - Returns standardized responses
 */
final class ScheduleController extends BaseController
{
    public function __construct(
        UserRepositoryInterface $userRepository,
        private readonly ScheduleService $scheduleService,
        private readonly RequestValidator $validator,
    ) {
        parent::__construct($userRepository);
    }

    /**
     * Create a new schedule.
     *
     * Expected request body:
     * {
     *   "classId": 1,
     *   "teacherId": 5,
     *   "subject": "Mathematics",
     *   "day": 1,
     *   "start": "09:00",
     *   "end": "10:30"
     * }
     */
    public function create(): void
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
                    'classId' => 'required|integer',
                    'teacherId' => 'required|integer',
                    'subject' => 'required|string',
                    'day' => 'required|integer',
                    'start' => 'required|string',
                    'end' => 'required|string',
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
            $schedule = $this->scheduleService->createSchedule(
                actor: $actor,
                classId: (int)$validatedData['classId'],
                teacherId: (int)$validatedData['teacherId'],
                subject: (string)$validatedData['subject'],
                day: (int)$validatedData['day'],
                start: (string)$validatedData['start'],
                end: (string)$validatedData['end'],
                auditContext: $context,
            );

            // Return success response
            $this->jsonResponse([
                'message' => 'Schedule created successfully',
                'data' => [
                    'id' => $schedule->id,
                    'classId' => $schedule->classId,
                    'teacherId' => $schedule->teacherId,
                    'subjectName' => $schedule->subjectName,
                    'dayOfWeek' => $schedule->dayOfWeek,
                    'startTime' => $schedule->startTime,
                    'endTime' => $schedule->endTime,
                ],
            ], 201);
        } catch (\Throwable $e) {
            // Let GlobalExceptionHandler handle the exception
            // This catch is here for safety, but exceptions should bubble up
            throw $e;
        }
    }
}

