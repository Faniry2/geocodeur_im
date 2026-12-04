<?php


namespace App\Repository;


use App\Entity\GeocodeurBatch;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @method GeocodeurBatch|null find($id, $lockMode = null, $lockVersion = null)
 * @method GeocodeurBatch|null findOneBy(array $criteria, array $orderBy = null)
 * @method GeocodeurBatch[]    findAll()
 * @method GeocodeurBatch[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */

class GeocodeurBatchRepository extends \Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository
{

    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, GeocodeurBatch::class);
    }



    public function insertBatch($fileName,$mail , $FlagAgreg)
    {
        $geocBatch = new GeocodeurBatch();
        $geocBatch->setChoice($FlagAgreg);
        $geocBatch->setGeoc(false);
        $geocBatch->setMail($mail);
        $geocBatch->setRandomid($fileName);
        $entityManager = $this->getEntityManager();
        $entityManager->persist($geocBatch);
        $entityManager->flush();
    }



    public function setNbLignes($suffixe, $nbLignes)
    {
        $geocBatch = $this->findBy(['randomid' => $suffixe]);
        $geocBatch[0]->setNblignes($nbLignes);
        $entityManager = $this->getEntityManager();
        $entityManager->persist($geocBatch[0]);
        $entityManager->flush();
    }


    public function setUuid($suffixe, $uuid)
    {
        $geocBatch = $this->findBy(['randomid' => $suffixe]);


        $geocBatch[0]->setUuid($uuid);
        $entityManager = $this->getEntityManager();
        $entityManager->persist($geocBatch[0]);
        $entityManager->flush();
    }



    public function getdataToGeocBatch()
    {
        $query = "SELECT * FROM public.geocodeur_batch WHERE geoc IS NOT TRUE ";
//        $query = "SELECT * FROM public.geocodeur_batch WHERE id =190";

        $entityManager = $this->getEntityManager();
        $statement = $entityManager->getConnection()->prepare($query);

        $statement->execute();

        return $statement->fetchAllAssociative();
    }




    public function getdataToGeocBatchEnded()
    {
        $query = "SELECT * FROM public.geocodeur_batch WHERE geoc IS  TRUE AND debut IS  TRUE AND fin IS TRUE AND envoimail IS NOT TRUE";

        $entityManager = $this->getEntityManager();
        $statement = $entityManager->getConnection()->prepare($query);

        $statement->execute();

        return $statement->fetchAllAssociative();
    }



    public function setDebut($suffixe)
    {
        $geocBatch = $this->findBy(['randomid' => $suffixe]);
        $geocBatch[0]->setDebut(true);
        $entityManager = $this->getEntityManager();
        $entityManager->persist($geocBatch[0]);
        $entityManager->flush();
    }


    public function setFin($suffixe)
    {
        $geocBatch = $this->findBy(['randomid' => $suffixe]);
        $geocBatch[0]->setFin(true);
        $entityManager = $this->getEntityManager();
        $entityManager->persist($geocBatch[0]);
        $entityManager->flush();
    }



    public function getDebut($suffixe)
    {
        $geocBatch = $this->findBy(['randomid' => $suffixe]);
        $debut =  $geocBatch[0]->getDebut();
        return $debut;
    }



    public function getFin($suffixe)
    {
        $geocBatch = $this->findBy(['randomid' => $suffixe]);
        $debut =  $geocBatch[0]->getFin();
        return $debut;
    }




    public function rechercheDecomIris($suffixe)
    {
        $query = "select * from public.bdf_poi_recherche_dcomiris_geocodeur('".$suffixe."');";
        $entityManager = $this->getEntityManager();
        $statement = $entityManager->getConnection()->prepare($query);

        $statement->execute();
    }


    public function rechercheChampAdmin($suffixe)
    {
        $query = "select * from public.bdf_poi_geocodeur_champs_admin('".$suffixe."');";
        $entityManager = $this->getEntityManager();
        $statement = $entityManager->getConnection()->prepare($query);

        $statement->execute();
    }


    public function procAgreg($suffixe){

        $query ="select * from bdf_poi_geocodeur_agregation('".$suffixe."');";
//dd($query);
        $entityManager = $this->getEntityManager();
        $statement = $entityManager->getConnection()->prepare($query);

        $statement->execute();


    }

    public function deteteTableTmp($suffixe)
    {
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


}