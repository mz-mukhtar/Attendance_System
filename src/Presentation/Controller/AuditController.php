<?php

declare(strict_types=1);

namespace App\Presentation\Controller;

use App\Application\Service\AuditAccessService;
use App\Domain\Audit\AuditLog;
use App\Domain\User\UserRepositoryInterface;
use App\Presentation\Exception\ValidationException;
use App\Presentation\Validation\RequestValidator;
use DateTimeImmutable;
use InvalidArgumentException;

/**
 * Controller for audit log access endpoints.
 *
 * Provides role-based access to audit logs for compliance and investigation purposes.
 */
final class AuditController extends BaseController
{
    public function __construct(
        UserRepositoryInterface $userRepository,
        private readonly AuditAccessService $auditAccessService,
        private readonly RequestValidator $validator,
    ) {
        parent::__construct($userRepository);
    }

    /**
     * Get audit logs with optional filters.
     *
     * Query parameters:
     * - actorId (int, optional): Filter by actor user ID
     * - entityType (string, optional): Filter by entity type
     * - entityId (string, optional): Filter by entity ID
     * - action (string, optional): Filter by action name
     * - startDate (string, optional): Start date in 'Y-m-d' format
     * - endDate (string, optional): End date in 'Y-m-d' format
     * - limit (int, optional): Maximum results (default: 100, max: 1000)
     * - offset (int, optional): Pagination offset (default: 0)
     *
     * Example: GET /audit?actorId=5&startDate=2024-01-01&endDate=2024-01-31
     */
    public function index(): void
    {
        try {
            // Get query parameters
            $queryParams = $_GET ?? [];

            // Validate optional filters
            $validatedFilters = [];
            try {
                if (isset($queryParams['actorId'])) {
                    $validatedFilters['actorId'] = $this->validator->validate(
                        ['actorId' => $queryParams['actorId']],
                        ['actorId' => 'integer']
                    )['actorId'];
                }

                if (isset($queryParams['entityType'])) {
                    $validatedFilters['entityType'] = $this->validator->validate(
                        ['entityType' => $queryParams['entityType']],
                        ['entityType' => 'string']
                    )['entityType'];
                }

                if (isset($queryParams['entityId'])) {
                    $validatedFilters['entityId'] = $this->validator->validate(
                        ['entityId' => $queryParams['entityId']],
                        ['entityId' => 'string']
                    )['entityId'];
                }

                if (isset($queryParams['action'])) {
                    $validatedFilters['action'] = $this->validator->validate(
                        ['action' => $queryParams['action']],
                        ['action' => 'string']
                    )['action'];
                }

                // Validate date range
                if (isset($queryParams['startDate']) || isset($queryParams['endDate'])) {
                    $startDate = $queryParams['startDate'] ?? null;
                    $endDate = $queryParams['endDate'] ?? null;

                    if ($startDate !== null) {
                        $this->validateDate($startDate);
                    }
                    if ($endDate !== null) {
                        $this->validateDate($endDate);
                    }

                    if ($startDate !== null && $endDate !== null) {
                        $start = new DateTimeImmutable($startDate);
                        $end = new DateTimeImmutable($endDate . ' 23:59:59');

                        if ($start > $end) {
                            throw new InvalidArgumentException('startDate must be before endDate.');
                        }

                        $validatedFilters['dateRange'] = [
                            'start' => $start,
                            'end' => $end,
                        ];
                    } elseif ($startDate !== null) {
                        $validatedFilters['dateRange'] = [
                            'start' => new DateTimeImmutable($startDate),
                            'end' => new DateTimeImmutable('now'),
                        ];
                    } elseif ($endDate !== null) {
                        $validatedFilters['dateRange'] = [
                            'start' => new DateTimeImmutable('1970-01-01'),
                            'end' => new DateTimeImmutable($endDate . ' 23:59:59'),
                        ];
                    }
                }

                // Validate pagination
                if (isset($queryParams['limit'])) {
                    $validatedFilters['limit'] = $this->validator->validate(
                        ['limit' => $queryParams['limit']],
                        ['limit' => 'integer']
                    )['limit'];
                }

                if (isset($queryParams['offset'])) {
                    $validatedFilters['offset'] = $this->validator->validate(
                        ['offset' => $queryParams['offset']],
                        ['offset' => 'integer']
                    )['offset'];
                }
            } catch (ValidationException $e) {
                $this->jsonResponse([
                    'error' => [
                        'code' => 'VALIDATION_ERROR',
                        'message' => 'Validation failed',
                        'details' => $e->getErrors(),
                    ],
                ], 422);
                return;
            } catch (InvalidArgumentException $e) {
                $this->errorResponse($e->getMessage(), 422, 'VALIDATION_ERROR');
                return;
            }

            // Get authenticated user and audit context
            $actor = $this->getAuthenticatedUser();
            $context = $this->getAuditContext();

            // Retrieve logs with role-based scoping
            $logs = $this->auditAccessService->getLogs($actor, $validatedFilters, $context);

            // Format response
            $this->jsonResponse([
                'data' => array_map(
                    fn (AuditLog $log) => $this->formatLogEntry($log),
                    $logs
                ),
                'meta' => [
                    'count' => count($logs),
                    'filters' => $validatedFilters,
                ],
            ]);
        } catch (\Throwable $e) {
            // Let GlobalExceptionHandler handle the exception
            throw $e;
        }
    }

    /**
     * Format an audit log entry for API response.
     *
     * @return array<string, mixed>
     */
    private function formatLogEntry(AuditLog $log): array
    {
        return [
            'id' => $log->id,
            'action' => $log->action,
            'entityType' => $log->entityType,
            'entityId' => $log->entityId,
            'type' => $log->type->value,
            'actor' => [
                'userId' => $log->context->actorUserId,
                'roleId' => $log->context->roleId,
            ],
            'metadata' => $log->metadata,
            'timestamp' => $log->createdAt->format('c'),
            'correlationId' => $log->context->correlationId,
            'ipAddress' => $log->context->ipAddress,
            'userAgent' => $log->context->userAgent,
        ];
    }

    /**
     * Validate date format is 'Y-m-d'.
     *
     * @throws InvalidArgumentException if format is invalid
     */
    private function validateDate(string $date): void
    {
        $parsed = DateTimeImmutable::createFromFormat('Y-m-d', $date);
        if ($parsed === false || $parsed->format('Y-m-d') !== $date) {
            throw new InvalidArgumentException(
                "Invalid date format. Expected 'Y-m-d' (e.g., '2024-01-15'), got: '{$date}'."
            );
        }
    }
}

