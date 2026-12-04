<?php


namespace App\Service;


use App\Entity\GeocodeurBatch;
use App\Repository\FileAgregRepository;
use App\Repository\GeocodeurBatchRepository;
use App\Controller\MailerController;
use App\Util\UtilAgreg;
use Doctrine\ORM\EntityManagerInterface;

class GeocodeurBatchService
{

    private $fileAgregRepository;

    private $entityManager;
    private $geocodeurBatchRepository;
    private $mailerController;
    private $zipService;
    private $banoService;
//    private $fileService;

    public function __construct(FileAgregRepository $fileAgregRepository,  EntityManagerInterface $entityManager,
                                GeocodeurBatchRepository $geocodeurBatchRepository, MailerController $mailerController,
                                ZipService $zipService, BanoService $banoService)
    {
        $this->fileAgregRepository = $fileAgregRepository;
//        $this->banoService = $banoService;
        $this->entityManager = $entityManager;
        $this->geocodeurBatchRepository = $geocodeurBatchRepository;
        $this->mailerController = $mailerController;
        $this->zipService = $zipService;
        $this->banoService = $banoService;
//        $this->fileService = $fileService;
    }




    public function geocBigFile($suffixe, $FlagAgreg)
    {

        //met début à true
        $this->setDebut($suffixe);

        $continue = true;

        if ($FlagAgreg ==1) {

            $this->fileAgregRepository->createAgregIrisTableTemp($suffixe);
            $this->fileAgregRepository->createAgregComTableTemp($suffixe);
            // Juju - Agreg
            $this->fileAgregRepository->createAgregCarTableTemp($suffixe);
        }

        while($continue) {

            //ajout des entêtes au fichier
            $dataToGeocode = $this->fileAgregRepository->getDataToGeocode($suffixe);


            //$cols = $this->fileAgregRepository->getColumsTableTemp($suffixe);

            //$array = get_object_vars($dataToGeocode[0]);
            $properties = array_keys($dataToGeocode[0]);
            //Compare avec les clés BANO pour ressortir les clés initiales du fichier
            //$aEnete = UtilAgreg::getDiffArrays($properties);
            $aEnete = UtilAgreg::getDiffArraysSimple($properties);

//            dd($aEnete);
//           dump('count data '.count($dataToGeocode));

            $bano = new \App\Service\Bano();

            for ($m = 0; $m < count($dataToGeocode); $m++) {

                $sAdresse = str_replace(" ", "+", $dataToGeocode[$m]['adresse_']);
                $resultBano = $bano->sendRequestBanoInterne($sAdresse);
//                dump('GID = ' . $dataToGeocode[$m]['gid']);
                $this->banoService->exportFileResultBatch($resultBano, $suffixe, $dataToGeocode[$m]['gid']);


                $this->fileAgregRepository->flagGeoc($dataToGeocode[$m]['gid'], $suffixe);

            }

            if (count($dataToGeocode) < 5000) {

                    $continue = false;
                }
        }



        $this->procDecomIris($suffixe);

        if ($FlagAgreg == 1) {

            $this->procAgreg($suffixe);

            $this->fileAgregRepository->AgregationIRIS($suffixe);
            $this->fileAgregRepository->AgregationCOM($suffixe);
            // Juju - Agreg
            $this->fileAgregRepository->AgregationCAR($suffixe);
        }

        $filename = $this->fileAgregRepository->copyResult($suffixe, $aEnete);


    }




