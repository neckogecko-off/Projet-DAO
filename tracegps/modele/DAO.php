<?php
// Projet TraceGPS
// fichier : modele/DAO.class.php   (DAO : Data Access Object)
// Rôle : fournit des méthodes d'accès à la bdd tracegps (projet TraceGPS) au moyen de l'objet \PDO
// modifié par dP le 12/8/2021
// IMPORTANT : ce fichier ne déclare plus "namespace modele;". Le fichier fourni initialement
// déclarait ce namespace, mais aucune des classes Utilisateur/Trace/PointDeTrace/Point/Outils
// n'est elle-même namespacée : avec "namespace modele;" actif, tout "new Utilisateur(...)" cherche
// la classe "modele\Utilisateur" qui n'existe pas, et provoque une erreur fatale (vérifié en
// conditions réelles). PHP ne fait pas de repli automatique vers le namespace global pour les
// classes (contrairement aux fonctions) : la solution la plus simple est de ne pas namespacer
// DAO.php, comme toutes les autres classes du dossier modele.
// mis à jour VS Code / PHP 8 / bcrypt par dP, recalé sur les classes Utilisateur/Trace/PointDeTrace/Point réelles

// liste des méthodes déjà développées (dans l'ordre d'apparition dans le fichier) :

// __construct() : le constructeur crée la connexion $cnx à la base de données
// __destruct() : le destructeur ferme la connexion $cnx à la base de données
// getNiveauConnexion($pseudo, $mdpClair) : fournit le niveau (0, 1 ou 2) d'un utilisateur identifié par $pseudo et $mdpClair
// existePseudoUtilisateur($pseudo) : fournit true si le pseudo $pseudo existe dans la table tracegps_utilisateurs, false sinon
// getUnUtilisateur($pseudo) : fournit un objet Utilisateur à partir de $pseudo (son pseudo)
// getTousLesUtilisateurs() : fournit la collection de tous les utilisateurs (de niveau 1)
// creerUnUtilisateur($unUtilisateur) : enregistre l'utilisateur $unUtilisateur dans la bdd
// modifierMdpUtilisateur($pseudo, $nouveauMdp) : enregistre le nouveau mot de passe $nouveauMdp (en clair) de l'utilisateur $pseudo, après l'avoir hashé en bcrypt
// supprimerUnUtilisateur($pseudo) : supprime l'utilisateur $pseudo dans la bdd, ainsi que ses traces et ses autorisations
// envoyerMdp($pseudo, $nouveauMdp) : envoie un mail à l'utilisateur $pseudo avec son nouveau mot de passe $nouveauMdp

// liste des méthodes développées dans ce corrigé (réparties comme dans le sujet) :

// existeAdrMailUtilisateur($adrMail)
// getLesUtilisateursAutorisant($idUtilisateur)
// getLesUtilisateursAutorises($idUtilisateur)
// autoriseAConsulter($idAutorisant, $idAutorise)
// creerUneAutorisation($idAutorisant, $idAutorise)
// supprimerUneAutorisation($idAutorisant, $idAutorise)
// getLesPointsDeTrace($idTrace)
// getUneTrace($idTrace)
// getToutesLesTraces()
// getLesTraces($idUtilisateur)
// getLesTracesAutorisees($idUtilisateur)
// creerUneTrace(Trace $uneTrace)
// terminerUneTrace($idTrace)
// supprimerUneTrace($idTrace)
// creerUnPointDeTrace(PointDeTrace $unPointDeTrace)

// certaines méthodes nécessitent les classes suivantes :
include_once('Utilisateur.php');
include_once('Trace.php');
include_once('PointDeTrace.php');
include_once('Point.php');
include_once('Outils.php');

// inclusion des paramètres de l'application
include_once('parametres.php');

// début de la classe DAO (Data Access Object)
class DAO
{
    // ------------------------------------------------------------------------------------------------------
    // ---------------------------------- Membres privés de la classe ---------------------------------------
    // ------------------------------------------------------------------------------------------------------

