<?php


namespace App\Controller;


use App\Command\GeocBatchCommand;
use App\Repository\UserRepository;
use App\Service\BanoService;
use App\Service\FileService;
use App\Service\GeocodeurBatchService;
use App\Service\ZipService;
use App\Util\UtilAgreg;
use Sensio\Bundle\FrameworkExtraBundle\Configuration\Method;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Kernel;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\ResponseHeaderBag;
use App\Controller\MailerController;

class GeocodeurController extends \Symfony\Bundle\FrameworkBundle\Controller\AbstractController
{
    private $fileService;
    private $userRepository;
    private $mailerController;
    private $batchCommand;
    private $geocodeurBatchService;

    public function __construct(FileService $fileService, UserRepository $userRepository, MailerController $mailerController, GeocBatchCommand $batchCommand, GeocodeurBatchService $geocodeurBatchService)
    {

        $this->fileService = $fileService;
        $this->userRepository = $userRepository;
        $this->mailerController = $mailerController;
        $this->batchCommand = $batchCommand;
        $this->geocodeurBatchService = $geocodeurBatchService;

    }

    /**
     * @Route("/index", name="index")
     */
    public function index()
    {

        return $this->render('geoc.map.html.twig', [
            'environnement' => $_ENV["APP_ENV"],
        ]);
    }


    /**
     * @param Request $request
     * @Route("ajax-file-send", name="ajax_file_send", methods={"POST"})
     */
    public function sendFile(Request $request)
    {
//dd($request);

        $agreg = $request->get('agreg');
//dd($agreg);
        if ($agreg == "false") {

            $file = $request->files->get('file');

            $fileName = md5(uniqid()) . '.' . 'csv';

            // set your uploads directory
            $uploadDir = $this->getParameter('kernel.project_dir') . "\\public\\file\\post\\";
            if (!file_exists($uploadDir) && !is_dir($uploadDir)) {
                mkdir($uploadDir, 0775, true);
            }
            if ($file->move($uploadDir, $fileName)) {

//                dd($uploadDir, $fileName);
                $output['uploaded'] = true;
                $output['dir'] = $uploadDir;
                $output['fileName'] = $fileName;


            }

            $uploadDir = $_ENV['DIR_FILE_START'];

           // $dirFin = $_ENV['DIR_FILE'];

            $file = $this->fileInBddForMap($uploadDir . $fileName, 0);

//            unlink($uploadDir.$fileName);


            if ($file == 'SEP') {

                $session = $request->getSession();
                $session->getFlashBag()->add('error', 'Le fichier doit des contenir séparateurs point virgule');
                return new Response('1');
            }
            if ($file == 'ADR') {

                $session = $request->getSession();
                $session->getFlashBag()->add('error', 'Le fichier doit des contenir une colonne adresse');
                return new Response('1');

            }

            $suffixe2 = str_replace('base_', '', $file[0]);
            $suffixe3 = str_replace('.csv', '', $suffixe2);
            $this->fileService->generateZipSansAgreg($suffixe3);
            //return $this->json('download/' . $file, Response::HTTP_OK, [], []);
            return $this->json($file, Response::HTTP_OK, [], []);

        } else {


            $file = $request->files->get('file');

            $suffixe = md5(uniqid());
            $fileName = $suffixe . '.' . 'csv';

            // set your uploads directory
            $uploadDir = $this->getParameter('kernel.project_dir') . "\\public\\file\\post\\";
            if (!file_exists($uploadDir) && !is_dir($uploadDir)) {
                mkdir($uploadDir, 0775, true);
            }
            if ($file->move($uploadDir, $fileName)) {
                $output['uploaded'] = true;
                $output['dir'] = $uploadDir;
                $output['fileName'] = $fileName;
            }

            $uploadDir = $_ENV['DIR_FILE_START'];

            $file = $this->fileInBddForMap($uploadDir . $fileName, 1);

            unlink($uploadDir.$fileName);


            if ($file == 'SEP') {

                $session = $request->getSession();
                $session->getFlashBag()->add('error', 'Le fichier doit des contenir séparateurs point virgule');
                return new Response('1');
            }
            if ($file == 'ADR') {

                $session = $request->getSession();
                $session->getFlashBag()->add('error', 'Le fichier doit des contenir une colonne adresse');
                return new Response('1');

            }
//dd($file);
            $suffixe2 = str_replace('base_', '', $file[0]);
            $suffixe3 = str_replace('.csv', '', $suffixe2);

            $this->fileService->generateZip($suffixe3);

            //return $this->json('downloadZip/' . $suffixe3 . ".zip", Response::HTTP_OK, [], []);

            return $this->json($file, Response::HTTP_OK, [], []);


        }

    }


