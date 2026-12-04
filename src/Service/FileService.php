<?php


namespace App\Service;


use App\Entity\User;
use App\Repository\FileAgregRepository;
use App\Service\BanoService;
use App\Util\UtilAgreg;
use DateTime;
use Doctrine\ORM\EntityManager;
use Doctrine\ORM\EntityManagerInterface;
use Laminas\Code\Scanner\Util;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\ResponseHeaderBag;
use PhpZip\ZipFile;
use ZipArchive;


class FileService
{

    private $fileAgregRepository;
    private $banoService;
    private $entityManager;
    private $geocodeurBatchService;

    public function __construct(FileAgregRepository $fileAgregRepository, BanoService $banoService,
                                EntityManagerInterface $entityManager, GeocodeurBatchService $geocodeurBatchService)
    {
        $this->fileAgregRepository = $fileAgregRepository;
        $this->banoService = $banoService;
        $this->entityManager = $entityManager;
        $this->geocodeurBatchService = $geocodeurBatchService;
    }

    public function generateFile(array $aFile, string $full_path, $FlagAgreg)
    {

        //recherche le séparateur
        $separator = UtilAgreg::searchSeparator($aFile[0][0]);

        $arrayEntete = explode($separator, $aFile[0][0]);

        $arrayData = explode($separator, $aFile[1][0]);

        $sChampCreateTable = "";


        $suffixe = DateTime::createFromFormat('U.u', microtime(TRUE));
        $suffixe = "_" . $suffixe->format('YmdHisu');

        //création table config qui va contenir les champs à agréger
        $this->fileAgregRepository->createTableTempConfig($suffixe);


        for ($i = 0; $i < count($arrayData); $i++) {

            $sChampCreateTable .= " " . trim(preg_replace('/[^A-Za-z0-9\-]/', '', $arrayEntete[$i])) . "_ character varying(5000)   NULL,";
            // $sEntete .= trim(preg_replace('/[^A-Za-z0-9\-]/', '', $arrayEntete[$i])) .'_'. ",";

        }

        //creation table temporaire
        $this->fileAgregRepository->createTableTempGeoc($suffixe, $arrayEntete, $sChampCreateTable);

        $this->fileAgregRepository->removeEmptyLines($full_path);

        //insert le fichier dans la table temporaire
        $this->fileAgregRepository->copyFileToTable($suffixe, $full_path, $separator, $arrayEntete);

        //ajout des entêtes au fichier
        $dataToGeocode = $this->fileAgregRepository->getDataToGeocode($suffixe);

        if ($FlagAgreg ==1) {

            $this->fileAgregRepository->createAgregIrisTableTemp($suffixe);
            $this->fileAgregRepository->createAgregComTableTemp($suffixe);
            // Juju - Agreg
            $this->fileAgregRepository->createAgregCarTableTemp($suffixe);
        }

        $bano = new \App\Service\Bano();

        for ($m = 0; $m < count($dataToGeocode); $m++) {

            $sAdresse = str_replace(" ", "+", $dataToGeocode[$m]['adresse_']);
            $resultBano = $bano->sendRequestBanoInterne($sAdresse);

            $this->banoService->exportFileResultBatch($resultBano, $suffixe, $dataToGeocode[$m]['gid']);

        }


        $this->geocodeurBatchService->procDecomIris($suffixe);

        if ($FlagAgreg == 1) {

            $this->geocodeurBatchService->procAgreg($suffixe);

            $this->fileAgregRepository->AgregationIRIS($suffixe);
            $this->fileAgregRepository->AgregationCOM($suffixe);
            // Juju - Agreg
            $this->fileAgregRepository->AgregationCAR($suffixe);
        }


        $filename = $this->fileAgregRepository->copyResult($suffixe, $arrayEntete);

        return $filename;

    }



    public function generateFileForBig(array $aFile, string $full_path, $FlagAgreg, $mail)
    {
        //recherche le séparateur

        $aExpPath = explode('/', $full_path);

        $uuid = str_replace('.csv', '',$aExpPath[count($aExpPath)-1]);

//        dd($uuid);

        $separator = UtilAgreg::searchSeparator($aFile[0][0]);

        $arrayEntete = explode($separator, $aFile[0][0]);


        $arrayData = explode($separator, $aFile[1][0]);

        $sChampCreateTable = "";


        $suffixe = DateTime::createFromFormat('U.u', microtime(TRUE));
        $suffixe = "_" . $suffixe->format('YmdHisu');

        //création table config qui va contenir les champs à agréger
        $this->fileAgregRepository->createTableTempConfig($suffixe);


        for ($i = 0; $i < count($arrayData); $i++) {

//            $sChampCreateTable .= " " . $arrayEntete[$i] . "_ character varying(5000)   NULL,";
            $sChampCreateTable .= " " . trim(preg_replace('/[^A-Za-z0-9\-]/', '', $arrayEntete[$i])) . "_ character varying(5000)   NULL,";

        }

        //$suffixeTable = str_replace('_', '', $suffixe);
        $this->geocodeurBatchService->insertBatch($suffixe,$mail , $FlagAgreg);

        //creation table temporaire
        $this->fileAgregRepository->createTableTempGeoc($suffixe, $arrayEntete, $sChampCreateTable);

        $this->fileAgregRepository->removeEmptyLines($full_path);
        //insert le fichier dans la table temporaire
        $this->fileAgregRepository->copyFileToTable($suffixe, $full_path, $separator, $arrayEntete);

        $nbLignes = $this->fileAgregRepository->getCountGeoc($suffixe);

        $this->geocodeurBatchService->setNbLignes($suffixe, $nbLignes[0]['count']);
        $this->geocodeurBatchService->setUuid($suffixe, $uuid);


//dd();


        return $suffixe;
    }