    private $cnx;                // la connexion à la base de données

    // ------------------------------------------------------------------------------------------------------
    // ---------------------------------- Constructeur et destructeur ---------------------------------------
    // ------------------------------------------------------------------------------------------------------
    public function __construct()
    {
        global $PARAM_HOTE, $PARAM_PORT, $PARAM_BDD, $PARAM_USER, $PARAM_PWD;
        try {    // charset utf8mb4 précisé dans le DSN : plus besoin de mb_convert_encoding
            $this->cnx = new PDO(
                "mysql:host=" . $PARAM_HOTE . ";port=" . $PARAM_PORT . ";dbname=" . $PARAM_BDD . ";charset=utf8mb4",
                $PARAM_USER,
                $PARAM_PWD
            );
            // PHP 8 : mode "exceptions" de PDO, pour remonter proprement les erreurs de requêtes
            $this->cnx->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            return true;
        }
        // le constructeur de PDO lève une \PDOException (et non une \Exception générique)
        catch (PDOException $ex) {
            echo ("Echec de la connexion a la base de donnees <br>");
            echo ("Erreur numero : " . $ex->getCode() . "<br />" . "Description : " . $ex->getMessage() . "<br>");
            echo ("PARAM_HOTE = " . $PARAM_HOTE);
            return false;
        }
    }

    public function __destruct()
    {
        // ferme la connexion à MySQL :
        unset($this->cnx);
    }

    // ------------------------------------------------------------------------------------------------------
    // -------------------------------------- Méthodes d'instances ------------------------------------------
    // ------------------------------------------------------------------------------------------------------

    // fournit le niveau (0, 1 ou 2) d'un utilisateur identifié par $pseudo et $mdpClair
    //     0 : authentification incorrecte
    //     1 : authentification correcte d'un utilisateur (pratiquant ou personne autorisée)
    //     2 : authentification correcte d'un administrateur
    // modifié par dP : migration SHA1 -> bcrypt (password_verify). bcrypt produisant un hash
    // différent à chaque appel, on ne peut plus filtrer sur le hash dans la requête SQL : on
    // récupère l'utilisateur par son pseudo puis on vérifie le mot de passe en clair reçu.
    public function getNiveauConnexion($pseudo, $mdpClair)
    {
        $txt_req = "Select niveau, mdp from tracegps_utilisateurs where pseudo = :pseudo";
        $req = $this->cnx->prepare($txt_req);
        $req->bindValue("pseudo", $pseudo, PDO::PARAM_STR);
        $req->execute();
        $uneLigne = $req->fetch(PDO::FETCH_OBJ);
        $req->closeCursor();
        $reponse = 0;
        if ($uneLigne && password_verify($mdpClair, $uneLigne->mdp)) {
            $reponse = $uneLigne->niveau;
        }
        return $reponse;
    }


    // fournit true si le pseudo $pseudo existe dans la table tracegps_utilisateurs, false sinon
    public function existePseudoUtilisateur($pseudo)
    {
        $txt_req = "Select count(*) from tracegps_utilisateurs where pseudo = :pseudo";
        $req = $this->cnx->prepare($txt_req);
        $req->bindValue("pseudo", $pseudo, PDO::PARAM_STR);
        $req->execute();
        $nbReponses = $req->fetchColumn(0);
        $req->closeCursor();
        return $nbReponses > 0;
    }


