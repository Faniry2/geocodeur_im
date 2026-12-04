<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;



/**
 * GeocodeurBatch
 *
 * @ORM\Table(name="geocodeur_batch")
 * @ORM\Entity
 */
class GeocodeurBatch
{
    /**
     * @var int
     *
     * @ORM\Column(name="id", type="integer", nullable=false)
     * @ORM\Id
     * @ORM\GeneratedValue(strategy="SEQUENCE")
     * @ORM\SequenceGenerator(sequenceName="geocodeur_batch_id_seq", allocationSize=1, initialValue=1)
     */
    private $id;

    /**
     * @var string|null
     *
     * @ORM\Column(name="randomid", type="string", length=50, nullable=true)
     */
    private $randomid;


    /**
     * @var string|null
     *
     * @ORM\Column(name="uuid", type="string", length=50, nullable=true)
     */
    private $uuid;

    /**
     * @var string|null
     *
     * @ORM\Column(name="mail", type="string", length=100, nullable=true)
     */
    private $mail;

    /**
     * @var string|null
     *
     * @ORM\Column(name="choice", type="string", length=10, nullable=true)
     */
    private $choice;

    /**
     * @var bool|null
     *
     * @ORM\Column(name="geoc", type="boolean", nullable=true)
     */
    private $geoc;

    /**
     * @var int|null
     *
     * @ORM\Column(name="nblignes", type="integer", nullable=true)
     */
    private $nblignes;

    /**
     * @var int|null
     *
     * @ORM\Column(name="nblignestraitees", type="integer", nullable=true)
     */
    private $nblignestraitees;

    /**
     * @var bool|null
     *
     * @ORM\Column(name="debut", type="boolean", nullable=true)
     */
    private $debut;

    /**
     * @var bool|null
     *
     * @ORM\Column(name="fin", type="boolean", nullable=true)
     */
    private $fin;

    /**
     * @var bool|null
     *
     * @ORM\Column(name="envoimail", type="boolean", nullable=true)
     */
    private $envoimail;

    /**
     * @return int
     */
    public function getId(): int
    {
        return $this->id;
    }

    /**
     * @param int $id
     */
    public function setId(int $id): void
    {
        $this->id = $id;
    }

    /**
     * @return string|null
     */
    public function getRandomid(): ?string
    {
        return $this->randomid;
    }

    /**
     * @param string|null $randomid
     */
    public function setRandomid(?string $randomid): void
    {
        $this->randomid = $randomid;
    }

    /**
     * @return string|null
     */
    public function getMail(): ?string
    {
        return $this->mail;
    }

    /**
     * @param string|null $mail
     */
    public function setMail(?string $mail): void
    {
        $this->mail = $mail;
    }

    /**
     * @return string|null
     */
    public function getChoice(): ?string
    {
        return $this->choice;
    }

    /**
     * @param string|null $choice
     */
    public function setChoice(?string $choice): void
    {
        $this->choice = $choice;
    }

    /**
     * @return bool|null
     */
    public function getGeoc(): ?bool
    {
        return $this->geoc;
    }

    /**
     * @param bool|null $geoc
     */
    public function setGeoc(?bool $geoc): void
    {
        $this->geoc = $geoc;
    }

    /**
     * @return int|null
     */
    public function getNblignes(): ?int
    {
        return $this->nblignes;
    }

    /**
     * @param int|null $nblignes
     */
    public function setNblignes(?int $nblignes): void
    {
        $this->nblignes = $nblignes;
    }

    /**
     * @return int|null
     */
    public function getNblignestraitees(): ?int
    {
        return $this->nblignestraitees;
    }

    /**
     * @param int|null $nblignestraitees
     */
    public function setNblignestraitees(?int $nblignestraitees): void
    {
        $this->nblignestraitees = $nblignestraitees;
    }

    /**
     * @return bool|null
     */
    public function getDebut(): ?bool
    {
        return $this->debut;
    }

    /**
     * @param bool|null $debut
     */
    public function setDebut(?bool $debut): void
    {
        $this->debut = $debut;
    }

    /**
     * @return bool|null
     */
    public function getFin(): ?bool
    {
        return $this->fin;
    }

    /**
     * @param bool|null $fin
     */
    public function setFin(?bool $fin): void
    {
        $this->fin = $fin;
    }

    /**
     * @return bool|null
     */
    public function getEnvoimail(): ?bool
    {
        return $this->envoimail;
    }

    /**
     * @param bool|null $envoimail
     */
    public function setEnvoimail(?bool $envoimail): void
    {
        $this->envoimail = $envoimail;
    }

    /**
     * @return string|null
     */
    public function getUuid(): ?string
    {
        return $this->uuid;
    }

    /**
     * @param string|null $uuid
     */
    public function setUuid(?string $uuid): void
    {
        $this->uuid = $uuid;
    }



}
