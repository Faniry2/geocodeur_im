<?php


namespace App\Controller;


use http\Env\Response;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;
use Symfony\Component\Mime\Message;

class MailerController extends \Symfony\Bundle\FrameworkBundle\Controller\AbstractController
{
    private $mailer;
    public function __construct(MailerInterface  $mailer)
    {
        $this->mailer = $mailer;
    }


    public function sendEmail( string $email): \Symfony\Component\HttpFoundation\Response
    {
        $email = (new TemplatedEmail())
            ->from(new Address('geocodeur@infostat-marketing.com', 'Géocodeur IM'))
            ->to($email)
            ->subject('Téléchargement de votre fichier')
            //->text('Sending emails is fun again!')
            ->html('<p>Bonjour<br>Votre fichier a bien été téléchargé.<br>Vous recevrez un email lorsque celui-ci sera géocodé avec un lien de téléchargement.
            <br><br>L\'équipe Géocodeur IM            
        </br></p>');

        $this->mailer->send($email);

        return new \Symfony\Component\HttpFoundation\Response('<body></body>');
    }




    public function sendEmailFin( string $email, $lien): \Symfony\Component\HttpFoundation\Response
    {
//dd($_ENV['ADR_MAIL'].'export/'.$lien);
        $email = (new TemplatedEmail())
            ->from(new Address('geocodeur@infostat-marketing.com', 'Géocodeur IM'))
            ->to($email)
            ->subject('Fin de traitement de votre fichier')
            //->text('Sending emails is fun again!')
            ->html('<p>Bonjour<br>Votre fichier a bien été géocodé.<br>Ci-dessous le lien de téléchargement.<br>
            <a href="'.$_ENV['ADR_MAIL'].'export/'.$lien.'" >Lien de téléchargement</a> 
            
            <br><br>L\'équipe Géocodeur IM            
        </br></p>');

        $this->mailer->send($email);

        return new \Symfony\Component\HttpFoundation\Response('<body></body>');
    }
}