    // fournit un objet Utilisateur à partir de son pseudo $pseudo, ou null s'il n'existe pas
    // modifié par dP : la connexion étant ouverte en utf8mb4, les anciens mb_convert_encoding
    // sont devenus inutiles et ont été retirés. Les noms de colonnes/getters sont alignés sur
    // la classe Utilisateur réelle (mdp, getAdrMail, getNumTel, ...)
    public function getUnUtilisateur($pseudo)
    {
        $txt_req = "Select id, pseudo, mdp, adrMail, numTel, niveau, dateCreation, nbTraces, dateDerniereTrace";
        $txt_req .= " from tracegps_vue_utilisateurs where pseudo = :pseudo";
        $req = $this->cnx->prepare($txt_req);
        $req->bindValue("pseudo", $pseudo, PDO::PARAM_STR);
        $req->execute();
        $uneLigne = $req->fetch(PDO::FETCH_OBJ);
        $req->closeCursor();

        if (! $uneLigne) {
            return null;
        }
        $uneDateDerniereTrace = $uneLigne->dateDerniereTrace ?? "";
        return new Utilisateur(
            $uneLigne->id,
            $uneLigne->pseudo,
            $uneLigne->mdp,
            $uneLigne->adrMail,
            $uneLigne->numTel,
            $uneLigne->niveau,
            $uneLigne->dateCreation,
            $uneLigne->nbTraces,
            $uneDateDerniereTrace
        );
    }


    // fournit la collection de tous les utilisateurs (de niveau 1)
    public function getTousLesUtilisateurs()
    {
        $txt_req = "Select id, pseudo, mdp, adrMail, numTel, niveau, dateCreation, nbTraces, dateDerniereTrace";
        $txt_req .= " from tracegps_vue_utilisateurs where niveau = 1 order by pseudo";

        $req = $this->cnx->prepare($txt_req);
        $req->execute();
        $lesUtilisateurs = array();
        $uneLigne = $req->fetch(PDO::FETCH_OBJ);
        while ($uneLigne) {
            $uneDateDerniereTrace = $uneLigne->dateDerniereTrace ?? "";
            $lesUtilisateurs[] = new Utilisateur(
                $uneLigne->id,
                $uneLigne->pseudo,
                $uneLigne->mdp,
                $uneLigne->adrMail,
                $uneLigne->numTel,
                $uneLigne->niveau,
                $uneLigne->dateCreation,
                $uneLigne->nbTraces,
                $uneDateDerniereTrace
            );
            $uneLigne = $req->fetch(PDO::FETCH_OBJ);
        }
        $req->closeCursor();
        return $lesUtilisateurs;
    }


    // enregistre l'utilisateur $unUtilisateur dans la bdd, met à jour son id (auto_increment)
    // modifié par dP : l'objet Utilisateur porte toujours un mot de passe DEJA hashé en bcrypt
    // (cf. Utilisateur::$mdp / Utilisateur.test.php qui construit l'objet avec password_hash(...)) :
    // on enregistre donc directement $unUtilisateur->getMdp() sans le re-hasher ici.
    public function creerUnUtilisateur($unUtilisateur)
    {
        if ($this->existePseudoUtilisateur($unUtilisateur->getPseudo())) return false;

        $txt_req1 = "insert into tracegps_utilisateurs (pseudo, mdp, adrMail, numTel, niveau, dateCreation)";
        $txt_req1 .= " values (:pseudo, :mdp, :adrMail, :numTel, :niveau, :dateCreation)";
        $req1 = $this->cnx->prepare($txt_req1);
        $req1->bindValue("pseudo", $unUtilisateur->getPseudo(), PDO::PARAM_STR);
        $req1->bindValue("mdp", $unUtilisateur->getMdp(), PDO::PARAM_STR);
        $req1->bindValue("adrMail", $unUtilisateur->getAdrMail(), PDO::PARAM_STR);
        $req1->bindValue("numTel", $unUtilisateur->getNumTel(), PDO::PARAM_STR);
        $req1->bindValue("niveau", $unUtilisateur->getNiveau(), PDO::PARAM_INT);
        $req1->bindValue("dateCreation", $unUtilisateur->getDateCreation(), PDO::PARAM_STR);
        $ok = $req1->execute();
        if (! $ok) {
            return false;
        }

        $unId = $this->cnx->lastInsertId();
        $unUtilisateur->setId($unId);
        return true;
    }


