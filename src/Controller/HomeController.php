<?php

namespace App\Controller;

use App\Repository\AuteurRepository;
use App\Repository\CategorieRepository;
use App\Repository\EmpruntRepository;
use App\Repository\LivreRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class HomeController extends AbstractController
{
    #[Route('/', name: 'home', methods: ['GET'])]
    public function index(
        LivreRepository $livreRepository,
        AuteurRepository $auteurRepository,
        CategorieRepository $categorieRepository,
        EmpruntRepository $empruntRepository
    ): Response {
        return $this->render('home/index.html.twig', [
            'nbLivres' => count($livreRepository->findAll()),
            'nbAuteurs' => count($auteurRepository->findAll()),
            'nbCategories' => count($categorieRepository->findAll()),
            'empruntsEnCours' => $empruntRepository->search(null, 'en_cours'),
            'empruntsEnRetard' => $empruntRepository->search(null, 'en_retard'),
        ]);
    }

    #[Route('/recherche', name: 'recherche_globale', methods: ['GET'])]
    public function recherche(Request $request, LivreRepository $livreRepository, AuteurRepository $auteurRepository): Response
    {
        $q = $request->query->get('q', '');

        return $this->render('home/recherche.html.twig', [
            'q' => $q,
            'livres' => $q ? $livreRepository->search($q) : [],
            'auteurs' => $q ? $auteurRepository->search($q) : [],
        ]);
    }
}
