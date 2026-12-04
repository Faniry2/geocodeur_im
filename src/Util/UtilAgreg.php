<?php


namespace App\Util;


use SplFileObject;
use function PHPUnit\Framework\arrayHasKey;
use function PHPUnit\Framework\returnArgument;


define("TYPE_SOC",array("SARL", "SCI", "SAS", "SCIC", "SA", "EARL", "EIRL"));

define("MOT_CLE",array(
    "COPROPRIETE"=>"COPR",
    "COPROP"=>"COPR",
    "SYNDICAT"=>"SYND",
    "SYNDIC"=>"SYND",
    "AUBERGE"=>"AUB",
    "INDIVISION"=>"INDIV",
    "GROUPEMENT"=> "GRPT",
    "HOTEL" =>"HOT",
    "RESIDENCE" => "RES",
    "ENTREPRISE"=>"ENT",
    "ENTREPRISES"=>"ENT",
    "GARAGE"=>"GARA",
    "IMPRIMERIE"=>"IMPR",
    "IMMOBILIER"=>"IMMO",
    "IMMOBILIERE"=>"IMMO",
    "ATELIER"=>"AT",
    "TRANSPORT"=>"TRANS",
    "TRANSPORTS"=>"TRANS",
    "ETABLISSEMENT" => "ETS",
    "ETABLISSEMENTS" => "ETS",
    "CABINET" => "CAB",
    "STUDIO"=>"STD",
    "IMMEUBLE"=>"IMM",
    "IMMEUBLES"=>"IMM",
    "MONSIEUR"=>"MR",
    "ASSOCIATION"=>"ASS",
    "ASSOC"  => "ASS",
    "ASSO"  => "ASS",
    "SOCIETE" => "SOC",
    "SOCIETES" => "SOC",
    "OFFICE" => "OFF",
    "CENTRE" => "CTR",
    "ECOLE" => "ECL",
    "TABAC" => "TBC",
    "PIZZERIA" => "PIZZ",
    "ESPACE" => "ESP",
    "MAISON DE LA PRESSE" => "MDLP",
    "INVESTISSEMENTS" => "INVEST",
    "GROUPE" => "GRP",
    "EDITIONS" => "EDTS",
    "MUTUALITE" => "MUT",
    "BANQUE" => "BQ",
    "ASSURANCE" => "ASSU",
    "RESTAURANT" => "REST",
    "COOPERATIVE" => "COOP",
    "BOUCHERIE"=> "BOUCH",
    "EPICERIE"=> "EPIC",
    "FONCIERE" => "FONC",
    "EXPLOITATION"=> "EXPL",
    "BONLANGERIE" => "BOUL",
    "AGENCE"=> "AG",
    "MADAME" => "MME",
    "PHARMACIE"=> "PHARM",
    "SERVICE"=>"SERV",
    "SERVICES"=>"SERV",
    "ASSISTANCE"=>"ASSIT",
    "ASSISTANCES"=>"ASSIT",
    "ATELIER" => "ATL",
    "ATELIERS" => "ATL",
    "TOURISTIQUE" => "TOURI",
    "TOURISTIQUES" => "TOURI",
    "LABORATOIRE" => "LAB",
    "LABORATOIRES" => "LAB",
    "INDUSTRIELLE" => "INDUS",
    "INDUSTRIELLES" => "INDUS",
    "EXPLOITATION" => "EXPL",
    "EXPLOITATIONS" => "EXPL",
    "CONSTRUCTION" => "CONSTR",
    "CONSTRUCTIONS" => "CONSTR",
    "VANNERIE" => "VANN",
    "GALERIE"  => "GAL",
    "STATION" => "SATI",
    "COMMERCIALE" => "COMM",
    "PARKING" => "PKG",
    "MENUISERIE" => "MENU",
    "DEPARTEMENT" => "DPT",
    "DEPARTEMENTS" => "DPT",
    "DISTRIBUTION" => "DISTR",
    "DISTRIBUTIONS" => "DISTR",
    "COMPAGNIE" => "CPG",
    "COMPAGNIES" => "CPG",
    "REPUBLIQUE" => "REP",
    "REPUBLIQUES" => "REP",
    "REGIE" =>"REG",
    "REGIES" =>"REG",
    "BATIMENT" => "BAT",
    "BATIMENTS" => "BAT",
    "TRAVAUX" => "TVX",
    "PUBLIC" => "PB",
    "MECANIQUE" => "MEC",
    "HABITATION" => "HAB",
    "HABITATIONS" => "HAB",
    "COPROPRIETAIRE" => "COPRO",
    "COPROPRIETAIRES" => "COPRO",
    "SUCRERIE" => "SUC",
    "SUCRERIES" => "SUC",
    "METALLURGIQUE" => "METAL",
    "METALLURGIQUES" => "METAL",
    "DEVELOPPEMENT" => "DEV",
    "DEVELOPPEMENTS" => "DEV",
    "CINEMA" => "CINE",
    "CINEMAS" => "CINE",
    "ARTISANAT" => "ARTIS",
    "PATISSERIE" => "PAT",
    "PATISSERIES" => "PAT",
    "DISTRICT" => "DIST",
    "DISTRICTS" => "DIST",
    "MAISON"=> "MAIS",
    "MAISONS"=> "MAIS",

));