    // enregistre le nouveau mot de passe $nouveauMdp (EN CLAIR) de l'utilisateur $pseudo,
    // après l'avoir hashé en bcrypt (c'est ici, contrairement à creerUnUtilisateur, que le
    // mot de passe est fourni en clair, donc c'est ici qu'on le hashe)
    public function modifierMdpUtilisateur($pseudo, $nouveauMdp)
    {
        $txt_req = "update tracegps_utilisateurs set mdp = :nouveauMdp where pseudo = :pseudo";
        $req = $this->cnx->prepare($txt_req);
        $req->bindValue("nouveauMdp", password_hash($nouveauMdp, PASSWORD_BCRYPT), PDO::PARAM_STR);
        $req->bindValue("pseudo", $pseudo, PDO::PARAM_STR);
        return $req->execute();
    }


    // supprime l'utilisateur $pseudo dans la bdd, ainsi que ses traces et ses autorisations
    public function supprimerUnUtilisateur($pseudo)
    {
        $unUtilisateur = $this->getUnUtilisateur($pseudo);
        if ($unUtilisateur == null) {
            return false;
        }
        $idUtilisateur = $unUtilisateur->getId();

        // suppression des traces de l'utilisateur (et des points correspondants)
        $lesTraces = $this->getLesTraces($idUtilisateur);
        if ($lesTraces != null) {
            foreach ($lesTraces as $uneTrace) {
                $this->supprimerUneTrace($uneTrace->getId());
            }
        }
        // suppression des autorisations
        $txt_req1 = "delete from tracegps_autorisations where idAutorisant = :idUtilisateur or idAutorise = :idUtilisateur";
        $req1 = $this->cnx->prepare($txt_req1);
        $req1->bindValue("idUtilisateur", $idUtilisateur, PDO::PARAM_INT);
        $req1->execute();

        // suppression de l'utilisateur
        $txt_req2 = "delete from tracegps_utilisateurs where pseudo = :pseudo";
        $req2 = $this->cnx->prepare($txt_req2);
        $req2->bindValue("pseudo", $pseudo, PDO::PARAM_STR);
        return $req2->execute();
    }


    // envoie un mail à l'utilisateur $pseudo avec son nouveau mot de passe $nouveauMdp (en clair)
    public function envoyerMdp($pseudo, $nouveauMdp)
    {
        global $ADR_MAIL_EMETTEUR;
        if ($this->existePseudoUtilisateur($pseudo) == false) return false;

        $adrMail = $this->getUnUtilisateur($pseudo)->getAdrMail();

        $sujet = "Modification de votre mot de passe d'accès au service TraceGPS";
        $message = "Cher(chère) " . $pseudo . "\n\n";
        $message .= "Votre mot de passe d'accès au service service TraceGPS a été modifié.\n\n";
        $message .= "Votre nouveau mot de passe est : " . $nouveauMdp;
        return Outils::envoyerMail($adrMail, $sujet, $message, $ADR_MAIL_EMETTEUR);
    }

    // Le code restant à développer va être réparti entre les membres de l'équipe de développement.
    // Afin de limiter les conflits avec GitHub, il est décidé d'attribuer une zone de ce fichier à chaque développeur.
    // Développeur 1 : existeAdrMailUtilisateur, getLesUtilisateursAutorisant
    // Développeur 2 : getLesUtilisateursAutorises, autoriseAConsulter, creerUneAutorisation, supprimerUneAutorisation
    // Développeur 3 : getLesPointsDeTrace, getUneTrace
    // Développeur 4 : getToutesLesTraces, getLesTraces, getLesTracesAutorisees, creerUneTrace, supprimerUneTrace, terminerUneTrace, creerUnPointDeTrace

