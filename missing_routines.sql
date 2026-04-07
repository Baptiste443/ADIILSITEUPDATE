-- Procédures et triggers manquants

DROP PROCEDURE IF EXISTS delete_event;
DELIMITER $$
CREATE PROCEDURE delete_event
(IN _id_event INT)
    BEGIN
        DELETE FROM MEDIA WHERE id_evenement = _id_event;
        DELETE FROM EVENEMENT WHERE id_evenement = _id_event;
    END$$
DELIMITER ;

DROP PROCEDURE IF EXISTS achat_article;
DELIMITER $$
CREATE PROCEDURE achat_article(
    IN _id_membre_acheteur INT,
    IN _id_article_achat INT,
    IN _quantite INT,
    IN _mode_paiement VARCHAR(50)
)
BEGIN
    DECLARE _prix_art INT;
    DECLARE _reduc_grade FLOAT;
    DECLARE _xp_gagne INT;
    DECLARE _is_reductible BOOL;

    SET _xp_gagne     = (SELECT xp_article    FROM ARTICLE WHERE id_article = _id_article_achat);
    SET _prix_art     = (SELECT prix_article   FROM ARTICLE WHERE id_article = _id_article_achat);
    SET _is_reductible= (SELECT reduction_article FROM ARTICLE WHERE id_article = _id_article_achat);

    SET _reduc_grade = (
        SELECT GRADE.reduction_grade FROM GRADE
        JOIN ADHESION ON ADHESION.id_grade = GRADE.id_grade
        WHERE ADHESION.date_adhesion = (SELECT MAX(date_adhesion) FROM ADHESION WHERE id_membre = _id_membre_acheteur)
        AND ADHESION.id_membre = _id_membre_acheteur
    );

    IF (_reduc_grade IS NULL OR _reduc_grade = 0 OR _is_reductible = 0) THEN
        SET _reduc_grade = 1;
    ELSE
        SET _reduc_grade = 1 - _reduc_grade / 100;
    END IF;

    INSERT INTO COMMANDE (statut_commande, prix_commande, paiement_commande, date_commande, qte_commande, id_membre, id_article)
    VALUES (0, (_prix_art * _reduc_grade) * _quantite, _mode_paiement, NOW(), _quantite, _id_membre_acheteur, _id_article_achat);

    UPDATE MEMBRE SET xp_membre = xp_membre + (_quantite * _xp_gagne) WHERE id_membre = _id_membre_acheteur;
    UPDATE ARTICLE SET stock_article = stock_article - _quantite WHERE id_article = _id_article_achat;
END$$
DELIMITER ;

DROP PROCEDURE IF EXISTS suppressionCompte;
DELIMITER $$
CREATE PROCEDURE suppressionCompte
(IN _id_utilisateur_supprime INT)
BEGIN
    UPDATE MEMBRE SET nom_membre='N/A', prenom_membre='N/A', email_membre='N/A', password_membre='N/A', xp_membre=0, discord_token_membre='N/A', pp_membre='N/A' WHERE id_membre = _id_utilisateur_supprime;
    DELETE FROM MEDIA WHERE id_membre = _id_utilisateur_supprime;
    DELETE FROM ASSIGNATION WHERE id_membre = _id_utilisateur_supprime;
END$$
DELIMITER ;

DROP PROCEDURE IF EXISTS creationCompte;
DELIMITER $$
CREATE PROCEDURE creationCompte(
    IN _name_user VARCHAR(100),
    IN _firstName_user VARCHAR(100),
    IN _email_user VARCHAR(100),
    IN _password_user VARCHAR(100),
    IN _pp_user VARCHAR(500)
)
BEGIN
    IF NOT EXISTS (SELECT * FROM MEMBRE WHERE email_membre = _email_user) THEN
        INSERT INTO MEMBRE (nom_membre, prenom_membre, email_membre, password_membre, pp_membre)
        VALUES (_name_user, _firstName_user, _email_user, _password_user, _pp_user);
    END IF;
END$$
DELIMITER ;

DROP TRIGGER IF EXISTS permissions_create_event;
DELIMITER $$
CREATE TRIGGER permissions_create_event AFTER INSERT ON ACTUALITE FOR EACH ROW
BEGIN
    DECLARE _permission BIT;
    SET _permission = (
        SELECT MAX(p_actualite_role) FROM ROLE
        JOIN ASSIGNATION ON ASSIGNATION.id_role = ROLE.id_role
        WHERE ASSIGNATION.id_membre = NEW.id_membre
    );
    IF (_permission IS NULL OR _permission = 0) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Permission refusee : cet utilisateur ne peut pas creer d actualite';
    END IF;
END$$
DELIMITER ;

DROP TRIGGER IF EXISTS verif_places_event;
DROP TRIGGER IF EXISTS verif_places_eventb;
DELIMITER $$
CREATE TRIGGER verif_places_eventb AFTER INSERT ON INSCRIPTION FOR EACH ROW
BEGIN
    DECLARE _places_restantes INT;
    SET _places_restantes = (
        SELECT EVENEMENT.places_evenement - COUNT(*)
        FROM EVENEMENT
        JOIN INSCRIPTION ON INSCRIPTION.id_evenement = EVENEMENT.id_evenement
        WHERE EVENEMENT.id_evenement = NEW.id_evenement
        GROUP BY EVENEMENT.id_evenement, EVENEMENT.places_evenement
    );
    IF _places_restantes <= 0 THEN
        SIGNAL SQLSTATE '45001' SET MESSAGE_TEXT = 'Il n y a plus de places disponibles pour cet evenement';
    END IF;
END$$
DELIMITER ;