    public function generateFileForMap(array $aFile, string $full_path, $FlagAgreg)
    {
        $separator = UtilAgreg::searchSeparator($aFile[0][0]);

        $arrayEntete = explode($separator, $aFile[0][0]);


        $arrayData = explode($separator, $aFile[1][0]);

        $sChampCreateTable = "";


        $suffixe = DateTime::createFromFormat('U.u', microtime(TRUE));
        $suffixe = "_" . $suffixe->format('YmdHisu');


//        $suffixe = '20211117082108777400';

        //création table config qui va contenir les champs à agréger
        $this->fileAgregRepository->createTableTempConfig($suffixe);

        for ($i = 0; $i < count($arrayData); $i++) {

//            $sChampCreateTable .= " " . $arrayEntete[$i] . "_ character varying(5000)   NULL,";
            $sChampCreateTable .= " " . trim(preg_replace('/[^A-Za-z0-9\-]/', '', $arrayEntete[$i])) . "_ character varying(5000)   NULL,";

        }



        //creation table temporaire
        $this->fileAgregRepository->createTableTempGeoc($suffixe, $arrayEntete, $sChampCreateTable);

        $this->fileAgregRepository->removeEmptyLines($full_path);
        //dd('après remove empty');
        //insert le fichier dans la table temporaire
        $this->fileAgregRepository->copyFileToTable($suffixe, $full_path, $separator, $arrayEntete);


        /***********************************************************
         * NEW CSV 17/11/21
         ************************************************************/


        $aExpDirFile = explode('/', $full_path);

        $bano = new \App\Service\Bano();

        $oCsv = $bano->sendBanoCsv($aExpDirFile[6]);

        //$oCsv = $bano->sendBanoCsv('20211117082108777400.csv');

        $rep = json_decode($oCsv, true);


        for ($l=0; $l<count($rep); $l++) {

            $json = $rep[$l];



            $gid = $l+1;


            $this->banoService->exportFileResultBatchForCsv($json, $suffixe, $gid);
        }




        //ajout des entêtes au fichier
//        $dataToGeocode = $this->fileAgregRepository->getDataToGeocode($suffixe);
//
//        $bano = new \App\Service\Bano();
//
//        for ($m = 0; $m < count($dataToGeocode); $m++) {
//
//            $sAdresse = str_replace(" ", "+", $dataToGeocode[$m]['adresse_']);
//            $resultBano = $bano->sendRequestBanoInterne($sAdresse);
//
//            $this->banoService->exportFileResultBatch($resultBano, $suffixe, $dataToGeocode[$m]['gid']);
//        }

        /***********************************************************
         * FIN NEW CSV 17/11/21
         ************************************************************/

        $data = $this->fileAgregRepository->getDataForMap($suffixe);

        if ($FlagAgreg ==1) {

            $this->fileAgregRepository->createAgregIrisTableTemp($suffixe);
            $this->fileAgregRepository->createAgregComTableTemp($suffixe);
            // Juju - Agreg
            $this->fileAgregRepository->createAgregCarTableTemp($suffixe);
        }

        $this->geocodeurBatchService->procDecomIris($suffixe);
        if ($FlagAgreg == 1) {

            $this->geocodeurBatchService->procAgreg($suffixe);

            $this->fileAgregRepository->AgregationIRIS($suffixe);
            $this->fileAgregRepository->AgregationCOM($suffixe);
            // Juju - Agreg
            $this->fileAgregRepository->AgregationCAR($suffixe);
        }


        $this->fileAgregRepository->copyResult($suffixe, $arrayEntete);
        $this->deteteTableTmp($suffixe);




        $aResult = array();
        $aResult[0]=UtilAgreg::searchUnderscoreSuffixe($suffixe);
        $aResult[1] = $data;
        return $aResult;

    }


    public function deteteTableTmp($suffixe)
    {
        $this->fileAgregRepository->deleteTableTemp($suffixe);
    }