    // Quelques conseils pour le travail collaboratif :
    // avant d'attaquer un cycle de développement (début de séance, nouvelle méthode, ...), faites un Pull pour récupérer
    // la dernière version du fichier.
    // Après avoir testé et validé une méthode, faites un commit et un push pour transmettre cette version aux autres développeurs.


    // --------------------------------------------------------------------------------------
    // début de la zone attribuée au développeur 1
    // --------------------------------------------------------------------------------------

    // fournit true si l'adresse mail $adrMail existe dans la table tracegps_utilisateurs, false sinon
    public function existeAdrMailUtilisateur(string $adrMail)
    {
        // Préparation de la requête
        $txt_req = "Select count(*) from tracegps_utilisateurs where adrMail = :adrMail";
        $req = $this->cnx->prepare($txt_req);
        $req->bindValue("adrMail", $adrMail, PDO::PARAM_STR);
        // Exécution de la requête
        $req->execute();
        // Récupération du nombre de réponses
        $nbReponses = $req->fetchColumn(0);
        $req->closeCursor();
        return $nbReponses > 0;
    }

    // fournit la collection des utilisateurs autorisant l'utilisateur identifié par $idUtilisateur à consulter leurs traces
    public function getLesUtilisateursAutorisant(int $idUtilisateur)
    {
        // Préparation de la requête
        $txt_req = "Select id, pseudo, mdp, adrMail, numTel, niveau, dateCreation, nbTraces, dateDerniereTrace";
        $txt_req .= " from tracegps_vue_utilisateurs where id in (select idAutorisant from tracegps_autorisations where idAutorise = :idUtilisateur)";
        $txt_req .= " order by pseudo";

        $req = $this->cnx->prepare($txt_req);
        $req->bindValue("idUtilisateur", $idUtilisateur, PDO::PARAM_INT);
        // Exécution de la requête
        $req->execute();
        $lesUtilisateurs = array();
        $uneLigne = $req->fetch(PDO::FETCH_OBJ);
        // Récupération des utilisateurs autorisant l'utilisateur identifié par $idUtilisateur
        while ($uneLigne) {
            $uneDateDerniereTrace = $uneLigne->dateDerniereTrace ?? "";
            $lesUtilisateurs[] = new Utilisateur(
                $uneLigne->id,
                $uneLigne->pseudo,
                $uneLigne->mdp,
                $uneLigne->adrMail,
                $uneLigne->numTel,
                $uneLigne->niveau,
                $uneLigne->dateCreation,
                $uneLigne->nbTraces,
                $uneDateDerniereTrace
            );
            $uneLigne = $req->fetch(PDO::FETCH_OBJ);
        }
        $req->closeCursor();
        return $lesUtilisateurs;
    }

    // --------------------------------------------------------------------------------------
    // début de la zone attribuée au développeur 2
    // --------------------------------------------------------------------------------------

    // fournit la collection des utilisateurs autorisés par l'utilisateur identifié par $idUtilisateur à consulter leurs traces
    public function getLesUtilisateursAutorises(int $idUtilisateur)
    {
        // Préparation de la requête
        $txt_req = "Select id, pseudo, mdp, adrMail, numTel, niveau, dateCreation, nbTraces, dateDerniereTrace";
        $txt_req .= " from tracegps_vue_utilisateurs where id in (select idAutorise from tracegps_autorisations where idAutorisant = :idUtilisateur)";
        $txt_req .= " order by pseudo";

        $req = $this->cnx->prepare($txt_req);
        $req->bindValue("idUtilisateur", $idUtilisateur, PDO::PARAM_INT);
        // Exécution de la requête
        $req->execute();
        $lesUtilisateurs = array();
        $uneLigne = $req->fetch(PDO::FETCH_OBJ);
        // Récupération des utilisateurs autorisant l'utilisateur identifié par $idUtilisateur
        while ($uneLigne) {
            $uneDateDerniereTrace = $uneLigne->dateDerniereTrace ?? "";
            $lesUtilisateurs[] = new Utilisateur(
                $uneLigne->id,
                $uneLigne->pseudo,
                $uneLigne->mdp,
                $uneLigne->adrMail,
                $uneLigne->numTel,
                $uneLigne->niveau,
                $uneLigne->dateCreation,
                $uneLigne->nbTraces,
                $uneDateDerniereTrace
            );
            $uneLigne = $req->fetch(PDO::FETCH_OBJ);
        }
        $req->closeCursor();
        return $lesUtilisateurs;
    }

