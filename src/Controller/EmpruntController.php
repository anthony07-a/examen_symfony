<?php

namespace App\Controller;

use App\Entity\Emprunt;
use App\Form\EmpruntType;
use App\Repository\EmpruntRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/emprunts')]
class EmpruntController extends AbstractController
{
    #[Route('/', name: 'emprunt_index', methods: ['GET'])]
    public function index(Request $request, EmpruntRepository $empruntRepository): Response
    {
        $q = $request->query->get('q');
        $statut = $request->query->get('statut');

        return $this->render('emprunt/index.html.twig', [
            'emprunts' => $empruntRepository->search($q, $statut),
            'q' => $q,
            'statut' => $statut,
        ]);
    }

    #[Route('/nouveau', name: 'emprunt_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $em): Response
    {
        $emprunt = new Emprunt();
        $emprunt->setDateEmprunt(new \DateTime('today'));
        $emprunt->setDateRetourPrevue(new \DateTime('+14 days'));

        $form = $this->createForm(EmpruntType::class, $emprunt, ['only_available' => true]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            // Le livre emprunté devient indisponible
            $emprunt->getLivre()->setDisponible(false);

            $em->persist($emprunt);
            $em->flush();

            $this->addFlash('success', 'Emprunt enregistré avec succès.');
            return $this->redirectToRoute('emprunt_index');
        }

        return $this->render('emprunt/new.html.twig', [
            'emprunt' => $emprunt,
            'form' => $form,
        ]);
    }

    #[Route('/{id}', name: 'emprunt_show', methods: ['GET'], requirements: ['id' => '\d+'])]
    public function show(Emprunt $emprunt): Response
    {
        return $this->render('emprunt/show.html.twig', [
            'emprunt' => $emprunt,
        ]);
    }

    #[Route('/{id}/modifier', name: 'emprunt_edit', methods: ['GET', 'POST'], requirements: ['id' => '\d+'])]
    public function edit(Request $request, Emprunt $emprunt, EntityManagerInterface $em): Response
    {
        $form = $this->createForm(EmpruntType::class, $emprunt);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->flush();

            $this->addFlash('success', 'Emprunt modifié avec succès.');
            return $this->redirectToRoute('emprunt_index');
        }

        return $this->render('emprunt/edit.html.twig', [
            'emprunt' => $emprunt,
            'form' => $form,
        ]);
    }

    #[Route('/{id}/retour', name: 'emprunt_retour', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function retour(Request $request, Emprunt $emprunt, EntityManagerInterface $em): Response
    {
        if ($this->isCsrfTokenValid('retour' . $emprunt->getId(), $request->request->get('_token'))) {
            $emprunt->setRendu(true);
            $emprunt->setDateRetourEffective(new \DateTime('today'));
            $emprunt->getLivre()->setDisponible(true);

            $em->flush();
            $this->addFlash('success', 'Retour enregistré, le livre est de nouveau disponible.');
        }

        return $this->redirectToRoute('emprunt_index');
    }

    #[Route('/{id}/supprimer', name: 'emprunt_delete', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function delete(Request $request, Emprunt $emprunt, EntityManagerInterface $em): Response
    {
        if ($this->isCsrfTokenValid('delete' . $emprunt->getId(), $request->request->get('_token'))) {
            // Si l'emprunt n'était pas rendu, on libère le livre
            if (!$emprunt->isRendu()) {
                $emprunt->getLivre()->setDisponible(true);
            }

            $em->remove($emprunt);
            $em->flush();
            $this->addFlash('success', 'Emprunt supprimé avec succès.');
        }

        return $this->redirectToRoute('emprunt_index');
    }
}
