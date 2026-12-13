CREATE TABLE classement_tournoi (
    tournoi_id INT NOT NULL,
    utilisateur_id INT NOT NULL,
    score INT NOT NULL DEFAULT 0,

    PRIMARY KEY (tournoi_id, utilisateur_id),

    FOREIGN KEY (tournoi_id)
        REFERENCES tournoi(id),

    FOREIGN KEY (utilisateur_id)
        REFERENCES utilisateur(id)
);