    // fournit true si l'utilisateur identifié par $idAutorise est autorisé à consulter les traces de l'utilisateur identifié par $idAutorisant, false sinon
    public function autoriseAConsulter(int $idAutorisant, int $idAutorise)
    {
        // Préparation de la requête
        $txt_req = "Select count(*) from tracegps_autorisations where idAutorisant = :idAutorisant and idAutorise = :idAutorise";
        $req = $this->cnx->prepare($txt_req);
        $req->bindValue("idAutorisant", $idAutorisant, PDO::PARAM_INT);
        $req->bindValue("idAutorise", $idAutorise, PDO::PARAM_INT);
        // Exécution de la requête
        $req->execute();
        $nbReponses = $req->fetchColumn(0);
        $req->closeCursor();
        return $nbReponses > 0;
    }

    // crée une autorisation pour l'utilisateur identifié par $idAutorise de consulter les traces de l'utilisateur identifié par $idAutorisant
    public function creerUneAutorisation(int $idAutorisant, int $idAutorise)
    {
        // Vérifie si l'autorisation existe déjà
        if ($this->autoriseAConsulter($idAutorisant, $idAutorise)) {
            return false;
        }
        // Préparation de la requête
        $txt_req = "insert into tracegps_autorisations (idAutorisant, idAutorise) values (:idAutorisant, :idAutorise)";
        $req = $this->cnx->prepare($txt_req);
        $req->bindValue("idAutorisant", $idAutorisant, PDO::PARAM_INT);
        $req->bindValue("idAutorise", $idAutorise, PDO::PARAM_INT);
        // Exécution de la requête
        $resultat = $req->execute();
        $req->closeCursor();
        return $resultat;
    }

    // supprime l'autorisation pour l'utilisateur identifié par $idAutorise de consulter les traces de l'utilisateur identifié par $idAutorisant
    public function supprimerUneAutorisation(int $idAutorisant, int $idAutorise)
    {
        // Vérifie si l'autorisation existe déjà
        if (! $this->autoriseAConsulter($idAutorisant, $idAutorise)) {
            return false;
        }
        // Préparation de la requête
        $txt_req = "delete from tracegps_autorisations where idAutorisant = :idAutorisant and idAutorise = :idAutorise";
        $req = $this->cnx->prepare($txt_req);
        $req->bindValue("idAutorisant", $idAutorisant, PDO::PARAM_INT);
        $req->bindValue("idAutorise", $idAutorise, PDO::PARAM_INT);
        // Exécution de la requête
        $resultat = $req->execute();
        $req->closeCursor();
        return $resultat;
    }


    // --------------------------------------------------------------------------------------
    // début de la zone attribuée au développeur 3
    // --------------------------------------------------------------------------------------


