<?php

declare(strict_types=1);

// Fixed customer identity for demonstration purposes.
// This is not an authentication mechanism.
const DEMO_USER_ID = 1;

final class ApiException extends RuntimeException
{
    public function __construct(
        string $message,
        public readonly int $status
    ) {
        parent::__construct($message);
    }
}

function jsonResponse(
    array $data,
    int $status = 200
): void {
    $json = json_encode(
        $data,
        JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR
    );

    http_response_code($status);
    echo $json;
}

function runApi(callable $handler): void
{
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');

    try {
        $handler();

    } catch (ApiException $exception) {
        jsonResponse([
            'success' => false,
            'message' => $exception->getMessage(),
        ], $exception->status);

    } catch (JsonException $exception) {
        jsonResponse([
            'success' => false,
            'message' => 'Invalid JSON data.',
        ], 400);

    } catch (InvalidArgumentException | DomainException $exception) {
        jsonResponse([
            'success' => false,
            'message' => $exception->getMessage(),
        ], 422);

    } catch (PDOException $exception) {
        if ((int) ($exception->errorInfo[1] ?? 0) === 1062) {
            jsonResponse([
                'success' => false,
                'message' => 'Payment reference already exists.',
            ], 409);

            return;
        }

        error_log((string) $exception);

        jsonResponse([
            'success' => false,
            'message' => 'Database operation failed.',
        ], 500);

    } catch (Throwable $exception) {
        error_log((string) $exception);

        jsonResponse([
            'success' => false,
            'message' => 'Internal server error.',
        ], 500);
    }
}

function requireMethod(array $allowed): string
{
    $method = $_SERVER['REQUEST_METHOD'] ?? '';

    if (!in_array($method, $allowed, true)) {
        header('Allow: ' . implode(', ', $allowed));

        throw new ApiException(
            'Method not allowed.',
            405
        );
    }

    return $method;
}

function requirePositiveId(mixed $value): int
{
    if (!is_int($value) && !is_string($value)) {
        throw new ApiException('Invalid ID.', 400);
    }

    $id = filter_var(
        $value,
        FILTER_VALIDATE_INT,
        ['options' => ['min_range' => 1]]
    );

    if ($id === false) {
        throw new ApiException('Invalid ID.', 400);
    }

    return $id;
}

function readJsonBody(): array
{
    $contentType = strtolower(trim(
        explode(';', $_SERVER['CONTENT_TYPE'] ?? '')[0]
    ));

    if ($contentType !== 'application/json') {
        throw new ApiException(
            'Content-Type must be application/json.',
            415
        );
    }

    $raw = file_get_contents('php://input');

    if ($raw === false) {
        throw new ApiException(
            'Request body could not be read.',
            400
        );
    }

    $data = json_decode(
        $raw,
        false,
        512,
        JSON_THROW_ON_ERROR
    );

    if (!$data instanceof stdClass) {
        throw new ApiException(
            'A JSON object is required.',
            400
        );
    }

    return (array) $data;
}