-- PDO with MySQL Workshop — schema + seed data.
-- Import once before the lab:  mysql -u root < schema.sql

CREATE DATABASE IF NOT EXISTS webe_lab
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE webe_lab;

DROP TABLE IF EXISTS users;

CREATE TABLE users (
    id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name       VARCHAR(120)  NOT NULL,
    age        TINYINT UNSIGNED NOT NULL,
    address    VARCHAR(255)  NOT NULL,
    email      VARCHAR(190)  NOT NULL,
    status     ENUM('active', 'inactive', 'pending') NOT NULL DEFAULT 'pending',
    created_at TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_users_email (email)
) ENGINE=InnoDB;

INSERT INTO users (name, age, address, email, status) VALUES
    ('Ada Lovelace',      36, '12 Analytical Ave, London',      'ada@example.com',     'active'),
    ('Alan Turing',       41, '7 Enigma Rd, Bletchley',         'alan@example.com',    'active'),
    ('Grace Hopper',      52, '3 Compiler Ct, New York',        'grace@example.com',   'inactive'),
    ('Linus Torvalds',    45, '1 Kernel Way, Portland',         'linus@example.com',   'active'),
    ('Margaret Hamilton', 39, '9 Apollo Blvd, Cambridge',       'margaret@example.com','active'),
    ('Dennis Ritchie',    58, '5 Unix St, Murray Hill',         'dennis@example.com',  'inactive'),
    ('Barbara Liskov',    47, '8 Substitution Sq, Boston',      'barbara@example.com', 'pending'),
    ('Ken Thompson',      55, '2 Pipe Ln, Berkeley',            'ken@example.com',     'pending');