    public function geocBigFileCsv($suffixe, $FlagAgreg, $uuid)
    {

        echo $uuid;
        //met début à true
        $this->setDebut($suffixe);

//        $continue = true;

        if ($FlagAgreg ==1) {

            $this->fileAgregRepository->createAgregIrisTableTemp($suffixe);
            $this->fileAgregRepository->createAgregComTableTemp($suffixe);
            // Juju - Agreg
            $this->fileAgregRepository->createAgregCarTableTemp($suffixe);
        }


        /**
         * CSV 24/11/21
         */



        $bano = new \App\Service\Bano();

        $oCsv = $bano->sendBanoCsv($uuid.'.csv');

//        $oCsv = $bano->sendBanoCsv('13a70d026ace83f09dbd60b0a964346f.csv');


        $rep = json_decode($oCsv, true);

        //Récupère les clés
        $array = get_object_vars($rep[0]);
        $properties = array_keys($array);
        //Compare avec les clés BANO pour ressortir les clés initiales du fichier
        $aEnete = UtilAgreg::getDiffArrays($properties);
//        dd($rep);


        for ($l=0; $l<count($rep); $l++) {

            $json = $rep[$l];

            $gid = $l+1;

            $this->banoService->exportFileResultBatchForCsv($json, $suffixe, $gid);
        }


//        while($continue) {
//
//            //ajout des entêtes au fichier
//            $dataToGeocode = $this->fileAgregRepository->getDataToGeocode($suffixe);
//
////           dump('count data '.count($dataToGeocode));
//
//            $bano = new \App\Service\Bano();
//
//            for ($m = 0; $m < count($dataToGeocode); $m++) {
//
//                $sAdresse = str_replace(" ", "+", $dataToGeocode[$m]['adresse_']);
//                $resultBano = $bano->sendRequestBanoInterne($sAdresse);
////                dump('GID = ' . $dataToGeocode[$m]['gid']);
//                $this->banoService->exportFileResultBatch($resultBano, $suffixe, $dataToGeocode[$m]['gid']);
//
//
//                $this->fileAgregRepository->flagGeoc($dataToGeocode[$m]['gid'], $suffixe);
//
//            }
//
//            if (count($dataToGeocode) < 5000) {
//
//                $continue = false;
//            }
//        }

        /**
         * FIN CSV
         */


        $this->procDecomIris($suffixe);

        if ($FlagAgreg == 1) {

            $this->procAgreg($suffixe);

            $this->fileAgregRepository->AgregationIRIS($suffixe);
            $this->fileAgregRepository->AgregationCOM($suffixe);
            // Juju - Agreg
            $this->fileAgregRepository->AgregationCAR($suffixe);
        }

        $filename = $this->fileAgregRepository->copyResult($suffixe, $aEnete);


    }



    public function getBatchToGeocode()
    {


        $data = $this->geocodeurBatchRepository->getdataToGeocBatch();

        for ($i=0; $i<count($data); $i++) {

            $suffixe = $data[$i]['randomid'];
            $uuid = $data[$i]['uuid'];

            $response = $this->checkBatch($suffixe);


            // si la réponse est oui nb lignes = nb ligne traitées
            //on passe géoc à true, on génère le zip et on envoi un mail avec le lien de téléchargement
            if ($response) {

                //geoc à true
                $geocBatch = $this->geocodeurBatchRepository->findBy(['randomid' => $suffixe]);
                $geocBatch[0]->setGeoc(true);
                $geocBatch[0]->setFin(true);
                $mail = $geocBatch[0]->getMail();
                $flag = $geocBatch[0]->getChoice();
                $this->entityManager->persist($geocBatch[0]);
                $this->entityManager->flush();


                $this->procDecomIris($suffixe);

//                if ($flag == 1) {
//                    $this->procAgreg($suffixe);
//
//                    $this->fileAgregRepository->AgregationIRIS($suffixe);
//                    $this->fileAgregRepository->AgregationCOM($suffixe);
//                    // Juju - Agreg
//                    $this->fileAgregRepository->AgregationCAR($suffixe);
//                }


                $lien ="Geocodeur_".UtilAgreg::searchUnderscoreSuffixe($suffixe) . '.zip';
                $this->zipService->generateZipBigFile($suffixe, $flag);
                //envoi mail
                $this->mailerController->sendEmailFin($mail, $lien);

//                dump('1');
//                $this->geocodeurBatchRepository->deteteTableTmp($suffixe);


            } else {

                $fin = $this->geocodeurBatchRepository->getFin($suffixe);


                if ((!$fin) || (is_null($fin))) {

                    //Sinon on lance le géocodage
                    $geocBatch = $this->geocodeurBatchRepository->findBy(['randomid' => $suffixe]);
                    $flag = $geocBatch[0]->getChoice();

                    $this->geocBigFile($suffixe, $flag);
                    //$this->geocBigFileCsv($suffixe, $flag, $uuid);


                    $geocBatch = $this->geocodeurBatchRepository->findBy(['randomid' => $suffixe]);
                    $geocBatch[0]->setGeoc(true);
                    $geocBatch[0]->setFin(true);
                    $mail = $geocBatch[0]->getMail();
                    $flag = $geocBatch[0]->getChoice();
                    $this->entityManager->persist($geocBatch[0]);
                    $this->entityManager->flush();
                }

            }
        }


        $aResultFin = $this->geocodeurBatchRepository->getdataToGeocBatchEnded();

        for ($o=0; $o<count($aResultFin); $o++) {
            $suffixe = $aResultFin[$o]['randomid'];

            //geoc à true
            $geocBatch = $this->geocodeurBatchRepository->findBy(['randomid' => $suffixe]);
            $geocBatch[0]->setGeoc(true);
            $geocBatch[0]->setEnvoimail(true);
            $geocBatch[0]->setFin(true);

            $mail = $geocBatch[0]->getMail();
            $flag = $geocBatch[0]->getChoice();


            $this->entityManager->persist($geocBatch[0]);
            $this->entityManager->flush();

            $lien ="Geocodeur_".UtilAgreg::searchUnderscoreSuffixe($suffixe) . '.zip';

            $this->zipService->generateZipBigFile($suffixe, $flag);
            //envoi mail
            $this->mailerController->sendEmailFin($mail, $lien);

//            $this->geocodeurBatchRepository->deteteTableTmp($suffixe);
//            dump('2');
            $this->geocodeurBatchRepository->deteteTableTmp($suffixe);

        }

        return '';
    }