    /**
     * @Route("test")
     */
    public function test(MailerController $mailerController , ZipService $service)
    {
        //$suffixe3 = "20210715141758334300";
        //$a = $this->batchCommand->setAliases($suffixe3, null, 'suffixe');

        //$banoService->exportFileResultBatch($param, $suffixe, $iId, $FlagAgreg)
        //$mailerController->sendEmailFin('stefbroox@gmail.com', '_20210924123145998200.zip');
//        $sep = UtilAgreg::getSeparatorCsv("E:\\home\\geocodeur_files\\test_files\\data-10_sep_virgule.csv");

        //$service->generateZipBigFile('_20210924134334201000', 0);
        $suffixe = '20211022091613230600';
//        dd($suffixe);
        UtilAgreg::delTempFiles($suffixe);
//        dump($res);
        return new Response('<body></body>');
    }


    /**
     * @Route("downloadZip/{file}")
     */
    public function downloadZip(string $file)
    {

        $dirFin = $_ENV['DIR_FILE'];

        $response = new Response(
            file_get_contents($dirFin . $file),
            Response::HTTP_OK,
            ['Content-Type' => 'application/zip',
                'Content-Disposition' => 'attachment; filename="' . basename($dirFin . $file) . '"',
                'Content-Length' => filesize($dirFin . $file)]);

        unlink($dirFin . $file); // Delete file

        return $response;

    }


    /**
     * @Route("download/{file}")
     */
    public function download(string $file)
    {

        $dirFin = $_ENV['DIR_FILE'];
        //$file = "base_20210615132924598600.csv";
        $response = new BinaryFileResponse($dirFin . $file);
        $response->headers->set('Content-Type', 'text/plain');
        $response->headers->set('Content-Transfer-Encoding', 'application/vnd.ms-excel\n');
        $response->setContentDisposition(ResponseHeaderBag::DISPOSITION_ATTACHMENT, $file);
        //$response->deleteFileAfterSend(true);
        return $response;
    }


    public function test2($filePath)
    {
        //$filePath = 'download/mon_fichier.pdf';
        $fs = new FileSystem();
        $response = new BinaryFileResponse($filePath);
        return $response;
    }


    /**
     * @param string $full_path
     * @return string|void
     * @Route("file_to_bdd/")
     */
    public function fileInBdd(string $full_path, $FlagAgreg)
    {

        set_time_limit(0);

        $csv = array();

        if ($file = fopen($full_path, "r+")) {

            while (($data = fgetcsv($file)) !== FALSE) {
                //dump($data);
                if ($data) {
                    array_push($csv, $data);
                }
            }

            $sep = UtilAgreg::getSeparatorCsv($full_path);
            $pos = strpos($csv[0][0], 'adresse');

            if ($sep != ";") {

                return "SEP";
            } else if ($pos === false) {

                return "ADR";
            } else {
                $fileName = $this->fileService->generateFile($csv, $full_path, $FlagAgreg);
            }


        } else {
            echo 'impossible d ouvrir le fichier';
        }


        return $fileName;

    }


    /**
     * @param string $full_path
     * @return string|void
     */
    public function fileInBddForBig(string $full_path, $FlagAgreg, $mail)
    {

        set_time_limit(0);

        $csv = array();

        if ($file = fopen($full_path, "r+")) {

            while (($data = fgetcsv($file)) !== FALSE) {
                //dump($data);
                if ($data) {
                    array_push($csv, $data);
                }
            }

            $sep = UtilAgreg::getSeparatorCsv($full_path);

            if ($sep != ";") {

                return 'SEP';

            }

            $pos = strpos($csv[0][0], 'adresse');

            if ($pos === false) {

                return 'ADR';
            }


            $fileName = $this->fileService->generateFileForBig($csv, $full_path, $FlagAgreg, $mail);


        } else {
            dd('impossible d ouvrir le fichier') ;
        }


        return $fileName;

    }


    public function fileInBddForMap(string $full_path, $FlagAgreg)
    {

        set_time_limit(0);

        $csv = array();

       // dd($full_path);

        if ($file = fopen($full_path, "r+")) {

            while (($data = fgetcsv($file)) !== FALSE) {
//                dd($data);
                if ($data) {
                    array_push($csv, $data);
                }
            }

            $sep = UtilAgreg::getSeparatorCsv($full_path);

            if ($sep != ";") {

                return "SEP";
            }

            $pos = strpos($csv[0][0], 'adresse');

            if ($pos === false) {

                return "ADR";
            }


            $data = $this->fileService->generateFileForMap($csv, $full_path, $FlagAgreg);


        } else {
            echo 'impossible d ouvrir le fichier';
        }


        return $data;
    }


    /**
     * @return Response
     * @Route("verify-email", name="verify_email")
     */
    public function verifyEmail()
    {
        return $this->render('verify.email.html.twig');
    }


