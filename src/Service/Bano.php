<?php


namespace App\Service;


class Bano
{

    public function sendRequestBanoInterne($param) {

        //echo $_ENV['ADR_BANO']."/search?q=" . $param . "&limit=1";

        $curl = curl_init();

        curl_setopt_array($curl, array(
            CURLOPT_PORT => "7878",
            CURLOPT_URL =>  $_ENV['ADR_BANO']."/search?q=" . $param . "&limit=1",
//            CURLOPT_URL =>  "http://api_bano.geocodeur.com?adresse=" . $param . "&limit=1",
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => "",
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_TIMEOUT => 900000,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST => "GET",
            CURLOPT_POSTFIELDS => "",
            CURLOPT_HTTPHEADER => array(
                "Accept: */*",
                "Cache-Control: no-cache",
                "Connection: keep-alive",
//                "Host:".$_ENV['ADR_BANO']."/geocodeur/trunk/geocodeur_batch.php?id=",
                //"Postman-Token: 7b6b20d6-5e95-474f-ab10-a5443b87e395,42d238b9-0c06-4380-8abd-3b92ebd31ab2",
                //"User-Agent: PostmanRuntime/7.11.0",
                "accept-encoding: gzip, deflate",
                "cache-control: no-cache"
            ),
        ));

        $response = curl_exec($curl);
        $err = curl_error($curl);

        curl_close($curl);


        if ($err) {
            echo "cURL Error #:" . $err;
        } else {
            return json_decode($response);
        }
    }


    public function sendBanoCsv($uudi)
    {
        $curl = curl_init();
//echo $_ENV['ADR_BANO_CSV']."/?csv&uuid=".$uudi;

        curl_setopt_array($curl, array(
            //CURLOPT_PORT => "7878",
            CURLOPT_URL =>  $_ENV['ADR_BANO_CSV']."/?csv&uuid=".$uudi,
//            CURLOPT_URL =>  "http://api_bano.geocodeur.com/?csv&uuid=".$uudi,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => "",
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_TIMEOUT => 900000,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST => "GET",
            CURLOPT_POSTFIELDS => "",
            CURLOPT_HTTPHEADER => array(
                "Accept: */*",
                "Cache-Control: no-cache",
                "Connection: keep-alive",
                "accept-encoding: gzip, deflate",
                "cache-control: no-cache"
            ),
        ));

        $response = curl_exec($curl);


        $err = curl_error($curl);

        curl_close($curl);


        if ($err) {
            echo "cURL Error #:" . $err;
        } else {
            return $response;

            //return json_decode($response);
        }
    }



    public function buildMultiPartRequest($boundary, $fields, $files) {


        $ch = curl_init("http://192.168.1.204:7878/search/csv/");

        $delimiter = '-------------' . $boundary;
        $data = '';

        foreach ($fields as $name => $content) {
            $data .= "--" . $delimiter . "\r\n"
                . 'Content-Disposition: form-data; charset="utf-8"; name="' . $name . "\"\r\n\r\n"
                . $content . "\r\n";
        }

//modify it
        foreach ($files as $name => $content) {
            $data .= "--" . $delimiter . "\r\n"
                . 'Content-Disposition: form-data; charset="utf-8"; name="' . $name . '"; filename="' . $content['fileName'] . '"' . "\r\n\r\n"
                . $content['fileContent'] . "\r\n";
        }

        $data .= "--" . $delimiter . "--\r\n";

        curl_setopt_array($ch, [
            CURLOPT_POST => TRUE,
            CURLOPT_HTTPHEADER => [
                'Content-Type: multipart/form-data; charset="utf-8"; boundary=' . $delimiter,
                //'Content-type: application/json',
                'Content-Length: ' . strlen($data)
            ],
            CURLOPT_POSTFIELDS => $data
        ]);

        curl_setopt($ch, CURLOPT_HEADER, false);

        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_ENCODING, "");

        $response = curl_exec($ch);
        $err = curl_error($ch);

        curl_close($ch);

        $csv = explode(chr(10), $response);

        $header = explode(';', $csv[0]);




        $ex = explode(PHP_EOL, $response);

        $i = 0;

        $arrayResult = array();

        foreach ($ex as $line) {

            if ($i > 0) {

                $data = str_getcsv($line, ";");

                if (count($data) == count($header)) {

                    $arr = array_combine($header, $data);

                    $arrayResult[$i - 1] = $arr;
                }
            }

            $i++;
        }


        if ($err) {
            echo "cURL Error #:" . $err;
        } else {

            return json_encode($arrayResult);

        }
    }
}