    //Fournit la collection des points de la trace indentifiée avec $idTrace
    //$idTrace : Parametre qui permet d'identifier la trace demandée
    public function getLesPointsDeTrace($idTrace)
    { //Préparation de la requête 
        $sql = 'SELECT * FROM tracegps_points WHERE idTrace = :id_saisi';

        $req = $this->cnx->prepare($sql);
        //Sécurisation de la saisie
        $req->bindValue(':id_saisi', $idTrace, PDO::PARAM_INT);

        $req->execute(); //éxecution de la requête 

        $lesPointsDeTrace = array();
        $uneLigne = $req->fetch(PDO::FETCH_OBJ);
        while ($uneLigne) {

            $lesPointsDeTrace[] = new PointDeTrace(
                $uneLigne->idTrace,
                $uneLigne->id,
                $uneLigne->latitude,
                $uneLigne->longitude,
                $uneLigne->altitude,
                $uneLigne->dateHeure,
                $uneLigne->rythmeCardio,
                0, //temps cumule est de 0 
                0, //distance cumule est de 0
                0 //la vitesse est de 0 
            );
            $uneLigne = $req->fetch(PDO::FETCH_OBJ);
        }
        $req->closeCursor();
        return $lesPointsDeTrace;
    }

    //Fournit la traces indentifiée avec $idTrace
    //$idTrace : Parametre qui permet d'identifier la trace demandée
    public function getUneTrace($idTrace)
    { //Préparation de la requête 
        $sql = 'SELECT * FROM tracegps_traces WHERE id = :id_saisi';

        $req = $this->cnx->prepare($sql);
        //Sécurisation de la saisie
        $req->bindValue(':id_saisi', $idTrace, PDO::PARAM_INT);

        $req->execute(); //éxecution de la requête 

        $uneLigne = $req->fetch(PDO::FETCH_OBJ);

        if ($uneLigne) {
            $laTrace = new Trace(
                $uneLigne->id,
                $uneLigne->dateDebut,
                $uneLigne->dateFin,
                $uneLigne->terminee,
                $uneLigne->idUtilisateur
            );

            $lesPointsDeTrace = self::getLesPointsDeTrace($laTrace->getId());
            $laTrace->setLesPointsDeTrace($lesPointsDeTrace);

            return $laTrace;
        } else {
            return false;
        }
    }


    // --------------------------------------------------------------------------------------
    // début de la zone attribuée au développeur 4
    // --------------------------------------------------------------------------------------

    //Fournit toutes les traces 
    public function getToutesLesTraces()
    {
        //Préparation de la requête 
        $sql = 'SELECT * FROM tracegps_traces';

        $req = $this->cnx->prepare($sql);

        $req->execute(); //éxecution de la requête 

        $lesTraces = array();
        $uneLigne = $req->fetch(PDO::FETCH_OBJ);
        while ($uneLigne) {

            $uneTrace = new Trace(
                $uneLigne->id,
                $uneLigne->dateDebut,
                $uneLigne->dateFin,
                $uneLigne->terminee,
                $uneLigne->idUtilisateur
            );

            $lesPointsDeTrace = self::getLesPointsDeTrace($uneTrace->getId());
            $uneTrace->setLesPointsDeTrace($lesPointsDeTrace);
            $lesTraces[] = $uneTrace;
            $uneLigne = $req->fetch(PDO::FETCH_OBJ);
        }
        $req->closeCursor();
        return $lesTraces;
    }

    //Fournit toutes les traces d'un utilisateur
    //$idUtilisateur : Parametre qui permet d'identifier l'utilisateur demandée
    public function getLesTraces($idUtilisateur)
    {
        //Préparation de la requête 
        $sql = 'SELECT * FROM tracegps_traces WHERE idUtilisateur = :id_saisi';

        $req = $this->cnx->prepare($sql);
        //Sécurisation de la saisie
        $req->bindValue(':id_saisi', $idUtilisateur, PDO::PARAM_INT);

        $req->execute(); //éxecution de la requête 

        $uneLigne = $req->fetch(PDO::FETCH_OBJ);

        $lesTraces = array();
        while ($uneLigne) {
            $uneTrace = new Trace(
                $uneLigne->id,
                $uneLigne->dateDebut,
                $uneLigne->dateFin,
                $uneLigne->terminee,
                $uneLigne->idUtilisateur
            );

            $lesPointsDeTrace = self::getLesPointsDeTrace($uneTrace->getId());
            $uneTrace->setLesPointsDeTrace($lesPointsDeTrace);
            $lesTraces[] = $uneTrace;
            $uneLigne = $req->fetch(PDO::FETCH_OBJ);
        }
        $req->closeCursor();

        return $lesTraces;
    }

