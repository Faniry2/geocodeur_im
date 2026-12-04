<?php


namespace App\Service;


use App\Repository\FileAgregRepository;
use App\Util\UtilAgreg;

class BanoService
{

    private $fileAgregRepository;


    public function __construct(FileAgregRepository $fileAgregRepository)
    {
        $this->fileAgregRepository = $fileAgregRepository;

    }

    public function exportFileResultBatch($param, $suffixe, $iId) {


        if ($param->features) {


            $sLatitude = $param->features[0]->geometry->coordinates[1];
            $sLongitude = $param->features[0]->geometry->coordinates[0];
            //$sResultLabel = $param->features[0]->properties->label;
            $sResultType = $param->features[0]->properties->type;
            $sResultId = $param->features[0]->properties->id;

            if (isset($param->features[0]->properties->housenumber) && !empty($param->features[0]->properties->housenumber)) {
                $sResultHouseNumber = $param->features[0]->properties->housenumber;
            } else {
                $sResultHouseNumber = "";
            }


            if (isset($param->features[0]->properties->street) && !empty($param->features[0]->properties->street)) {
                $sResultStreet = $param->features[0]->properties->street;
            } else {
                $sResultStreet = "";
            }

            $sResultPostCode = $param->features[0]->properties->postcode;
            $sResultCity = $param->features[0]->properties->city;
            $sResultContext = $param->features[0]->properties->context;
            $sResultCityCode = $param->features[0]->properties->citycode;
            $sResultScore = number_format($param->features[0]->properties->score, 2);
            $sAdresse = $param->features[0]->properties->label;


            $this->fileAgregRepository->updateBanoTableTemp($suffixe, $iId, $sLatitude, $sLongitude, $sResultType, $sResultId
                , $sResultHouseNumber, UtilAgreg::slugify($sResultStreet), $sResultPostCode, UtilAgreg::slugify($sResultCity),
                UtilAgreg::slugify($sResultContext), $sResultCityCode, $sResultScore, UtilAgreg::slugify($sAdresse));


        }


    }



    public function exportFileResultBatchForCsv($param, $suffixe, $iId) {
//        dd(var_dump($param));

        if ($param['latitude']) {


//dump($param);

            $sLatitude = $param['latitude'];
            $sLongitude = $param['longitude'];
            //$sResultLabel = $param->features[0]->properties->label;
            $sResultType = $param['result_type'];
            $sResultId = $param['result_id'];

            if (isset($param['result_housenumber']) && !empty($param['result_housenumber'])) {
                $sResultHouseNumber = $param['result_housenumber'];
            } else {
                $sResultHouseNumber = "";
            }


            if (isset($param['result_street']) && !empty($param['result_street'])) {
                $sResultStreet = $param['result_street'];
            } else {
                $sResultStreet = "";
            }

            $sResultPostCode = $param['result_postcode'];
            $sResultCity = $param['result_city'];
            $sResultContext = $param['result_context'];
            $sResultCityCode = $param['result_citycode'];
//            var_dump(floatval($param->result_score), 2);
//            dd();

            if ($param['result_score']) {
                $sResultScore = floatval($param['result_score']);
            } else {
                $sResultScore = 0;
            }

            $sAdresse = $param['result_label'];


            $this->fileAgregRepository->updateBanoTableTemp($suffixe, $iId, $sLatitude, $sLongitude, $sResultType, $sResultId
                , $sResultHouseNumber, UtilAgreg::slugify($sResultStreet), $sResultPostCode, UtilAgreg::slugify($sResultCity),
                UtilAgreg::slugify($sResultContext), $sResultCityCode, $sResultScore, UtilAgreg::slugify($sAdresse));


        }


    }




}