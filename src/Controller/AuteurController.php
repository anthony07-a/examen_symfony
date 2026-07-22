<?php

namespace App\Controller;

use App\Entity\Auteur;
use App\Form\AuteurType;
use App\Repository\AuteurRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/auteurs')]
class AuteurController extends AbstractController
{
    #[Route('/', name: 'auteur_index', methods: ['GET'])]
    public function index(Request $request, AuteurRepository $auteurRepository): Response
    {
        $q = $request->query->get('q');

        return $this->render('auteur/index.html.twig', [
            'auteurs' => $auteurRepository->search($q),
            'q' => $q,
        ]);
    }

    #[Route('/nouveau', name: 'auteur_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $em): Response
    {
        $auteur = new Auteur();
        $form = $this->createForm(AuteurType::class, $auteur);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->persist($auteur);
            $em->flush();

            $this->addFlash('success', 'Auteur créé avec succès.');
            return $this->redirectToRoute('auteur_index');
        }

        return $this->render('auteur/new.html.twig', [
            'auteur' => $auteur,
            'form' => $form,
        ]);
    }

    #[Route('/{id}', name: 'auteur_show', methods: ['GET'], requirements: ['id' => '\d+'])]
    public function show(Auteur $auteur): Response
    {
        return $this->render('auteur/show.html.twig', [
            'auteur' => $auteur,
        ]);
    }

    #[Route('/{id}/modifier', name: 'auteur_edit', methods: ['GET', 'POST'], requirements: ['id' => '\d+'])]
    public function edit(Request $request, Auteur $auteur, EntityManagerInterface $em): Response
    {
        $form = $this->createForm(AuteurType::class, $auteur);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->flush();

            $this->addFlash('success', 'Auteur modifié avec succès.');
            return $this->redirectToRoute('auteur_index');
        }

        return $this->render('auteur/edit.html.twig', [
            'auteur' => $auteur,
            'form' => $form,
        ]);
    }

    #[Route('/{id}/supprimer', name: 'auteur_delete', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function delete(Request $request, Auteur $auteur, EntityManagerInterface $em): Response
    {
        if ($this->isCsrfTokenValid('delete' . $auteur->getId(), $request->request->get('_token'))) {
            if (!$auteur->getLivres()->isEmpty()) {
                $this->addFlash('danger', 'Impossible de supprimer : cet auteur a des livres associés.');
                return $this->redirectToRoute('auteur_index');
            }

            $em->remove($auteur);
            $em->flush();
            $this->addFlash('success', 'Auteur supprimé avec succès.');
        }

        return $this->redirectToRoute('auteur_index');
    }
}
