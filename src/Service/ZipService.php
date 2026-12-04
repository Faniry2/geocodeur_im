<?php


namespace App\Service;


use App\Util\UtilAgreg;
use ZipArchive;

class ZipService
{


    public function generateZipBigFile($suffixe, $FlagAgreg)
    {

        UtilAgreg::delTempFiles($suffixe);


        if ($FlagAgreg) {

            $FileGeoc = $_ENV['DIR_FILE'] . "Geocodage_" . UtilAgreg::searchUnderscoreSuffixe($suffixe) . ".csv";
            $FileCom = $_ENV['DIR_FILE'] . "AgregationCOM_" . UtilAgreg::searchUnderscoreSuffixe($suffixe) . ".csv";
            $FileIris = $_ENV['DIR_FILE'] . "AgregationIRIS_" . UtilAgreg::searchUnderscoreSuffixe($suffixe) . ".csv";
            $FileCar = $_ENV['DIR_FILE'] . "AgregationCAR_" . UtilAgreg::searchUnderscoreSuffixe($suffixe) . ".csv";
            


            $zip = new ZipArchive;

            if ($zip->open($_ENV['DIR_FILE']."Geocodeur_" .UtilAgreg::searchUnderscoreSuffixe($suffixe) . '.zip', ZipArchive::CREATE) === TRUE) {
                $zip->addFile($FileGeoc, "Geocodage_" . UtilAgreg::searchUnderscoreSuffixe($suffixe) . ".csv");
                $zip->addFile($FileCom, "AgregationCOM_" . UtilAgreg::searchUnderscoreSuffixe($suffixe) . ".csv");
                $zip->addFile($FileIris, "AgregationIRIS_" . UtilAgreg::searchUnderscoreSuffixe($suffixe) . ".csv");
                $zip->addFile($FileCar, "AgregationCAR_" . UtilAgreg::searchUnderscoreSuffixe($suffixe) . ".csv");
                
                $zip->close();

            } else {
                dd('cant open file '.$_ENV['DIR_FILE'] .$suffixe . '.zip');
            }

        } else {

            $FileGeoc = $_ENV['DIR_FILE'] . "Geocodage_" . UtilAgreg::searchUnderscoreSuffixe($suffixe) . ".csv";

            $zip = new ZipArchive;


            if ($zip->open($_ENV['DIR_FILE'] ."Geocodeur_".UtilAgreg::searchUnderscoreSuffixe($suffixe) . '.zip', ZipArchive::CREATE) === TRUE) {

                $zip->addFile($FileGeoc, "Geocodage_" . UtilAgreg::searchUnderscoreSuffixe($suffixe) . ".csv");
                $zip->close();

            } else {
                dd('cant open file '.$FileGeoc);
            }

        }
    }

}