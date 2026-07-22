<?php

namespace App\Controller;

use App\Entity\Livre;
use App\Form\LivreType;
use App\Repository\CategorieRepository;
use App\Repository\LivreRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/livres')]
class LivreController extends AbstractController
{
    #[Route('/', name: 'livre_index', methods: ['GET'])]
    public function index(Request $request, LivreRepository $livreRepository, CategorieRepository $categorieRepository): Response
    {
        $q = $request->query->get('q');
        $categorieId = $request->query->get('categorie') ? (int) $request->query->get('categorie') : null;
        $disponibleOnly = (bool) $request->query->get('disponible');

        return $this->render('livre/index.html.twig', [
            'livres' => $livreRepository->search($q, $categorieId, $disponibleOnly),
            'categories' => $categorieRepository->findAll(),
            'q' => $q,
            'categorieId' => $categorieId,
            'disponibleOnly' => $disponibleOnly,
        ]);
    }

    #[Route('/nouveau', name: 'livre_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $em): Response
    {
        $livre = new Livre();
        $form = $this->createForm(LivreType::class, $livre);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->persist($livre);
            $em->flush();

            $this->addFlash('success', 'Livre créé avec succès.');
            return $this->redirectToRoute('livre_index');
        }

        return $this->render('livre/new.html.twig', [
            'livre' => $livre,
            'form' => $form,
        ]);
    }

    #[Route('/{id}', name: 'livre_show', methods: ['GET'], requirements: ['id' => '\d+'])]
    public function show(Livre $livre): Response
    {
        return $this->render('livre/show.html.twig', [
            'livre' => $livre,
        ]);
    }

    #[Route('/{id}/modifier', name: 'livre_edit', methods: ['GET', 'POST'], requirements: ['id' => '\d+'])]
    public function edit(Request $request, Livre $livre, EntityManagerInterface $em): Response
    {
        $form = $this->createForm(LivreType::class, $livre);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->flush();

            $this->addFlash('success', 'Livre modifié avec succès.');
            return $this->redirectToRoute('livre_index');
        }

        return $this->render('livre/edit.html.twig', [
            'livre' => $livre,
            'form' => $form,
        ]);
    }

    #[Route('/{id}/supprimer', name: 'livre_delete', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function delete(Request $request, Livre $livre, EntityManagerInterface $em): Response
    {
        if ($this->isCsrfTokenValid('delete' . $livre->getId(), $request->request->get('_token'))) {
            if (!$livre->getEmprunts()->isEmpty()) {
                $this->addFlash('danger', 'Impossible de supprimer : ce livre a des emprunts associés.');
                return $this->redirectToRoute('livre_index');
            }

            $em->remove($livre);
            $em->flush();
            $this->addFlash('success', 'Livre supprimé avec succès.');
        }

        return $this->redirectToRoute('livre_index');
    }
}
