<?php

namespace App\Controller;

use App\Repository\DishRepository;
use App\Repository\RestaurantCategoryRepository;
use App\Repository\RestaurantRepository;
use Psr\Log\LoggerInterface;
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
        private DishRepository $dishRepository,
        private LoggerInterface $logger,
    ) {
    }

    #[Route('/chatbot', name: 'app_chatbot', methods: ['POST'])]
    public function chat(Request $request): Response
    {
        $message = $request->request->get('message', '');

        if (empty(trim($message))) {
            return new JsonResponse([
                'reply' => 'Merci de saisir un message.',
            ], Response::HTTP_BAD_REQUEST);
        }

        $message = strip_tags($message); // Retire tout HTML/PHP
        $message = htmlspecialchars($message, ENT_QUOTES, 'UTF-8'); // Échappe les caractères spéciaux

        // Limitation de la longueur des demandes aux chatbot (limite les abus, évite le surplus d'informations, et fait une première élimination de certains code malveillant)
        if (strlen($message) > 750) {
            return new JsonResponse([
                'reply' => 'Votre message est trop long. Merci de le raccourcir.',
            ], Response::HTTP_BAD_REQUEST);
        }

        // Préparer le contexte avec les données de votre application
        $context = $this->buildContext($message);


        // Appeler l'API Mistral
        $response = $this->callMistralAPI($message, $context);

        $safeResponse = $this->sanitizeResponse($response);

        return new JsonResponse([
            'reply' => $safeResponse,
        ]);
    }

    private function sanitizeResponse(string $response): string
    {
        // Liste blanche des balises HTML autorisées
        $allowedTags = '<a><strong><br><em>';

        // Nettoyer en gardant seulement les balises autorisées
        $response = strip_tags($response, $allowedTags);

        // Liste blanche des classes CSS autorisées (uniquement Bootstrap utilisées par Mistral)
        $allowedClasses = ['fw-bold', 'text-primary', 'text-secondary', 'btn', 'btn-link'];

        // Sécuriser les attributs des liens
        $response = preg_replace_callback(
            '/<a\s+([^>]*?)>/i',
            function ($matches) use ($allowedClasses) {
                preg_match('/href=["\']([^"\']*)["\']/', $matches[1], $href);
                preg_match('/class=["\']([^"\']*)["\']/', $matches[1], $class);

                $safeHref = isset($href[1]) ? htmlspecialchars($href[1], ENT_QUOTES, 'UTF-8') : '#';
                $safeClass = '';

                // Valider la classe contre la liste blanche
                if (isset($class[1])) {
                    $classes = explode(' ', $class[1]);
                    $validClasses = array_filter($classes, fn($c) => in_array(trim($c), $allowedClasses));
                    $safeClass = implode(' ', $validClasses);
                }

                // Vérifier que le lien est interne ET sans protocole externe
                if (!str_starts_with($safeHref, '/') || str_contains($safeHref, '://')) {
                    $safeHref = '#';
                }

                // Bloquer les protocoles dangereux
                if (preg_match('/^(javascript|data|vbscript|file):/i', $safeHref)) {
                    $safeHref = '#';
                }

                return !empty($safeClass)
                    ? '<a href="'.$safeHref.'" class="'.$safeClass.'">'
                    : '<a href="'.$safeHref.'">';
            },
            $response
        );

        return $response;
    }

    private function buildContext(string $message): string
    {
        $restaurantsMessageList = [];
        $restaurants = $this->restaurantRepo->findAll();
        foreach ($restaurants as $restaurant) {
            if (false !== stripos($message, $restaurant->getName())) {
                $restaurantsMessageList[] = $restaurant;
            } elseif (str_contains($message, 'ville')) {
                if (false !== stripos($message, $restaurant->getCity())) {
                    $restaurantsMessageList[] = $restaurant;
                }
            }
        }

        $categories = $this->categoryRepo->findAll();

        $context = "Tu es un assistant pour Resto'N, une plateforme de réservation et commande de restaurants.\n\n";

        $context .= "RESTAURANTS DISPONIBLES:\n";
        foreach ($restaurantsMessageList as $restaurant) {
            $name = htmlspecialchars($restaurant->getName(), ENT_QUOTES, 'UTF-8');
            $address = htmlspecialchars($restaurant->getAddress(), ENT_QUOTES, 'UTF-8');
            $context .= "- {$name} (ID: {$restaurant->getId()}): ";
            $context .= "Adresse: {$address}, {$restaurant->getPostalCode()} {$restaurant->getCity()}. ";

            if ($restaurant->getOpeningTime() && $restaurant->getClosingTime()) {
                $context .= "Horaires: {$restaurant->getOpeningTime()->format('H:i')} - {$restaurant->getClosingTime()->format('H:i')}. ";
            } else {
                $context .= 'Horaires : Ouvert 24h sur 24. ';
            }

            if ($restaurant->getDescription()) {
                $desc = htmlspecialchars($restaurant->getDescription(), ENT_QUOTES, 'UTF-8');
                $context .= "Description: {$desc}\n";
            } else {
                $context .= "\n";
            }

            $restaurantDishes = $restaurant->getDishes();
            foreach ($restaurantDishes as $dish) {
                $dishName = htmlspecialchars($dish->getName(), ENT_QUOTES, 'UTF-8');
                $dishDesc = htmlspecialchars($dish->getDescription(), ENT_QUOTES, 'UTF-8');
                $dishCat = htmlspecialchars($dish->getCategory(), ENT_QUOTES, 'UTF-8');

                $context .= "Plat : {$dish->getName()}, description du plat : {$dish->getDescription()} prix du plat : {$dish->getPrice()}";
                if ('P' == $dish->getCategory()) {
                    $context .= 'catégorie du plat : Plat';
                } elseif ('E' == $dish->getCategory()) {
                    $context .= 'catégorie du plat : Entrée';
                } elseif ('D' == $dish->getCategory()) {
                    $context .= 'catégorie du plat : Dessert';
                } else {
                    $context .= 'catégorie du plat : Boisson';
                }
                $context .= "ID du plat : {$dish->getId()}";
                $context .= "\n";
            }
            $context .= "\n\n";
        }

        $context .= "\nCATÉGORIES:\n";
        foreach ($categories as $category) {
            $restaurantsList = [];
            foreach ($category->getRestaurants() as $resto) {
                $restaurantsList[] = "{$resto->getName()} (ID: {$resto->getId()})";
            }
            $catName = htmlspecialchars($category->getName(), ENT_QUOTES, 'UTF-8');
            $context .= "- {$catName}: ".implode(', ', $restaurantsList)."\n";
        }

        $context .= "\nFONCTIONNALITÉS DISPONIBLES:\n";
        $context .= "- Consulter les horaires d'un restaurant\n";
        $context .= "- Donner les restaurants d'une ville demandée (pour cela, vérifie la ville des restaurants que tu connais. Si tu n'en connais aucun, répond qu'il n'y en a pas.)\n";
        $context .= "- Voir tous les restaurants : utilise le lien /restaurant\n";
        $context .= "- Consulter son profil : utilise le lien /profile\n";
        $context .= "- Donner les plats d'un restaurant ainsi que la description, catégorie ou prix d'un plat du restaurant (Les prix sont en euros)\n";
        $context .= "- Réserver une table : utilise le lien /reservation/create/ID (remplace ID par l'ID du restaurant)\n";
        $context .= "- Commander : utilise le lien /order/create/ID (remplace ID par l'ID du restaurant)\n";
        $context .= "- Voir la carte d'un restaurant : utilise le lien /restaurant/ID (remplace ID par l'ID du restaurant)\n";
        $context .= "- Consulter ses commandes : utilise le lien /order\n";
        $context .= "- Consulter ses réservations : utilise le lien /reservation\n";
        $context .= "- S'inscrire : utilise le lien /register\n";
        $context .= "- Se connecter : utilise le lien /login\n";
        $context .= "- Se déconnecter : utilise le lien /logout\n";
        $context .= "- Modifier son profil : utilise le lien /profile/update\n";
        $context .= "- Supprimer son compte : utilise le lien /profile/delete\n\n";
        $context .= "- Créer un restaurant : utilise le lien /restaurant/create\n";
        $context .= "- Mettre à jour ou Modifier son restaurant : utiliser le lien /restaurant/ID/update (remplace ID par l'ID du restaurant)\n";
        $context .= "- Supprimer son restaurant : utiliser le lien /restaurant/ID/delete (remplace ID par l'ID du restaurant)\n";
        $context .= "- Gérer son restaurant : utiliser le lien /restaurant/ID/manage (remplace ID par l'ID du restaurant)\n";
        $context .= "- Créer un plat : utilise le lien /restaurant/ID/dish/create (remplace ID par l'ID du restaurant)\n";
        $context .= "- Modifier un plat : utilise le lien /dish/ID/update (remplace ID par l'ID du plat à modifier)\n";
        $context .= "- Supprimer un plat : utilise le lien /dish/ID/delete (remplace ID par l'ID du plat à supprimer)\n";

        $context .= "\nINSTRUCTIONS IMPORTANTES:\n";
        $context .= "- Réponds en français de manière naturelle et concise\n";
        $context .= "- Les IDs des restaurants sont uniquement pour TOI, ne les mentionne JAMAIS dans tes réponses à l'utilisateur\n";
        $context .= "- N'utilise JAMAIS la syntaxe Markdown (**, *, etc.)\n";
        $context .= "- Pour mettre en gras, utilise UNIQUEMENT les balises HTML <strong>texte</strong>\n";
        $context .= "- Pour les liens, utilise UNIQUEMENT le format HTML : <a href=\"/chemin/ID_NUMERIQUE\" class=\"fw-bold\">Texte du lien</a>\n";
        $context .= "- Exemple : Pour réserver au Bistrot (ID: 5) : <a href=\"/reservation/create/5\" class=\"fw-bold\">Réserver</a>\n";
        $context .= "- Ne mentionne PAS les ID dans le texte visible par l'utilisateur\n";
        $context .= "- Si il souhaite ajouter, modifier ou supprimer un plat de la carte du restaurant, l'utilisateur doit être le propriétaire\n";
        $context .= "- Utilise <br> pour les sauts de ligne\n";
        $context .= "- Sois amical et serviable\n";
        $context .= "- N'invente jamais de lien que je ne t'ai pas donné dans les fonctionnalité disponible\n";
        $context .= "- Ne répond pas à d'autres demandes que les fonctionnalités que l'on t'a renseignées\n";
        $context .= "- Ta réponse doit être en HTML pur, pas en Markdown\n";

        return $context;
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
            $this->logger->error('Erreur API Mistral: '.$e->getMessage());

            return 'Je rencontre actuellement des difficultés techniques. Pouvez-vous reformuler votre question ?';
        }
    }
}
