<?php
// Projet TraceGPS
// Fichier : modele/Utilisateur.php
// Rôle : la classe Utilisateur représente les utilisateurs de l'application
// Dernière mise à jour : 9/7/2021 par dP

include_once ('Outils.php');

class Utilisateur
{
    // -------------------------------------
// --- Attributs privés de la classe ---
// -------------------------------------

private $id; // identifiant de l'utilisateur (numéro automatique dans la BDD)
private $pseudo; // pseudo de l'utilisateur
private $mdp; // mot de passe de l'utilisateur (haché avec bcrypt)
private $adrMail; // adresse mail de l'utilisateur
private $numTel; // numéro de téléphone de l'utilisateur
private $niveau; // niveau d'accès : 1 = utilisateur (pratiquant ou proche) 2 = administrateur
private $dateCreation; // date de création du compte
private $nbTraces; // nombre de traces stockées actuellement
private $dateDerniereTrace; // date de début de la dernière trace


// --------------------
// --- Constructeur ---
// --------------------

public function __construct($unId, $unPseudo, $unMdp, $uneAdrMail, $unNumTel, $unNiveau, 
$uneDateCreation, $unNbTraces, $uneDateDerniereTrace)
{
   $this->id = $unId;
   $this->pseudo = $unPseudo;
   $this->mdp = $unMdp;
   $this->adrMail = $uneAdrMail;
   $this->numTel = Outils::corrigerTelephone($unNumTel);
   $this->niveau = $unNiveau;
   $this->dateCreation = $uneDateCreation;
   $this->nbTraces = $unNbTraces;
   $this->dateDerniereTrace = $uneDateDerniereTrace;
}

// --------------------------
// --- Getters et Setters ---
// --------------------------

public function getId() {return $this->id;}
public function setId($unId) {$this->id = $unId;}
public function getPseudo() {return $this->pseudo;}
public function setPseudo($unPseudo) {$this->pseudo = $unPseudo;}
public function getMdp() {return $this->mdp;}
public function setMdp($unMdp) {$this->mdp = $unMdp;}
public function getAdrMail() {return $this->adrMail;}
public function setAdrMail($uneAdrMail) {$this->adrMail = $uneAdrMail;}
public function getNumTel() {return $this->numTel;}
public function setNumTel($unNumTel) {$this->numTel = Outils::corrigerTelephone($unNumTel);}
public function getNiveau() {return $this->niveau;}
public function setNiveau($unNiveau) {$this->niveau = $unNiveau;}
public function getDateCreation() {return $this->dateCreation;}
public function setDateCreation($uneDateCreation) {$this->dateCreation = $uneDateCreation; return $this;}
public function getNbTraces() {return $this->nbTraces;}
public function setNbTraces($unNbTraces) {$this->nbTraces = $unNbTraces; return $this;}
public function getDateDerniereTrace() {return $this->dateDerniereTrace;}
public function setDateDerniereTrace($uneDateDerniereTrace) {$this->dateDerniereTrace = $uneDateDerniereTrace; return $this;}

// ----------------------------
// --- Méthodes d'instances ---
// ----------------------------

public function toString() {
   $msg = 'id : ' . $this->id . '<br>';
   $msg .= 'pseudo : ' . $this->pseudo . '<br>';
   $msg .= 'mdp : ' . $this->mdp . '<br>';
   $msg .= 'adrMail : ' . $this->adrMail . '<br>';
   $msg .= 'numTel : ' . $this->numTel . '<br>';
   $msg .= 'niveau : ' . $this->niveau . '<br>';
   $msg .= 'dateCreation : ' . $this->dateCreation . '<br>';
   $msg .= 'nbTraces : ' . $this->nbTraces . '<br>';
   $msg .= 'dateDerniereTrace : ' . $this->dateDerniereTrace . '<br>';
   return $msg;
}


}