    public function agreg($suffix)
    {
        $aConfig = $this->fileAgregRepository->getConfigTable($suffix);

        for ($t = 0; $t < count($aConfig); $t++) {

            $champAgreg = $aConfig[$t]['champ'];

            $sum = $this->fileAgregRepository->getSumIris($champAgreg, $suffix);

            for ($o = 0; $o < count($sum); $o++) {
                $this->fileAgregRepository->updateAgregSum($champAgreg, $suffix, $sum[$o]['sum'], $sum[$o]['nom_iris']);
            }
        }
    }


    public function upload($suffix)
    {

        $fileFullName = "E:/home/geocodeur_files/export/agreg" . $suffix . ".csv";

        $fileNameArray = explode("/", $fileFullName);

        $fileName = $fileNameArray[count($fileNameArray) - 1];

        $response = new BinaryFileResponse ($fileFullName);
        $response->headers->set('Content-Type', 'text/plain');
        $response->setContentDisposition(ResponseHeaderBag::DISPOSITION_ATTACHMENT, $fileName);
        return $response;
    }


    private function createEnteteFileAgregIRIS($file_name)
    {

        $fp = fopen($file_name . ".csv", 'a+');
        $sFirstLine = "dcomiris;nom_iris;nombre_adresses;\n";
        fwrite($fp, $sFirstLine);
    }


    private function createEnteteFile($aEnete, $file)
    {
        //print_r($aEnete);
        $sEntete = "";

        for ($i = 0; $i < count($aEnete); $i++) {
            $sEntete .= trim(UtilAgreg::slugify($aEnete[$i])) . ";";
        }
        //var_dump($sEntete);
        $fp = fopen($file, 'a+');


        $sFirstLine = UtilAgreg::cleanComments($sEntete) . "latitude;longitude;result_type;result_id;result_housenumber;result_street;"
            . "result_postcode;result_city;result_context;result_citycode;result_score;result_adresse;dcomiris;"
            . "nom_iris;nom_commune;code_departement;nom_departement;code_region;nom_region;\n";

        fwrite($fp, $sFirstLine);
    }



    public function generateZip($suffixe)
    {

        UtilAgreg::delTempFiles($suffixe);

        $FileCom = $_ENV['DIR_FILE'] . "AgregationCOM_" . UtilAgreg::searchUnderscoreSuffixe($suffixe) . ".csv";
        $FileIris = $_ENV['DIR_FILE'] . "AgregationIRIS_" . UtilAgreg::searchUnderscoreSuffixe($suffixe) . ".csv";
        // Juju - Agreg
        $FileCar = $_ENV['DIR_FILE'] . "AgregationCAR_" . UtilAgreg::searchUnderscoreSuffixe($suffixe) . ".csv";
        $FileGeoc = $_ENV['DIR_FILE'] . "Geocodage_" . UtilAgreg::searchUnderscoreSuffixe($suffixe) . ".csv";


        $zip = new ZipArchive;

         if ($zip->open($_ENV['DIR_FILE'] ."Geocodeur_".UtilAgreg::searchUnderscoreSuffixe($suffixe) . '.zip', ZipArchive::CREATE) === TRUE) {
            $zip->addFile($FileCom, "AgregationCOM_" . UtilAgreg::searchUnderscoreSuffixe($suffixe) . ".csv");
            $zip->addFile($FileIris, "AgregationIRIS_" . UtilAgreg::searchUnderscoreSuffixe($suffixe) . ".csv");
            // Juju - Agreg
            $zip->addFile($FileCar, "AgregationCAR_" . UtilAgreg::searchUnderscoreSuffixe($suffixe) . ".csv");
            $zip->addFile($FileGeoc, "Geocodage_" . UtilAgreg::searchUnderscoreSuffixe($suffixe) . ".csv");
            $zip->close();

        }
    }



    public function generateZipSansAgreg($suffixe)
    {

        UtilAgreg::delTempFiles($suffixe);

        $FileGeoc = $_ENV['DIR_FILE'] . "Geocodage_" . UtilAgreg::searchUnderscoreSuffixe($suffixe) . ".csv";


        $zip = new ZipArchive;

        if ($zip->open($_ENV['DIR_FILE'] ."Geocodeur_".UtilAgreg::searchUnderscoreSuffixe($suffixe) . '.zip', ZipArchive::CREATE) === TRUE) {

            $zip->addFile($FileGeoc, "Geocodage_" . UtilAgreg::searchUnderscoreSuffixe($suffixe) . ".csv");
            $zip->close();

        } else {
            dd("can't open ".$_ENV['DIR_FILE'] ."Geocodeur_".UtilAgreg::searchUnderscoreSuffixe($suffixe) . '.zip');
        }

    }







    public function setSuffixeUser(User $user, $suffixe )
    {
        $user->setSuffixeBatch($suffixe);
        $this->entityManager->persist($user);
        $this->entityManager->flush();
    }



    public function removeEmptyLines($filePath)
    {
        $this->fileAgregRepository->removeEmptyLines($filePath);
    }




}