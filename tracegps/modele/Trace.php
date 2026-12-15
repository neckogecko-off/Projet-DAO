<?php
// Projet TraceGPS
// Fichier : modele/Trace.php
// Rôle : la classe Trace représente une trace ou un parcours
// Dernière mise à jour : 9/7/2021 par dP
include_once('PointDeTrace.php');
class Trace
{
    // -------------------------------------
    // --- Attributs privés de la classe ---
    // -------------------------------------
    private $id; // identifiant de la trace
    private $dateHeureDebut; // date et heure de début
    private $dateHeureFin; // date et heure de fin
    private $terminee; // true si la trace est terminée, false sinon
    private $idUtilisateur; // identifiant de l'utilisateur ayant créé la trace
    private $lesPointsDeTrace; // la collection (array) des objets PointDeTrace formant la trace

    // --------------------
    // --- Constructeur ---
    // --------------------
    public function __construct($unId, $uneDateHeureDebut, $uneDateHeureFin, $terminee, $unIdUtilisateur)
    {
        $this->id = $unId;
        $this->dateHeureDebut = $uneDateHeureDebut;
        $this->dateHeureFin = $uneDateHeureFin;
        $this->terminee = $terminee;
        $this->idUtilisateur = $unIdUtilisateur;
        $this->lesPointsDeTrace = array();
    }
    // --------------------------
    // --- Getters et Setters ---
    // --------------------------
    public function getId()
    {
        return $this->id;
    }
    public function setId($unId)
    {
        $this->id = $unId;
    }
    public function getDateHeureDebut()
    {
        return $this->dateHeureDebut;
    }
    public function setDateHeureDebut($uneDateHeureDebut)
    {
        $this->dateHeureDebut = $uneDateHeureDebut;
    }
    public function getDateHeureFin()
    {
        return $this->dateHeureFin;
    }
    public function setDateHeureFin($uneDateHeureFin)
    {
        $this->dateHeureFin = $uneDateHeureFin;
    }
    public function getTerminee()
    {
        return $this->terminee;
    }
    public function setTerminee($terminee)
    {
        $this->terminee = $terminee;
    }
    public function getIdUtilisateur()
    {
        return $this->idUtilisateur;
    }
    public function setIdUtilisateur($unIdUtilisateur)
    {
        $this->idUtilisateur = $unIdUtilisateur;
    }
    public function getLesPointsDeTrace()
    {
        return $this->lesPointsDeTrace;
    }
    public function setLesPointsDeTrace($lesPointsDeTrace)
    {
        $this->lesPointsDeTrace = $lesPointsDeTrace;
    }

    // Fournit une chaine contenant toutes les données de l'objet
    public function toString()
    {
        $msg = "Id : " . $this->getId() . "<br>";
        $msg .= "Utilisateur : " . $this->getIdUtilisateur() . "<br>";
        if ($this->getDateHeureDebut() != null) {
            $msg .= "Heure de début : " . $this->getDateHeureDebut() . "<br>";
        }
        if ($this->getTerminee()) {
            $msg .= "Terminée : Oui <br>";
        } else {
            $msg .= "Terminée : Non <br>";
        }
        $msg .= "Nombre de points : " . $this->getNombrePoints() . "<br>";
        if ($this->getNombrePoints() > 0) {
            if ($this->getDateHeureFin() != null) {
                $msg .= "Heure de fin : " . $this->getDateHeureFin() . "<br>";
            }
            $msg .= "Durée en secondes : " . $this->getDureeEnSecondes() . "<br>";
            $msg .= "Durée totale : " . $this->getDureeTotale() . "<br>";
            $msg .= "Distance totale en Km : " . $this->getDistanceTotale() . "<br>";
            $msg .= "Dénivelé en m : " . $this->getDenivele() . "<br>";
            $msg .= "Dénivelé positif en m : " . $this->getDenivelePositif() . "<br>";
            $msg .= "Dénivelé négatif en m : " . $this->getDeniveleNegatif() . "<br>";
            $msg .= "Vitesse moyenne en Km/h : " . $this->getVitesseMoyenne() . "<br>";
            $msg .= "Centre du parcours : " . "<br>";
            $msg .= " - Latitude : " . $this->getCentre()->getLatitude() . "<br>";
            $msg .= " - Longitude : " . $this->getCentre()->getLongitude() . "<br>";
            $msg .= " - Altitude : " . $this->getCentre()->getAltitude() . "<br>";

            //Affichage des points un par un 

            foreach ($this->lesPointsDeTrace as $unPointDeTrace) {
                $msg .= $unPointDeTrace->toString() . "<br>";
            }
        }
        return $msg;
    }


    public function getNombrePoints()
    {
        return sizeof($this->lesPointsDeTrace);
    }

