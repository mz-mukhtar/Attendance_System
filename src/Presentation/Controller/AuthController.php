<?php

declare(strict_types=1);

namespace App\Presentation\Controller;

use App\Application\Service\AuthService;
use App\Domain\User\UserRepositoryInterface;
use App\Presentation\Validation\RequestValidator;

/**
 * Authentication controller handling login requests.
 *
 * Follows the thin controller pattern:
 * - Parses and validates input
 * - Delegates to AuthService
 * - Returns standardized JSON response
 */
final class AuthController extends BaseController
{
    public function __construct(
        UserRepositoryInterface $userRepository,
        private readonly AuthService $authService,
        private readonly RequestValidator $validator,
    ) {
        parent::__construct($userRepository);
    }

    /**
     * POST /api/auth/login
     *
     * Request body: { "email": "...", "password": "..." }
     * Response: { "token": "...", "expires_in": 3600, "user": { "id": 1, "role_id": 1 } }
     */
    public function login(): void
    {
        try {
            $rawBody = file_get_contents('php://input');
            error_log("AUTH LOGIN - Raw body received: " . ($rawBody ?: '(empty)'));
            error_log("AUTH LOGIN - Content-Type: " . ($_SERVER['CONTENT_TYPE'] ?? '(not set)'));

            $input = json_decode($rawBody ?: '{}', true);

            if (!is_array($input) || empty($input)) {
                $this->errorResponse('Invalid JSON body.', 400, 'INVALID_REQUEST');
                return;
            }

            $validated = $this->validator->validate($input, [
                'email' => 'required|email',
                'password' => 'required|string',
            ]);

            $result = $this->authService->login(
                $validated['email'],
                $validated['password'],
            );

            $this->jsonResponse($result);
        } catch (\App\Presentation\Exception\ValidationException $e) {
            $this->errorResponse($e->getCombinedMessage(), 422, 'VALIDATION_ERROR');
        } catch (\RuntimeException $e) {
            $this->errorResponse($e->getMessage(), 401, 'AUTHENTICATION_FAILED');
        }
    }
}
