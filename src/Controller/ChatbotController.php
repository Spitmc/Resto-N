<?php

namespace App\Controller;

use App\Entity\Restaurant;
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
    #[Route('/chatbot', name: 'app_chatbot', methods: ['POST'])]
    public function chat(Request $request, RestaurantRepository $restaurantRepo, RestaurantCategoryRepository $categoryRepo): Response
    {
        $message = strtolower($request->request->get('message'));

        if (str_contains($message, 'horaires') || str_contains($message, 'horaire')) {
            $restaurant = $this->findRestaurantInMessage($message, $restaurantRepo);

            if (!$restaurant) {
                return new JsonResponse([
                    'reply' => "Je n'ai pas trouvé ce restaurant. Pouvez vous préciser le nom s'il vous plaît ?",
                ]);
            }

            return new JsonResponse([
                'reply' => "Le restaurant {$restaurant->getName()} ouvre à {$restaurant->getOpeningTime()->format('H:i')} et ferme à {$restaurant->getClosingTime()->format('H:i')}",
            ]);
        }
        if (str_contains($message, 'commander')) {
            $restaurant = $this->findRestaurantInMessage($message, $restaurantRepo);

            if (!$restaurant) {
                return new JsonResponse([
                    'reply' => "Je n'ai pas trouvé ce restaurant. Pouvez vous préciser le nom s'il vous plaît ?",
                ]);
            }

            return new JsonResponse([
                'reply' => "Si vous souhaitez passer commande au restaurant <strong>{$restaurant->getName()}</strong>, vous pouvez vous rendre ici : <a href=\"/order/create/{$restaurant->getId()}\" class=\"fw-bold\">Commander</a>",
            ]);
        }
        if (str_contains($message, 'réserver')) {
            $restaurant = $this->findRestaurantInMessage($message, $restaurantRepo);

            if (!$restaurant) {
                return new JsonResponse([
                    'reply' => "Je n'ai pas trouvé ce restaurant. Pouvez vous préciser le nom s'il vous plaît ?",
                ]);
            }

            return new JsonResponse([
                'reply' => "Si vous souhaitez réserver une table pour le restaurant <strong>{$restaurant->getName()}</strong>, vous pouvez vous rendre ici : <a href=\"/reservation/create/{$restaurant->getId()}\" class=\"fw-bold\">Réserver</a>",
            ]);
        }
        if (str_contains($message, 'carte')) {
            $restaurant = $this->findRestaurantInMessage($message, $restaurantRepo);

            if (!$restaurant) {
                return new JsonResponse([
                    'reply' => "Je n'ai pas trouvé ce restaurant. Pouvez vous préciser le nom s'il vous plaît ?",
                ]);
            }

            return new JsonResponse([
                'reply' => "Si vous souhaitez consulter la carte du restaurant <strong>{$restaurant->getName()}</strong>, vous pouvez vous rendre sur la page du restaurant ici : <a href=\"/restaurant/{$restaurant->getId()}\" class=\"fw-bold\">{$restaurant->getName()}</a>",
            ]);
        }
        if (str_contains($message, 'commandes') || str_contains($message, 'commande')) {
            return new JsonResponse([
                'reply' => "Si vous souhaitez consulter vos commandes, vous pouvez vous rendre sur la page de vos commandes ici : <a href=\"/order\" class=\"fw-bold\">Commandes</a>. Attention : Vous devrez vous connecter si ce n'est pas déjà le cas.",
            ]);
        }
        if (str_contains($message, 'réservations') || str_contains($message, 'reservation')) {
            return new JsonResponse([
                'reply' => "Si vous souhaitez consulter vos réservations, vous pouvez vous rendre sur la page de vos réservations ici : <a href=\"/reservation\" class=\"fw-bold\">Réservations</a>. Attention : Vous devrez vous connecter si ce n'est pas déjà le cas.",
            ]);
        }
        if (str_contains($message, 'modifier')) {
            return new JsonResponse([
                'reply' => 'Si vous souhaitez modifier votre profil, vous pouvez vous rendre sur la page de modification ici : <a href="/profile/update" class="fw-bold">Modifier</a>',
            ]);
        }
        if (str_contains($message, 'supprimer')) {
            return new JsonResponse([
                'reply' => 'Si vous souhaitez supprimer votre profil, vous pouvez vous rendre sur la page de suppression ici : <a href="/profile/delete" class="">Supprimer</a>',
            ]);
        }
        if (str_contains($message, 'inscrire')) {
            return new JsonResponse([
                'reply' => "Si vous souhaitez vous inscrire sur Resto'N, vous pouvez vous rendre ici : <a href=\"/register\" class=\"fw-bold\">Inscription</a>",
            ]);
        }
        if (str_contains($message, 'adresse')) {
            $restaurant = $this->findRestaurantInMessage($message, $restaurantRepo);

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

    private function findRestaurantInMessage(string $message, RestaurantRepository $repo): ?Restaurant
    {
        // Récupérer tous les restaurants
        $restaurants = $repo->findAll();

        $message = strtolower($message);
        $restaurantFind = null;

        foreach ($restaurants as $restaurant) {
            $restaurantName = strtolower($restaurant->getName());

            // On recherche si le nom du restaurant est dans le message
            if (str_contains($message, $restaurantName)) {
                $restaurantFind = $restaurant;
            }
        }

        return $restaurantFind;
    }
}
