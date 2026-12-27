<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Services\AssistantService;

/**
 * Assistant du site CHU Novacare : endpoint JSON interroge par le widget de chat (public et espace patient).
 * Repond aux questions frequentes via AssistantService (base de connaissances locale).
 */
final class AssistantController extends Controller
{
    /** POST /assistant/demander : recoit une question, renvoie la reponse en JSON. */
    public function demander(): void
    {
        header('Content-Type: application/json; charset=utf-8');

        if (!csrf_verify($_POST['_csrf'] ?? null)) {
            http_response_code(403);
            echo json_encode(['reponse' => 'Session expiree, veuillez rafraichir la page.', 'liens' => [], 'suggestions' => []]);

            return;
        }

        $question = (string) ($_POST['question'] ?? '');
        if (mb_strlen($question) > 500) {
            $question = mb_substr($question, 0, 500);
        }

        echo json_encode(AssistantService::repondre($question), JSON_UNESCAPED_UNICODE);
    }
}
