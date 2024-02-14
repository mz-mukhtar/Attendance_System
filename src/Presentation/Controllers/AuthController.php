<?php

declare(strict_types=1);

namespace App\Presentation\Controllers;

use App\Application\Auth\AuthService;
use App\Application\DTO\LoginRequestDTO;
use RuntimeException;

final class AuthController
{
    public function __construct(
        private readonly AuthService $authService,
    ) {
    }

    /**
     * Handle a login request.
     *
     * Expected input: JSON body with `email` and `password`.
     */
    public function login(): void
    {
        header('Content-Type: application/json; charset=UTF-8');

        $rawBody = file_get_contents('php://input');

        if ($rawBody === false) {
            $this->respondWithJson(
                ['error' => 'Invalid request body'],
                400
            );

            return;
        }

        $data = json_decode($rawBody, true);

        if (!is_array($data)) {
            $this->respondWithJson(
                ['error' => 'Malformed JSON payload'],
                400
            );

            return;
        }

        $email = isset($data['email']) && is_string($data['email']) ? $data['email'] : '';
        $password = isset($data['password']) && is_string($data['password']) ? $data['password'] : '';

        if ($email === '' || $password === '') {
            $this->respondWithJson(
                ['error' => 'Email and password are required'],
                422
            );

            return;
        }

        $dto = new LoginRequestDTO($email, $password);

        try {
            $result = $this->authService->login($dto);
        } catch (RuntimeException $e) {
            // Generic auth failure, do not expose internal reasons
            $this->respondWithJson(
                ['error' => 'Invalid credentials'],
                401
            );

            return;
        } catch (\Throwable $e) {
            // Unexpected errors
            $this->respondWithJson(
                ['error' => 'Authentication service unavailable'],
                500
            );

            return;
        }

        $this->respondWithJson($result, 200);
    }

    /**
     * Helper to send a JSON response with status code.
     *
     * @param array<string,mixed> $data
     */
    private function respondWithJson(array $data, int $statusCode): void
    {
        http_response_code($statusCode);
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
    }
}