    /**
     * @Route("path-dico", name="path_dico")
     */
    public function pathDico()
    {
        return $this->render('dico.geocodage.html.twig');
    }


    /**
     * @Route("contours-vecto", name="contours_vecto")
     */
    public function contoursVecto()
    {
        return $this->render('contour.vecto.html.twig', [
            'env' => $_ENV["ADR_DATA"],
        ]);
    }


    /**
     * @Route("geoc-index", name="geoc_index")
     */
    public function pathIndex()
    {
        return $this->render('index.geocodeur.html.twig');
    }


    /**
     * @Route("geoc-carte", name="geoc_carte")
     */
    public function pathCarte()
    {
        //return $this->render('geoc.map.html.twig');

        return $this->render('geoc.map.html.twig', [
            'environnement' => $_ENV["APP_ENV"],
        ]);
    }

    /**
     * @Route("geoc-bigfile", name="geoc_bigfile")
     */
    public function pathBigFile()
    {
        return $this->render('geoc.bigfile.html.twig', ['geoc' => false]);
    }


    /**
     * @param Request $request
     * @Route("ajax-file-send-map", name="ajax_file_send_map")
     */
    public function sendFileMap(Request $request)
    {
//        dd($request);
        $agreg = $request->get('choice');

        if ($agreg == 1) {
            $agreg = 1;
        } else {
            $agreg = 0;
        }

        $file = $request->files->get('file');
        $fileName = md5(uniqid()) . '.' . 'csv';

        // set your uploads directory
        $uploadDir = $this->getParameter('kernel.project_dir') . "\\public\\file\\post\\";
//        dd($uploadDir);
        if (!file_exists($uploadDir) && !is_dir($uploadDir)) {
            mkdir($uploadDir, 0775, true);
        }
        if ($file->move($uploadDir, $fileName)) {
            $output['uploaded'] = true;
            $output['dir'] = $uploadDir;
            $output['fileName'] = $fileName;
        }

        $uploadDir = $_ENV['DIR_FILE_START'];


        $data = $this->fileInBddForMap($uploadDir . $fileName, $agreg);

        if ($data == 'SEP') {

            $session = $request->getSession();
            $session->getFlashBag()->add('error', 'Le fichier doit des contenir séparateurs point virgule');
            return new Response('1');
        }
        if ($data == 'ADR') {

            $session = $request->getSession();
            $session->getFlashBag()->add('error', 'Le fichier doit des contenir une colonne adresse');
            return new Response('1');

        }


        return $this->json($data, Response::HTTP_OK, [], []);

    }


    /**
     * @param Request $request
     * @return Response
     * @Route("ajax-file-send-bigfile", name="ajax_file_send_bigfile")
     */
    public function sendBigFile(Request $request)
    {
        $mail = $request->get('mail');
//        dd($request->get('choice'));

        $user = $this->userRepository->findBy(['email' => $mail]);


        if ($user) {


            $agreg = $request->get('choice');


            if ($agreg == 1) {
                $agreg = 1;
            } else {
                $agreg = 0;
            }
            //dd($agreg);
            $file = $request->files->get('file');

            $fileName = md5(uniqid()) . '.' . 'csv';


            // set your uploads directory
            $uploadDir = $this->getParameter('kernel.project_dir') . "\\public\\file\\post\\";
            if (!file_exists($uploadDir) && !is_dir($uploadDir)) {
                mkdir($uploadDir, 0775, true);
            }
            if ($file->move($uploadDir, $fileName)) {
                $output['uploaded'] = true;
                $output['dir'] = $uploadDir;
                $output['fileName'] = $fileName;
            } else {
                dd('not move');
            }


            $uploadDir = $_ENV['DIR_FILE_START'];

            $suffixe = $this->fileInBddForBig($uploadDir . $fileName, $agreg, $mail);

            if ($suffixe == 'SEP') {

                $session = $request->getSession();
                $session->getFlashBag()->add('error', 'Le fichier doit contenir des séparateurs point virgule');
                //return new Response('1');
                return $this->redirectToRoute('geoc_bigfile');



            }
            if ($suffixe == 'ADR') {

                $session = $request->getSession();
                $session->getFlashBag()->add('error', 'Le fichier doit contenir une colonne adresse');
                //return new Response('1');
                return $this->redirectToRoute('geoc_bigfile');

            }

            $this->fileService->setSuffixeUser($user[0], $suffixe);


            $this->mailerController->sendEmail($mail);

            return $this->render('geoc.bigfile.html.twig', ['geoc' => true]);

        } else {
            //return  $this->json('KO_EMAIL', Response::HTTP_OK, [], []);

            $this->addFlash('info', "Votre email n'est pas reconnu, merci de vous enregistrer");

            return $this->redirectToRoute('app_register');
        }

    }


}