<?php


namespace App\Controller;


use App\Service\Bano;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

class BanoController extends \Symfony\Bundle\FrameworkBundle\Controller\AbstractController
{

    private $bano;
    public function __construct(Bano $bano)
    {
        $this->bano = $bano;
    }


    /**
     * @param string $adresse
     * @Route("/search/{adresse}", name="search",methods="GET")
     */
    public function bano(string $adresse)
    {
        $post = $this->bano->sendRequestBanoInterne($adresse);

        $json = $this->json($post, Response::HTTP_OK, ["json_encode_options" => JSON_FORCE_OBJECT]);

        return $json;
    }
}