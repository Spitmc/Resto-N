<?php

namespace App\Controller;

use App\Service\MistralService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class ChatbotController extends AbstractController
{
    #[Route('/chatbot', name: 'app_chatbot', methods: ['POST'])]
    public function chat(Request $request, MistralService $mistralService): Response
    {
        // On récupère le dernier message de l'utilisateur et l'historique de tous les messages
        $data = json_decode($request->getContent(), true);
        $message = $data['message'] ?? '';
        $history = $data['history'] ?? '';
        // On traite le cas ou le message serait vide en demandant un message
        if (empty($message)) {
            return $this->json(['error' => 'Un message est requis'], 400);
        }
        // On a défini le message de base pour configurer l'IA Mistral
        try {
            $systemMessage = [
                'role' => 'system',
                'content' => 'Tu es un assistant virtuel pour un restaurant. Tu es sympathique, professionnel et tu
                 aides les clients avec leurs questions sur les horaires, réservations, menu, etc. Réponds de manière
                  concise et utile en français.',
            ];

            /*On ajoute notre message de configuration à l'historique des messages, puis on appelle notre méthode chat
            avec le message de l'utilisateur et l'historique.*/
            $conversationHistory = array_merge([$systemMessage], $history);
            $response = $mistralService->chat($message, $conversationHistory);

            // On envoie la réponse obtenue.
            return $this->json([
                'response' => $response,
                'success' => true,
            ]);
            // En cas d'erreur, on indique aux utilisateurs qu'une erreur s'est produite.
        } catch (\Exception $e) {
            return $this->json([
                'error' => 'Erreur lors du traitement de votre message',
                'success' => false,
            ], 500);
        }
    }
}
