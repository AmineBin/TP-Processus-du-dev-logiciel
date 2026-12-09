CREATE TABLE classement_general (
    utilisateur_id INT NOT NULL,
    score INT NOT NULL DEFAULT 0,

    PRIMARY KEY (utilisateur_id),

    FOREIGN KEY (utilisateur_id)
        REFERENCES utilisateur(id)
);