    //Fournit toutes les traces que l'utilisateur à le droit de consulter
    //$idUtilisateur : Parametre qui permet d'identifier l'utilisateur demandée
    public function getLesTracesAutorisees($idUtilisateur)
    {
        //Préparation de la requête 
        $sql = 'SELECT * FROM tracegps_traces JOIN tracegps_autorisations ON idAutorisant = idUtilisateur where idAutorise = :id_saisi;';

        $req = $this->cnx->prepare($sql);
        //Sécurisation de la saisie
        $req->bindValue(':id_saisi', $idUtilisateur, PDO::PARAM_INT);

        $req->execute(); //éxecution de la requête 

        $uneLigne = $req->fetch(PDO::FETCH_OBJ);

        $lesTraces = array();
        while ($uneLigne) {
            $uneTrace = new Trace(
                $uneLigne->id,
                $uneLigne->dateDebut,
                $uneLigne->dateFin,
                $uneLigne->terminee,
                $uneLigne->idUtilisateur
            );

            $lesPointsDeTrace = self::getLesPointsDeTrace($uneTrace->getId());
            $uneTrace->setLesPointsDeTrace($lesPointsDeTrace);
            $lesTraces[] = $uneTrace;
            $uneLigne = $req->fetch(PDO::FETCH_OBJ);
        }
        $req->closeCursor();

        return $lesTraces;
    }

    //Permet de créer dans la base de données une trace 
    //$uneTrace : la trace à enregistrer
    public function creerUneTrace($uneTrace)
    {
        try {

            //Préparation de la requête 
            $sql = 'INSERT INTO tracegps_traces (dateDebut, dateFin, terminee, idUtilisateur) VALUES (:dateDebut, :dateFin, :terminee, :idUtilisateur)';

            $req = $this->cnx->prepare($sql);
            //Sécurisation de la saisie
            $req->bindValue(':dateDebut', $uneTrace->getDateHeureDebut(), PDO::PARAM_STR);
            $req->bindValue(':dateFin', $uneTrace->getDateHeureFin(), PDO::PARAM_STR);
            $req->bindValue(':terminee', $uneTrace->getTerminee(), PDO::PARAM_INT);
            $req->bindValue(':idUtilisateur', $uneTrace->getIdUtilisateur(), PDO::PARAM_INT);

            $req->execute(); //éxecution de la requête

            $Id = $this->cnx->lastInsertId();

            //Mise à jour de la Trace
            $uneTrace->setId($Id);
            return true;
        } catch (PDOException $ex) {
            return false;
        }
    }


    //Permet de supprimer dans la base de données une trace 
    //$idTrace : id de la trace a supprimer
    public function supprimerUneTrace($idTrace)
    {
        try {

            //Suppression des points de la Trace 
            $sql = 'DELETE FROM tracegps_points WHERE idTrace = :id';

            $req = $this->cnx->prepare($sql);
            //Sécurisation de la saisie
            $req->bindValue(':id', $idTrace, PDO::PARAM_INT);

            $req->execute(); //éxecution de la requête

            //Suppresion de la trace 
            //Préparation de la requête 
            $sql = 'DELETE FROM tracegps_traces WHERE id = :id';

            $req = $this->cnx->prepare($sql);
            //Sécurisation de la saisie
            $req->bindValue(':id', $idTrace, PDO::PARAM_INT);

            $req->execute(); //éxecution de la requête
            return true;
        } catch (PDOException $ex) {
            echo $ex;
        }
    }
} // fin de la classe DAO

// ATTENTION : on ne met pas de balise de fin de script pour ne pas prendre le risque
// d'enregistrer d'espaces après la balise de fin de script !!!!!!!!!!!!