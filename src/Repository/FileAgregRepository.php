<?php

namespace App\Repository;

use App\Entity\FileAgreg;
use App\Util\UtilAgreg;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\DBAL\DBALException;
use Doctrine\DBAL\Driver\PDOException;
use Doctrine\DBAL\Exception;
use Doctrine\ORM\ORMException;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @method FileAgreg|null find($id, $lockMode = null, $lockVersion = null)
 * @method FileAgreg|null findOneBy(array $criteria, array $orderBy = null)
 * @method FileAgreg[]    findAll()
 * @method FileAgreg[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class FileAgregRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, FileAgreg::class);
    }

    // /**
    //  * @return FileAgreg[] Returns an array of FileAgreg objects
    //  */
    /*
    public function findByExampleField($value)
    {
        return $this->createQueryBuilder('f')
            ->andWhere('f.exampleField = :val')
            ->setParameter('val', $value)
            ->orderBy('f.id', 'ASC')
            ->setMaxResults(10)
            ->getQuery()
            ->getResult()
        ;
    }
    */

    /*
    public function findOneBySomeField($value): ?FileAgreg
    {
        return $this->createQueryBuilder('f')
            ->andWhere('f.exampleField = :val')
            ->setParameter('val', $value)
            ->getQuery()
            ->getOneOrNullResult()
        ;
    }
    */

    public function createTableTempConfig($suffix)
    {

        $query ="CREATE TABLE IF NOT EXISTS w.config_base". $suffix ." (id serial PRIMARY KEY, champ character varying(50))" ;

        $entityManager = $this->getEntityManager();
        $statement = $entityManager->getConnection()->prepare($query);
        $statement->execute();
    }

    public function insertTableConfig($suffix, $champ)
    {
        $query ="INSERT INTO  w.config_base". $suffix ." (champ ) VALUES (:champ)";

        $entityManager = $this->getEntityManager();
        $statement = $entityManager->getConnection()->prepare($query);
        $statement->bindParam('champ', $champ);
        $statement->execute();
    }


    public function getCountGeoc($suffix)
    {
        $query = "SELECT COUNT(gid) FROM w.tmp_geoc_base".$suffix;
        $entityManager = $this->getEntityManager();
        $statement = $entityManager->getConnection()->prepare($query);

        $statement->execute();
        return $statement->fetchAllAssociative();
    }


    public function createTableTempGeoc($suffix, $aEnete, $champTable) {

        $sEntete = "";
        $sQueryDebut = "CREATE TABLE IF NOT EXISTS w.tmp_geoc_base".$suffix." ( ";


        $sQueryFin = " gid serial primary key ,
        latitude real,
        longitude real,
        result_score real,
        result_type character varying(15) ,
        result_id character varying(100) ,
        result_housenumber character varying(100) ,
        result_street character varying(255) ,
        result_postcode character(5) ,
        result_city character varying(100) ,
        result_context character varying(255) ,
        result_citycode character(5) ,
	    result_adresse character varying(255) ,
        dcomiris character(9) ,
        depcom character varying(5),
        nom_iris character varying(255) ,
        nom_commune character varying(255) ,
        code_departement character varying(3) ,
        nom_departement character varying(255) ,
	    code_region character varying(255) ,
	    nom_region character varying(255),
        idinspire character(30),
        geoc boolean)";

        $sQuery = $sQueryDebut  . $champTable.$sQueryFin;
        //echo $sQuery . "<br>";
        $entityManager = $this->getEntityManager();
        $statement = $entityManager->getConnection()->prepare($sQuery);

        $statement->execute();

        $this->createIndex($suffix);
    }


    public function createIndex($randomid) {

        $sQuery = 'CREATE INDEX IF NOT EXISTS  "WDIDX_' . $randomid . '_gid"
        ON w.tmp_geoc_base' . $randomid . ' USING btree
        (gid)
        TABLESPACE pg_default;';
        $entityManager = $this->getEntityManager();
        $statement = $entityManager->getConnection()->prepare($sQuery);

        $statement->execute();

        $sQuery2 = 'CREATE INDEX IF NOT EXISTS  "WDIDX_' . $randomid . '_geoc"
        ON w.tmp_geoc_base' . $randomid . ' USING btree
        (geoc)
        TABLESPACE pg_default;';
        $entityManager = $this->getEntityManager();
        $statement = $entityManager->getConnection()->prepare($sQuery2);

        $statement->execute();
    }


    public function removeEmptyLines($adresseFile)
    {
        $sQuery = "SELECT public.bdf_perl_supprimer_ligne_vide('".$adresseFile."' );";

        //dd($sQuery);
        $entityManager = $this->getEntityManager();
        $statement = $entityManager->getConnection()->prepare($sQuery);
        $statement->execute();
    }


    public function copyFileToTable($randomid, $adresseFile, $separateur, $aEnete) {


        $sEntete = "";

        for ($i = 0; $i < count($aEnete); $i++) {
            $sEntete .= trim(preg_replace('/[^A-Za-z0-9\-]/', '', $aEnete[$i])) .'_'. ",";
        }

        $sEntete = substr($sEntete, 0, strlen($sEntete)-1 );

//        $adresseFile = "E:\\home\\geocodeur_files\\export\\1b2de96d0276ee5c2e2f8a097202be5d.csv";


        $sQuery = "COPY w.tmp_geoc_base$randomid (".$sEntete.")
        FROM '$adresseFile'
        WITH DELIMITER AS '$separateur' NULL  AS  '' csv header ;";

//        $sQuery = "COPY w.tmp_geoc_base$randomid (".$sEntete.")
//        FROM '$adresseFile'
//        WITH DELIMITER AS '$separateur'  ;";
//        echo $sQuery . '<br>';
//        dd();
        $entityManager = $this->getEntityManager();


        //try {
        $statement = $entityManager->getConnection()->prepare($sQuery);
        $statement->execute();

//        } catch (ORMException $e) {
//            return sprintf('ORMException [%i]: %s', $e->getCode(), $e->getMessage());
//        } catch (Exception $e) {
//            return sprintf('Exception [%i]: %s', $e->getCode(), $e->getMessage());
//        }



    }

    public function getDataToGeocode($suffix)
    {
        $sQuery = "SELECT * FROM w.tmp_geoc_base". $suffix ." WHERE geoc IS NULL OR geoc IS FALSE ORDER BY gid LIMIT 5000";
//        $sQuery = "SELECT adresse_, gid FROM w.tmp_geoc_base". $suffix ." WHERE id=184";
        $entityManager = $this->getEntityManager();
        $statement = $entityManager->getConnection()->prepare($sQuery);

        $statement->executeQuery();
        return $statement->fetchAllAssociative();
    }


    public function getColumsTableTemp($suffix)
    {
//        $sQuery = "select *
//        from w.tmp_geoc_base". $suffix ."
//        where false;";

        $sQuery = "SELECT
    column_name 
FROM
    information_schema.columns
WHERE
    table_name = 'tmp_geoc_base". $suffix ."';";

        $entityManager = $this->getEntityManager();
        $statement = $entityManager->getConnection()->prepare($sQuery);

        $statement->executeQuery();
        return $statement->fetchAllAssociative();
    }

    public function getDataForMap($suffix)
    {

        $sQuery = "SELECT * FROM w.tmp_geoc_base". $suffix ."  ";
        $entityManager = $this->getEntityManager();
        $statement = $entityManager->getConnection()->prepare($sQuery);

        $statement->executeQuery();
        return $statement->fetchAllAssociative();
    }


    public function flagGeoc($gid, $suffix)
    {
        $sQuery = "UPDATE w.tmp_geoc_base". $suffix ." SET geoc = TRUE WHERE gid=:gid";
        $entityManager = $this->getEntityManager();
        $statement = $entityManager->getConnection()->prepare($sQuery);
        $statement->bindParam('gid', $gid);
        $statement->execute();
    }


    public function comirisable($Depcom)
    {
        $sQuery = "SELECT comirisables
        FROM corresp.dico_commune_ref2019
        WHERE depcom =:depcom
        LIMIT 1;";

        $entityManager = $this->getEntityManager();
        $statement = $entityManager->getConnection()->prepare($sQuery);
        $statement->bindParam('depcom', $Depcom);
        $statement->execute();

        return $statement->fetchAllAssociative();
    }

    public function attributionDecom($sLatitude, $sLongitude)
    {
        $query = "SELECT dcomiris
            FROM geo.iris_geo
            WHERE ST_intersects(ST_Transform(ST_SetSRID(ST_MakePoint(:longitude,:latitude),4326),3857), iris_geo.the_geom_3857)
            LIMIT 1;";

        $entityManager = $this->getEntityManager();
        $statement = $entityManager->getConnection()->prepare($query);

        $statement->bindParam('longitude', $sLongitude);
        $statement->bindParam('latitude', $sLatitude);
        $statement->execute();

        return $statement->fetchAllAssociative();
    }


    public function majCoordCentoid($depcom)
    {
        $query = "SELECT 
            ST_X(ST_Centroid(ST_Transform(ST_SetSRID(commune_geo.the_geom_3857,3857),4326))),
            ST_Y(ST_Centroid(ST_Transform(ST_SetSRID(commune_geo.the_geom_3857,3857),4326)))
            FROM geo.commune_geo
            WHERE depcom =:depcom
            LIMIT 1;";

        $entityManager = $this->getEntityManager();
        $statement = $entityManager->getConnection()->prepare($query);
        $statement->bindParam('depcom', $depcom);

        $statement->execute();

        return $statement->fetchAllAssociative();
    }

    public function getAdminDecomIris($Dcomiris)
    {
        $query = "SELECT nom_iris, nom_com, dep, nom_dep, reg, nom_reg
            FROM geo.iris_geo
            WHERE dcomiris =:dcomiris
            LIMIT 1;";


        $entityManager = $this->getEntityManager();
        $statement = $entityManager->getConnection()->prepare($query);
        $statement->bindParam('dcomiris', $Dcomiris);
        $statement->execute();

        return $statement->fetchAllAssociative();

    }





    public function getAdminCommuneGeo($Depcom)
    {
        $query = "SELECT nom_com, dep, nom_dep, reg, nom_reg
                FROM geo.commune_geo
                WHERE depcom =:depcom
                LIMIT 1;";

        $entityManager = $this->getEntityManager();
        $statement = $entityManager->getConnection()->prepare($query);
        $statement->bindParam('depcom', $Depcom);
        $statement->execute();

        return $statement->fetchAllAssociative();

    }



    public function createAgregComTableTemp($suffixe) {

        //echo "*********************createAgregTableTemp $suffixe**************************\n";

        // $query = "CREATE TABLE IF NOT EXISTS w.base" . $suffixe . " (id serial PRIMARY KEY, dcomiris character varying(9), depcom character varying(5));";
        $query = "CREATE TABLE IF NOT EXISTS w.agreg_com" . $suffixe . " (
        id serial PRIMARY KEY,        
        depcom character(5),       
        nom_commune character varying(255) ,
        code_departement character varying(3) ,
        nom_departement character varying(255) ,
	    code_region character(2) ,
	    nom_region character varying(255),
	    nombre INTEGER
        );";
        //echo $query;

        $entityManager = $this->getEntityManager();
        $statement = $entityManager->getConnection()->prepare($query);
        $statement->execute();
    }


    public function createAgregIrisTableTemp($suffixe) {

        //echo "*********************createAgregTableTemp $suffixe**************************\n";

        // $query = "CREATE TABLE IF NOT EXISTS w.base" . $suffixe . " (id serial PRIMARY KEY, dcomiris character varying(9), depcom character varying(5));";
        $query = "CREATE TABLE IF NOT EXISTS w.agreg_iris" . $suffixe . " (
        id serial PRIMARY KEY, 
        dcomiris character(9), 
        nom_iris character varying(255) ,
        depcom character(5),       
        nom_commune character varying(255) ,
        code_departement character varying(3) ,
        nom_departement character varying(255) ,
	    code_region character(2) ,
	    nom_region character varying(255),
	    nombre INTEGER
        );";
        //echo $query;

        $entityManager = $this->getEntityManager();
        $statement = $entityManager->getConnection()->prepare($query);
        $statement->execute();
    }

    // Juju - Agreg
    public function createAgregCarTableTemp($suffixe) {

        //echo "*********************createAgregTableTemp $suffixe**************************\n";

        // $query = "CREATE TABLE IF NOT EXISTS w.base" . $suffixe . " (id serial PRIMARY KEY, dcomiris character varying(9), depcom character varying(5));";
        $query = "CREATE TABLE IF NOT EXISTS w.agreg_car" . $suffixe . " (
        id serial PRIMARY KEY, 
        idinspire character(30),
        depcom character(5),       
        nom_commune character varying(255) ,
        code_departement character varying(3) ,
        nom_departement character varying(255) ,
	    code_region character(2) ,
	    nom_region character varying(255),
	    nombre INTEGER
        );";
        //echo $query;

        $entityManager = $this->getEntityManager();
        $statement = $entityManager->getConnection()->prepare($query);
        $statement->execute();
    }


    public function updateBanoTableTemp($randomid, $id, $sLatitude, $sLongitude, $sResultType, $sResultId
        , $sResultHouseNumber, $sResultStreet, $sResultPostCode, $sResultCity, $sResultContext, $sResultCityCode, $sResultScore, $sAdresse) {

        $sQuery = "UPDATE w.tmp_geoc_base$randomid
	SET  latitude=:latitude, longitude=:longitude,
        result_score=:result_score, result_type=:result_type, result_id=:result_id, 
        result_housenumber=:result_housenumber,result_street=:result_street, 
        result_postcode=:result_postcode, result_city=:result_city, result_context=:result_context, 
        result_citycode=:result_citycode, result_adresse=:result_adresse, geoc=:geoc
	WHERE gid=:gid;";
        $entityManager = $this->getEntityManager();
        $statement = $entityManager->getConnection()->prepare($sQuery);

        $statement->bindValue(':latitude', $sLatitude);
        $statement->bindValue(':longitude', $sLongitude);
        $statement->bindValue(':result_type', $sResultType);
        $statement->bindValue(':result_id', $sResultId);
        $statement->bindValue(':result_housenumber', $sResultHouseNumber);
        $statement->bindValue(':result_street', $sResultStreet);
        $statement->bindValue(':result_postcode', $sResultPostCode);
        $statement->bindValue(':result_city', $sResultCity);
        $statement->bindValue(':result_context', $sResultContext);
        $statement->bindValue(':result_citycode', $sResultCityCode);
        $statement->bindValue(':result_score', $sResultScore);
        $statement->bindValue(':result_adresse', $sAdresse);
        $statement->bindValue(':geoc', 'TRUE');
        $statement->bindValue(':gid', $id);

        $statement->execute();
    }



    public function getConfigTable($suffix)
    {
        $query = "SELECT * FROM w.config_base".$suffix;
        $entityManager = $this->getEntityManager();
        $statement = $entityManager->getConnection()->prepare($query);
        $statement->execute();
        return $statement->fetchAllAssociative();
    }


    public function getSumIris($champ, $suffix)
    {
        $query = "select sum(".$champ."), nom_iris FROM w.tmp_geoc_base".$suffix." 
        WHERE nom_iris IS NOT NULL AND nom_iris!='' GROUP BY nom_iris";
        $entityManager = $this->getEntityManager();
        $statement = $entityManager->getConnection()->prepare($query);
        $statement->execute();
        return $statement->fetchAllAssociative();
    }


    public function updateAgregSum($champ, $suffix, $value, $nomIris)
    {
        $query = "UPDATE w.tmp_geoc_base".$suffix."  SET ".$champ."_base = :value WHERE nom_iris =:nom_iris";
        $entityManager = $this->getEntityManager();
        $statement = $entityManager->getConnection()->prepare($query);
        $statement->bindParam('value', $value);
        $statement->bindParam('nom_iris', $nomIris);
        $statement->execute();
        return $statement->fetchAllAssociative();
    }


    public function copyResult($suffix, $aEnete)
    {

        $sEntete ="";

        for ($i = 0; $i < count($aEnete); $i++) {
            $sEntete .= trim(preg_replace('/[^A-Za-z0-9\-]/', '', $aEnete[$i])) .'_'. ",";
            //$sEntete .= trim($aEnete[$i]) .'_'. ",";
        }

//        dd($sEntete);
        $query = "copy w.tmp_geoc_base".$suffix." (".$sEntete." gid , latitude, longitude ,result_type ,result_id ,result_housenumber ,result_street,result_postcode,result_city,result_context ,result_citycode ,result_score ,result_adresse, dcomiris, idinspire)
        to 'E:\\home\\geocodeur_files\\export\\Geocodage_".UtilAgreg::searchUnderscoreSuffixe($suffix).".csv' delimiter E'\t' csv header;";


        $entityManager = $this->getEntityManager();
        $statement = $entityManager->getConnection()->prepare($query);
        $statement->execute();
//        dd($query);
        return "Geocodage_".UtilAgreg::searchUnderscoreSuffixe($suffix).".csv";

    }

    public function AgregationIRIS($suffixe) {

        $query = "SELECT dcomiris, nom_iris,
                  depcom, nom_commune,
                  code_departement, nom_departement,
                   code_region, nom_region, 
                nombre FROM w.agreg_iris" . $suffixe . "
                  GROUP BY agreg_iris" . $suffixe . ".dcomiris, nom_iris, depcom, nom_commune, code_departement, nom_departement, code_region, nom_region , nombre
                  ORDER BY agreg_iris" . $suffixe . ".dcomiris;";
//echo $query;
        $entityManager = $this->getEntityManager();
        $statement = $entityManager->getConnection()->prepare($query);
        $statement->execute();
        $resultAgregationIRIS = $statement->fetchAllAssociative();

        $File = $_ENV['DIR_FILE'] ."AgregationIRIS". $suffixe;
        $fp = fopen($File . ".csv", 'a+');
        if ($fp) {


            fwrite($fp, 'dcomiris' . ";" .
                'nom_iris' . ";" .
                'depcom' . ";" .
                'nom_commune' . ";" .
                'code_departement' . ";" .
                'nom_departement' . ";" .
                'code_region' . ";" .
                'nom_region' . ";" .
                'nombre' .
                "\n");

            for ($i = 0; $i < count($resultAgregationIRIS); $i++) {

                $Dcomiris = $resultAgregationIRIS[$i]['dcomiris'];
                $NomIris = $resultAgregationIRIS[$i]['nom_iris'];
                $Depcom = $resultAgregationIRIS[$i]['depcom'];
                $NomCom = $resultAgregationIRIS[$i]['nom_commune'];
                $CodeDep = $resultAgregationIRIS[$i]['code_departement'];
                $NomDep = $resultAgregationIRIS[$i]['nom_departement'];
                $CodeReg = $resultAgregationIRIS[$i]['code_region'];
                $NomReg = $resultAgregationIRIS[$i]['nom_region'];
                $Nombre = $resultAgregationIRIS[$i]['nombre'];

                fwrite($fp, $Dcomiris . ";" .
                    $NomIris . ";" .
                    $Depcom . ";" .
                    $NomCom . ";" .
                    $CodeDep . ";" .
                    $NomDep . ";" .
                    $CodeReg . ";" .
                    $NomReg . ";" .
                    $Nombre .
                    "\n");
            }
        }
        $replace = str_replace("*", "", file_get_contents($File . ".csv"));
        file_put_contents($File . ".csv", $replace);
    }


    public function AgregationCOM($suffixe) {

        $query = "SELECT depcom, nom_commune,
                  code_departement, nom_departement,
                  code_region, nom_region,        
                  nombre FROM w.agreg_com" . $suffixe . "
                  GROUP BY agreg_com" . $suffixe . ".depcom, nom_commune, code_departement, nom_departement, code_region, nom_region , nombre
                  ORDER BY agreg_com" . $suffixe . ".depcom;";
//echo $query;
        $entityManager = $this->getEntityManager();
        $statement = $entityManager->getConnection()->prepare($query);
        $statement->execute();
        $resultAgregationCOM = $statement->fetchAllAssociative();

        $File = $_ENV['DIR_FILE'] ."AgregationCOM". $suffixe;
        $fp = fopen($File . ".csv", 'a+');
        if ($fp) {


            fwrite($fp, 'depcom' . ";" .
                'nom_commune' . ";" .
                'code_departement' . ";" .
                'nom_departement' . ";" .
                'code_region' . ";" .
                'nom_region' . ";" .
                'nombre' .
                "\n");

            for ($i = 0; $i < count($resultAgregationCOM); $i++) {

                $Depcom = $resultAgregationCOM[$i]['depcom'];
                $NomCom = $resultAgregationCOM[$i]['nom_commune'];
                $CodeDep = $resultAgregationCOM[$i]['code_departement'];
                $NomDep = $resultAgregationCOM[$i]['nom_departement'];
                $CodeReg = $resultAgregationCOM[$i]['code_region'];
                $NomReg = $resultAgregationCOM[$i]['nom_region'];
                $Nombre = $resultAgregationCOM[$i]['nombre'];

                fwrite($fp, $Depcom . ";" .
                    $NomCom . ";" .
                    $CodeDep . ";" .
                    $NomDep . ";" .
                    $CodeReg . ";" .
                    $NomReg . ";" .
                    $Nombre .
                    "\n");
            }
        }
        $replace = str_replace("*", "", file_get_contents($File . ".csv"));
        file_put_contents($File . ".csv", $replace);
    }





    // Juju - Agreg
    public function AgregationCAR($suffixe) {

        $query = "SELECT idinspire,
                  depcom, nom_commune,
                  code_departement, nom_departement,
                  code_region, nom_region, 
                  nombre FROM w.agreg_car" . $suffixe . "
                  GROUP BY agreg_car" . $suffixe . ".idinspire, depcom, nom_commune, code_departement, nom_departement, code_region, nom_region , nombre
                  ORDER BY agreg_car" . $suffixe . ".idinspire;";
//echo $query;
        $entityManager = $this->getEntityManager();
        $statement = $entityManager->getConnection()->prepare($query);
        $statement->execute();
        $resultAgregationCAR = $statement->fetchAllAssociative();

        $File = $_ENV['DIR_FILE'] ."AgregationCAR". $suffixe;
        $fp = fopen($File . ".csv", 'a+');
        if ($fp) {


            fwrite($fp, 'idinspire' . ";" .
                'depcom' . ";" .
                'nom_commune' . ";" .
                'code_departement' . ";" .
                'nom_departement' . ";" .
                'code_region' . ";" .
                'nom_region' . ";" .
                'nombre' .
                "\n");

            for ($i = 0; $i < count($resultAgregationCAR); $i++) {

                $Idinspire = $resultAgregationCAR[$i]['idinspire'];
                $Depcom = $resultAgregationCAR[$i]['depcom'];
                $NomCom = $resultAgregationCAR[$i]['nom_commune'];
                $CodeDep = $resultAgregationCAR[$i]['code_departement'];
                $NomDep = $resultAgregationCAR[$i]['nom_departement'];
                $CodeReg = $resultAgregationCAR[$i]['code_region'];
                $NomReg = $resultAgregationCAR[$i]['nom_region'];
                $Nombre = $resultAgregationCAR[$i]['nombre'];

                fwrite($fp, $Idinspire . ";" .
                    $Depcom . ";" .
                    $NomCom . ";" .
                    $CodeDep . ";" .
                    $NomDep . ";" .
                    $CodeReg . ";" .
                    $NomReg . ";" .
                    $Nombre .
                    "\n");
            }
        }
        $replace = str_replace("*", "", file_get_contents($File . ".csv"));
        file_put_contents($File . ".csv", $replace);
    }






    public function deleteTableTemp($suffixe) {

        /*$query = "DROP TABLE IF EXISTS w.agreg" . $suffixe;
        $entityManager = $this->getEntityManager();
        $statement = $entityManager->getConnection()->prepare($query);
        $statement->execute();*/

        /*$query = "DROP TABLE IF EXISTS w.agreg" . $suffixe . ".depcom";
        $entityManager = $this->getEntityManager();
        $statement = $entityManager->getConnection()->prepare($query);
        $statement->execute();
        $query = "DROP TABLE IF EXISTS w.agreg" . $suffixe . ".dcomiris";
        $entityManager = $this->getEntityManager();
        $statement = $entityManager->getConnection()->prepare($query);
        $statement->execute();*/
        $this->dropTableConfig($suffixe);
        $this->dropTableTmpGeoc($suffixe);
        $this->deleteTableTempAgreg($suffixe);
    }

    public function dropTableConfig($suffix)
    {
        $query = "DROP TABLE IF EXISTS w.config_base".$suffix;
        $entityManager = $this->getEntityManager();
        $statement = $entityManager->getConnection()->prepare($query);
        $statement->execute();
    }

    public function dropTableTmpGeoc($suffix)
    {
        $query = "DROP TABLE IF EXISTS w.tmp_geoc_base".$suffix;
        $entityManager = $this->getEntityManager();
        $statement = $entityManager->getConnection()->prepare($query);
        $statement->execute();
    }

    public function deleteTableTempAgreg($suffixe)
    {
        $query = "DROP TABLE IF EXISTS w.agreg_com" . $suffixe;
        $entityManager = $this->getEntityManager();
        $statement = $entityManager->getConnection()->prepare($query);
        $statement->execute();

        $query = "DROP TABLE IF EXISTS w.agreg_iris" . $suffixe;
        $entityManager = $this->getEntityManager();
        $statement = $entityManager->getConnection()->prepare($query);
        $statement->execute();

        $query = "DROP TABLE IF EXISTS w.agreg_car" . $suffixe;
        $entityManager = $this->getEntityManager();
        $statement = $entityManager->getConnection()->prepare($query);
        $statement->execute();
    }




    public function getCountTotal($suffixe)
    {
        $query = "SELECT count(gid) FROM w.tmp_geoc_base".$suffixe;
        $entityManager = $this->getEntityManager();
        $statement = $entityManager->getConnection()->prepare($query);
        $statement->execute();

        return $statement->fetchAllAssociative();
    }



    public function getCountTotalGeoc($suffixe)
    {
        $query = "SELECT count(gid) FROM w.tmp_geoc_base".$suffixe." WHERE geoc IS TRUE";
        $entityManager = $this->getEntityManager();
        $statement = $entityManager->getConnection()->prepare($query);
        $statement->execute();

        return $statement->fetchAllAssociative();
    }



    public function getAllBatchToGeoc()
    {

    }
}
