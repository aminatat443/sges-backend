<?php

declare(strict_types=1);

namespace App\Services;

final class JsonResponse
{
    public static function send(
        array $payload,
        int $status = 200,
        bool $success = true,
        ?array $errors = null
    ): void {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        $response = [
            'success' => $success,
            'message' => $payload['message'] ?? ($success ? 'Operation reussie.' : 'Erreur de requete.'),
            'data' => $payload['data'] ?? $payload,
            'errors' => $errors,
        ];
        if (array_key_exists('meta', $payload)) {
            $response['meta'] = $payload['meta'];
        }

        echo json_encode($response, JSON_UNESCAPED_UNICODE);
    }
}
