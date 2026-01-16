<?php

namespace App\Controller;

use App\Repository\RestaurantCategoryRepository;
use App\Repository\RestaurantRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Contracts\HttpClient\HttpClientInterface;

final class ChatbotController extends AbstractController
{
    public function __construct(
        private HttpClientInterface $httpClient,
        private RestaurantRepository $restaurantRepo,
        private RestaurantCategoryRepository $categoryRepo,
    ) {
    }

    #[Route('/chatbot', name: 'app_chatbot', methods: ['POST'])]
    public function chat(Request $request): Response
    {
        $message = $request->request->get('message');

        // Préparer le contexte avec les données de votre application
        $context = $this->buildContext();

        // Appeler l'API Mistral
        $response = $this->callMistralAPI($message, $context);

        return new JsonResponse([
            'reply' => $response,
        ]);
    }

            if (!$restaurant) {
                return new JsonResponse([
                    'reply' => "Je n'ai pas trouvé ce restaurant. Pouvez vous préciser le nom s'il vous plaît ?",
                ]);
            }

            return new JsonResponse([
                'reply' => "Le restaurant est situé au {$restaurant->getAddress()}, {$restaurant->getPostalCode()} {$restaurant->getCity()}",
            ]);
        }
        if (str_contains($message, 'présenter')) {
            $restaurant = $this->findRestaurantInMessage($message, $restaurantRepo);

            if (!$restaurant) {
                return new JsonResponse([
                    'reply' => "Je n'ai pas trouvé ce restaurant. Pouvez vous préciser le nom s'il vous plaît ?",
                ]);
            }

            return new JsonResponse([
                'reply' => "Voici une courte présentation du restaurant {$restaurant->getName()} : <br> {$restaurant->getOpeningTime()} - {$restaurant->getClosingTime()} <br> {$restaurant->getDescription()}",
            ]);
        }
        if (str_contains($message, 'connecter') || str_contains($message, 'connection')) {
            return new JsonResponse([
                'reply' => 'Si vous souhaitez vous connecter, vous pouvez cliquer ici : <a href="/login" class="fw-bold">Connexion</a>',
            ]);
        }
        if (str_contains($message, 'déconnecter') || str_contains($message, 'déconnexion')) {
            return new JsonResponse([
                'reply' => 'Si vous souhaitez vous déconnecter vous pouvez simplement cliquer ici : <a href="/logout" class="fw-bold">Deconnexion</a>',
            ]);
        }
        if (str_contains($message, 'aide') || str_contains($message, 'help')) {
            return new JsonResponse([
                'reply' => "Je peux vous aider à :<br>
                    • Trouver les horaires d'un restaurant<br>
                    • Réserver une table<br>
                    • Passer commande<br>
                    • Consulter la carte d'un restaurant<br>
                    • Voir vos commandes et réservations, modifier ou supprimer votre compte<br>
                    • Trouver l'adresse ou les horaires d'un restaurant<br>
                    <br>Dites-moi simplement en quoi puis-je vous aider !",
            ]);
        }
        if (str_contains($message, 'bonjour') || str_contains($message, 'salut')) {
            return new JsonResponse([
                'reply' => "Bonjour ! Comment puis-je vous aider aujourd'hui ?",
            ]);
        }
        if (str_contains($message, 'merci')) {
            return new JsonResponse([
                'reply' => "Avec plaisir ! N'hésitez pas si vous avez d'autres questions.",
            ]);
        }
        if (str_contains($message, 'italien') || str_contains($message, 'italiens')
            || str_contains($message, 'japonais') || str_contains($message, 'fast-food')
            || str_contains($message, 'gastronomique') || str_contains($message, 'gastronomiques')
            || str_contains($message, 'végétarien') || str_contains($message, 'végétariens')
            || str_contains($message, 'brasserie') || str_contains($message, 'brasseries')
            || str_contains($message, 'pizzeria') || str_contains($message, 'pizzerias')
            || str_contains($message, 'catégories')) {
            // Chercher dans toutes les catégories
            $categories = $categoryRepo->findAll();

            foreach ($categories as $category) {
                $categoryName = strtolower($category->getName());

                // On vérifie si le nom de la catégorie est dans le message
                if (str_contains($message, $categoryName)) {
                    $restaurants = $category->getRestaurants();

                    // On prévient l'utilisateur s'il n'existe aucun restaurant pour cette catégorie
                    if ($restaurants->isEmpty()) {
                        return new JsonResponse([
                            'reply' => "Aucun restaurant dans la catégorie {$category->getName()} pour le moment.",
                        ]);
                    }

                    // On ajoute les restaurants correspondant à notre liste
                    $restaurantsList = '';
                    foreach ($restaurants as $restaurant) {
                        $restaurantsList .= (
                            "• <a href=\"/restaurant/{$restaurant->getId()}\">{$restaurant->getName()}</a><br>"
                        );
                    }

                    // Et on retourne la liste des restaurants pour la catégorie demandée
                    return new JsonResponse([
                        'reply' => "Restaurants <strong>{$category->getName()}</strong>️<br>$restaurantsList",
                    ]);
                }
            }

            // Si l'on ne trouve aucune catégorie, alors on récupère et affiche l'ensemble des catégories disponibles :
            $allCategories = '';
            foreach ($categories as $cat) {
                $allCategories .= '• '.$cat->getName().'<br>';
            }

            return new JsonResponse([
                'reply' => 'Voici nos catégories disponibles :<br><br>'.$allCategories,
            ]);
        }
        // Petit easter-eggs
        if (str_contains($message, "resto'n")) {
            return new JsonResponse([
                'reply' => 'La meilleure application pour les gourmands et les restaurateurs, pour vous servir !',
            ]);
        }
        if (str_contains($message, '2+2')) {
            return new JsonResponse([
                'reply' => '5 évidemment !',
            ]);
        }

        return new JsonResponse([
            'reply' => "Je n'ai pas compris votre demande. Si vous voulez découvrir l'ensemble des cas pour lesquels je peut vous aider, taper 'help' dans le chat.",
        ]);
    }

    private function callMistralAPI(string $userMessage, string $context): string
    {
        try {
            $response = $this->httpClient->request('POST', 'https://api.mistral.ai/v1/chat/completions', [
                'headers' => [
                    'Content-Type' => 'application/json',
                    'Authorization' => 'Bearer '.$_ENV['MISTRAL_API_KEY'],
                ],
                'json' => [
                    'model' => 'mistral-small-latest', // ou 'mistral-medium-latest'
                    'messages' => [
                        [
                            'role' => 'system',
                            'content' => $context,
                        ],
                        [
                            'role' => 'user',
                            'content' => $userMessage,
                        ],
                    ],
                    'temperature' => 0.7,
                    'max_tokens' => 500,
                ],
            ]);

            $data = $response->toArray();

            return $data['choices'][0]['message']['content'] ?? "Désolé, je n'ai pas pu traiter votre demande.";
        } catch (\Exception $e) {
            // En cas d'erreur, logger et retourner un message par défaut
            $this->logger?->error('Erreur API Mistral: '.$e->getMessage());

            return 'Je rencontre actuellement des difficultés techniques. Pouvez-vous reformuler votre question ?';
        }
    }
}