class UtilAgreg
{

    public static function searchSeparator($fields) {
        preg_match_all(
            '/(\w[\p{Pc}\w]*)+\s*([\p{P}\p{S}]+)\s*\w/', $fields, $matches, PREG_SET_ORDER);
        return $matches[0][2];
    }


    public static function slugify($string) {

        //echo $string.'<br>';
        $string = str_ireplace('ö', 'oe', $string);
        $string = iconv('UTF-8', 'ASCII//IGNORE', $string);
        $string = preg_replace('/[^a-z0-9-, ]/i', '', $string);
        $string = trim($string, '-');

        return $string;
    }


    public static function cleanComments($text) {
        return stripslashes(str_replace("\r", " ", htmlspecialchars($text)));
    }


    public static function getSeparatorCsv($pathToCSVFile)
    {

        $delimiters = [
            ';' => 0,
            ',' => 0,
            "|" => 0,
        ];

        $handle = fopen($pathToCSVFile, 'r');
        $firstLine = fgets($handle);
        fclose($handle);

        foreach ($delimiters as $delimiterCharacter => $delimiterCount) {
            $foundColumnsWithThisDelimiter = count(str_getcsv($firstLine, $delimiterCharacter));
            if ($foundColumnsWithThisDelimiter > 1) {
                $delimiters[$delimiterCharacter] = $foundColumnsWithThisDelimiter;
            }else {
                unset($delimiters[$delimiterCharacter]);
            }
        }

        if (!empty($delimiters)) {
            return array_search(max($delimiters), $delimiters);
        } else {
            return "*";
        }
    }




    public static function searchUnderscoreSuffixe($suffixe)
    {

        return str_replace('_', '', $suffixe);

    }


    public static function delTempFiles($suffixe)
    {

        $ouverture=opendir($_ENV['DIR_FILE'] );

        while ($fichier=readdir($ouverture)) {

            if ($fichier != "." && $fichier !="..") {

                $pos = strpos( $fichier,$suffixe);

                if ($pos === false) {
//                    echo $fichier."<br>";
//                    echo var_dump($pos)."<br>";
                    //dump($_ENV['DIR_FILE'] .$fichier);
//                    unlink($_ENV['DIR_FILE'] .$fichier);
                }
            }
        }
        closedir($ouverture);
    }



    public static function getDiffArrays($arrayEncours)
    {

        $arrayKeyBano = array("latitude",
                            "longitude",
                            "result_label",
                            "result_score",
                            "result_type",
                            "result_id",
                            "result_housenumber",
                            "result_name",
                            "result_street",
                            "result_postcode",
                            "result_city",
                            "result_context",
                            "result_citycode",
                            "result_oldcitycode",
                            "result_oldcity",
                            "result_district\r"
                            );

//dump($arrayKeyBano);
        return array_diff($arrayEncours, $arrayKeyBano);

        //return str_replace('_', '', $result);
    }



    public static function getDiffArraysSimple($arrayEncours)
    {

        $arrayKeyBano = array("gid","latitude",
            "longitude",
            "result_label",
            "result_score",
            "result_type",
            "result_id",
            "result_housenumber",
            "result_adresse",
            "result_name",
            "result_street",
            "result_postcode",
            "result_city",
            "result_context",
            "result_citycode",
            "result_oldcitycode",
            "result_oldcity",
            "result_district",
            "dcomiris",
            "depcom",
            "nom_iris",
            "nom_commune",
            "code_departement",
            "nom_departement",
            "code_region",
            "nom_region",
            "idinspire",
            "geoc",
            "comirisables",
            "geocentrecom",
            "modifxy",
            "the_geom_3857"
        );



        return array_diff($arrayEncours, $arrayKeyBano);

        //return str_replace('_', '', $result);
    }







}