<?php

declare(strict_types=1);

namespace App\Application\Auth;

use App\Application\DTO\LoginRequestDTO;
use App\Application\Exception\UserDeactivatedException;
use App\Domain\User\User;
use App\Domain\User\UserRepositoryInterface;
use App\Infrastructure\Auth\JwtService;
use RuntimeException;

final class AuthService
{
    public function __construct(
        private readonly UserRepositoryInterface $userRepository,
        private readonly JwtService $jwtService,
    ) {
    }

    /**
     * Attempt to log a user in using email and password.
     *
     * @return array<string,mixed> Response data including token and basic user info.
     */
    public function login(LoginRequestDTO $request): array
    {
        $email = trim(mb_strtolower($request->getEmail()));
        $password = $request->getPassword();

        if ($email === '' || $password === '') {
            throw new RuntimeException('Invalid credentials.'); // Generic message
        }

        $user = $this->userRepository->findByEmail($email);

        if (!$user instanceof User) {
            // Do not reveal whether email exists
            throw new RuntimeException('Invalid credentials.');
        }

        if (!password_verify($password, $user->getPasswordHash())) {
            throw new RuntimeException('Invalid credentials.');
        }

        // Check user status - only ACTIVE users can log in
        if (!$user->isActive()) {
            throw new UserDeactivatedException('User account is not active. Please contact support.');
        }

        $accessToken = $this->jwtService->generateAccessToken($user);

        return [
            'access_token' => $accessToken,
            'token_type' => 'Bearer',
            'expires_in' => 3600, // 60 minutes per security policy
            'user' => [
                'id' => $user->getId(),
                'email' => $user->getEmail(),
                'role_id' => $user->getRoleId(),
                'campus_id' => $user->getCampusId(),
                'college_id' => $user->getCollegeId(),
                'school_id' => $user->getSchoolId(),
            ],
        ];
    }
}


