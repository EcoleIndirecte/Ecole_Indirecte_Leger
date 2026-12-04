<?php

namespace App\Controller;

use Doctrine\DBAL\Connection;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class AddEleveController extends AbstractController
{
    #[Route('/add/eleve', name: 'app_add_eleve')]
    public function index(): Response
    {
        return $this->render('add_eleve/index.html.twig', [
            'controller_name' => 'AddEleveController',
        ]);
    }
}
