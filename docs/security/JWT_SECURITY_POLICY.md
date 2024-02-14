# JWT Security Policy

This document defines the security requirements and constraints for JWT (JSON Web Token) implementation in the Attendance System.

## Overview

JWT tokens are used for stateless authentication in the REST API. This policy ensures that tokens are issued, validated, and revoked according to security best practices.

## Technical Constraints

### 1. Token Lifetime

- **Access Token Expiration:** Access tokens MUST expire in **60 minutes** (3600 seconds) from the time of issuance.
- **Rationale:** Limits the window of opportunity for token theft and misuse. Short-lived tokens reduce the impact of compromise.
- **Implementation:** The `exp` (expiration) claim MUST be set to `iat + 3600` seconds.

### 2. Algorithm Enforcement

- **Required Algorithm:** The system MUST strictly reject any token not signed with `HS256` (HMAC-SHA256).
- **Rationale:** Prevents "alg: none" attacks where an attacker attempts to bypass signature verification by setting the algorithm to "none".
- **Implementation:** 
  - Token encoding MUST use `HS256`.
  - Token decoding MUST explicitly specify `HS256` and reject any token with a different algorithm.
  - The JWT library MUST be configured to only accept `HS256` tokens.

### 3. Payload Minimization

- **Allowed Claims:** JWT payloads MUST only include:
  - `sub` (subject): User ID
  - `iat` (issued at): Unix timestamp
  - `exp` (expiration): Unix timestamp
  - `iss` (issuer): Application URL
  - `role_id`: User's role identifier
  - `campus_id`, `college_id`, `school_id`: Scope identifiers (if applicable)

- **Forbidden Claims:** The following sensitive data MUST NEVER be included in JWT tokens:
  - `email`: Email addresses are PII and should not be in tokens
  - `name`: Personal names are PII
  - `password_hash`: Password hashes are highly sensitive
  - Any other personally identifiable information (PII)

- **Rationale:** JWT tokens are often logged, cached, or stored in browser storage. Minimizing payload reduces exposure of sensitive data.

### 4. Clock Skew Tolerance

- **Allowed Window:** The system MUST allow a **60-second window** for server time drift when validating token expiration.
- **Rationale:** Network latency and server clock synchronization issues can cause valid tokens to appear expired. A small grace period prevents false rejections while maintaining security.
- **Implementation:** When validating `exp`, allow tokens that expire up to 60 seconds in the past.

### 5. Soft Revocation (User Status Check)

- **Requirement:** Every authenticated request MUST verify the user's status in the database.
- **Rule:** Even if a JWT token has a valid signature and is not expired, if the user's status is not `ACTIVE`, the token MUST be treated as invalid.
- **Status Values:**
  - `ACTIVE`: User can authenticate and access the system
  - `INACTIVE`: User account is disabled (cannot authenticate)
  - `LOCKED`: User account is temporarily locked (cannot authenticate)
  - `SUSPENDED`: User account is suspended (cannot authenticate)

- **Rationale:** Allows immediate revocation of access without waiting for token expiration. Critical for security incidents, account suspensions, or administrative actions.

- **Implementation:** 
  - After validating JWT signature and expiration, query `UserRepository->findById($userId)`.
  - Check the `status` field.
  - If `status !== 'ACTIVE'`, return `401 Unauthorized` with error code `USER_DEACTIVATED`.

## Secret Management

### Secret Requirements

- **Minimum Length:** JWT secret MUST be at least **32 characters** long.
- **Generation:** Secrets MUST be cryptographically random (use `openssl_random_pseudo_bytes` or equivalent).
- **Storage:** Secrets MUST be stored in environment variables (`.env` file) and NEVER committed to version control.
- **Rotation:** Secrets SHOULD be rotated periodically (e.g., every 90 days) with a migration plan for existing tokens.

## Error Handling

### Failure Modes

The API MUST return specific but safe error codes for different failure scenarios:

1. **`TOKEN_EXPIRED`**
   - HTTP Status: `401 Unauthorized`
   - When: Token's `exp` claim indicates it has expired
   - Message: "Token has expired. Please log in again."

2. **`TOKEN_INVALID`**
   - HTTP Status: `401 Unauthorized`
   - When: Token signature is invalid, algorithm mismatch, or malformed token
   - Message: "Invalid token. Please log in again."

3. **`USER_DEACTIVATED`**
   - HTTP Status: `401 Unauthorized`
   - When: User status is not `ACTIVE` (INACTIVE, LOCKED, or SUSPENDED)
   - Message: "User account is not active. Please contact support."

4. **`TOKEN_MISSING`**
   - HTTP Status: `401 Unauthorized`
   - When: No Authorization header or Bearer token provided
   - Message: "Authentication required."

### Security Considerations

- **Error Messages:** Error messages MUST NOT reveal:
  - Whether a user exists in the system
  - Specific reasons for account deactivation
  - Internal system details

- **Logging:** Security events (invalid tokens, expired tokens, deactivated user access attempts) SHOULD be logged for audit purposes.

## Implementation Checklist

- [x] Token expiration set to 60 minutes
- [x] Algorithm strictly enforced to HS256
- [x] Payload minimized (no PII)
- [x] Clock skew tolerance (60 seconds)
- [x] User status check on every request
- [x] Secret minimum length validation (32 characters)
- [x] Specific error codes for different failure modes
- [x] Secure error messages (no information leakage)

## References

- [RFC 7519 - JSON Web Token (JWT)](https://tools.ietf.org/html/rfc7519)
- [OWASP JWT Security Cheat Sheet](https://cheatsheetseries.owasp.org/cheatsheets/JSON_Web_Token_for_Java_Cheat_Sheet.html)
- [CWE-345: Insufficient Verification of Data Authenticity](https://cwe.mitre.org/data/definitions/345.html)