    public function checkBatch($suffixe)
    {
        $resultBatch = $this->fileAgregRepository->getCountTotal($suffixe);

        $resultBatchGeoc = $this->fileAgregRepository->getCountTotalGeoc($suffixe);

        if ($resultBatch[0]['count'] > $resultBatchGeoc[0]['count']) {
            return false;
        } else if ($resultBatch[0]['count'] == $resultBatchGeoc[0]['count']) {
            return true;
        }
    }



    public function insertBatch($fileName,$mail , $FlagAgreg)
    {
        $this->geocodeurBatchRepository->insertBatch($fileName,$mail , $FlagAgreg);
    }



    public function setDebut($suffixe)
    {
        $this->geocodeurBatchRepository->setDebut($suffixe);
    }


    public function setNbLignes($suffixe, $nbLignes)
    {
        $this->geocodeurBatchRepository->setNbLignes($suffixe, $nbLignes);
    }


    public function setUuid($suffixe, $nbLignes)
    {
        $this->geocodeurBatchRepository->setUuid($suffixe, $nbLignes);
    }



    public function setFin($suffixe)
    {
        $this->geocodeurBatchRepository->setDebut($suffixe);
    }


    public function getDebut($suffixe)
    {
        return $this->geocodeurBatchRepository->getDebut($suffixe);
    }


    public function procDecomIris($suffixe)
    {
        $this->geocodeurBatchRepository->rechercheDecomIris($suffixe);
        $this->geocodeurBatchRepository->rechercheChampAdmin($suffixe);
    }


    public function procAgreg($suffixe)
    {
        $this->geocodeurBatchRepository->procAgreg($suffixe);
    }



    public function geocodeSimple()
    {

        $suffixe = '_20211006072605416000';
        $dataToGeocode = $this->fileAgregRepository->getDataToGeocode($suffixe);

        $FlagAgreg = false;

        $bano = new \App\Service\Bano();


        for ($m = 0; $m < count($dataToGeocode); $m++) {

            $sAdresse = str_replace(" ", "+", $dataToGeocode[$m]['adresse_']);

            $resultBano = $bano->sendRequestBanoInterne($sAdresse);

            $this->banoService->exportFileResultBatch($resultBano, $suffixe, $dataToGeocode[$m]['gid'], $FlagAgreg);


        }


        return '';
    }
}