    public function getCentre()
    {
        if ($this->getNombrePoints() == 0) {
            return null;
        } else {
            $minLatitudes = $this->lesPointsDeTrace[0]->getLatitude();
            $maxLatitudes = $minLatitudes;
            $minLongitudes = $this->lesPointsDeTrace[0]->getLongitude();
            $maxLongitudes = $minLongitudes;

            foreach ($this->lesPointsDeTrace as $unPointDeTrace) {
                if ($unPointDeTrace->getLatitude() < $minLatitudes) {
                    $minLatitudes = $unPointDeTrace->getLatitude();
                }
                if ($unPointDeTrace->getLatitude() > $maxLatitudes) {
                    $maxLatitudes = $unPointDeTrace->getLatitude();
                }
                if ($unPointDeTrace->getLongitude() < $minLongitudes) {
                    $minLongitudes = $unPointDeTrace->getLongitude();
                }
                if ($unPointDeTrace->getLongitude() > $maxLongitudes) {
                    $maxLongitudes = $unPointDeTrace->getLongitude();
                }
            }
            $moyenneLat = ($minLatitudes + $maxLatitudes) / 2;
            $moyenneLong = ($minLongitudes + $maxLongitudes) / 2;
            return new Point($moyenneLat, $moyenneLong, 0);
        }
    }
    public function getDenivele()
    {
        if ($this->getNombrePoints() == 0) {
            return 0;
        } else {
            $altitudePoint = $this->lesPointsDeTrace[0]->getAltitude();
            $altitudeMin = $altitudePoint;
            $altitudeMax = $altitudePoint;
            foreach ($this->lesPointsDeTrace as $unPointDeTrace) {
                if ($unPointDeTrace->getAltitude() < $altitudeMin) {
                    $altitudeMin = $unPointDeTrace->getAltitude();
                }
                if ($unPointDeTrace->getAltitude() > $altitudeMax) {
                    $altitudeMax = $unPointDeTrace->getAltitude();
                }
            }
            return $altitudeMax - $altitudeMin;
        }
    }
    public function getDureeEnSecondes()
    {
        if ($this->getNombrePoints() == 0) {
            return 0;
        } else {
            $dateHeureDebut = strtotime($this->getDateHeureDebut());
            if ($this->getDateHeureFin() !== null) {
                $dateHeureFin = strtotime($this->getDateHeureFin());
            } else {
                $dateHeureFin = time();
            }

            $duree =  $dateHeureFin - $dateHeureDebut;
            return $duree;
        }
    }

    public function getDureeTotale()
    {
        $dureeEnSecondes = $this->getDureeEnSecondes();
        $heures = floor($dureeEnSecondes / 3600);
        $minutes = floor(($dureeEnSecondes - ($heures * 3600)) / 60);
        $secondes = $dureeEnSecondes - ($heures * 3600) - ($minutes * 60);
        return sprintf("%02d:%02d:%02d", $heures, $minutes, $secondes);
    }

    public function getDistanceTotale()
    {
        if ($this->getNombrePoints() == 0) {
            return 0;
        } else {
            $distanceTotale = 0;
            for ($i = 1; $i < $this->getNombrePoints(); $i++) {
                $point1 = $this->lesPointsDeTrace[$i - 1];
                $point2 = $this->lesPointsDeTrace[$i];
                $distanceTotale += Point::getDistance($point1, $point2);
            }
            return $distanceTotale; // conversion en km et arrondi à 2 décimales
        }
    }

    public function getDenivelePositif()
    {
        if ($this->getNombrePoints() == 0) {
            return 0;
        } else {
            $denivelePositif = 0;
            for ($i = 0; $i < $this->getNombrePoints() - 1; $i++) {
                $altitude1 = $this->lesPointsDeTrace[$i];
                $altitude2 = $this->lesPointsDeTrace[$i + 1];
                if ($altitude2->getAltitude() > $altitude1->getAltitude()) {
                    $denivelePositif += ($altitude2->getAltitude() - $altitude1->getAltitude());
                }
            }
            return $denivelePositif;
        }
    }

    public function getDeniveleNegatif()
    {
        if ($this->getNombrePoints() == 0) {
            return 0;
        } else {
            $deniveleNegatif = 0;
            for ($i = 0; $i < $this->getNombrePoints() - 1; $i++) {
                $altitude1 = $this->lesPointsDeTrace[$i];
                $altitude2 = $this->lesPointsDeTrace[$i + 1];
                if ($altitude2->getAltitude() < $altitude1->getAltitude()) {
                    $deniveleNegatif += ($altitude1->getAltitude() - $altitude2->getAltitude());
                }
            }
            return $deniveleNegatif;
        }
    }

    public function getVitesseMoyenne()
    {
        if ($this->getDureeEnSecondes() == 0) {
            return 0;
        } else {
            return $this->getDistanceTotale() / ($this->getDureeEnSecondes() / 3600);
        }
    }

    public function ajouterPoint(PointDeTrace $unPoint)
    {
        if ($this->getNombrePoints() == 0) {
            $unPoint->setTempsCumule(0);
            $unPoint->setDistanceCumulee(0);
            $unPoint->setVitesse(0);
        } else {
            $dernierPoint = $this->lesPointsDeTrace[$this->getNombrePoints() - 1];
            $tempsPoint = strtotime($unPoint->getDateHeure()) - strtotime($dernierPoint->getDateHeure());
            $unPoint->setTempsCumule($dernierPoint->getTempsCumule() + $tempsPoint);
            $unPoint->setDistanceCumulee($dernierPoint->getDistanceCumulee() + Point::getDistance($dernierPoint, $unPoint));
            $distanceEntre = Point::getDistance($dernierPoint, $unPoint);
            $vitesse = $distanceEntre / ($tempsPoint / 3600);
            $unPoint->setVitesse($vitesse);
        }
        $this->lesPointsDeTrace[] = $unPoint;
    }

    public function viderListePoints()
    {
        $this->lesPointsDeTrace = array();
    }
}
