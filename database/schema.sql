CREATE TABLE IF NOT EXISTS users (
    id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name          VARCHAR(100) NOT NULL,
    username      VARCHAR(30)  NOT NULL,
    email         VARCHAR(150) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    role          ENUM('user', 'admin') NOT NULL DEFAULT 'user',
    phone         VARCHAR(20)  NULL,
    address       TEXT         NULL,
    gender        ENUM('Laki-laki', 'Perempuan') NULL,
    birth_place   VARCHAR(100) NULL,
    birth_date    DATE         NULL,
    avatar_url    VARCHAR(255) NULL,
    banned_at     DATETIME     NULL,
    ban_reason    TEXT         NULL,
    created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY users_username_uq (username),
    UNIQUE KEY users_email_uq (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS themes (
    id   INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name VARCHAR(50) NOT NULL,
    slug VARCHAR(60) NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY themes_name_uq (name),
    UNIQUE KEY themes_slug_uq (slug)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS works (
    id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id      INT UNSIGNED NOT NULL,
    type         ENUM('gambar', 'puisi', 'cerpen') NOT NULL,
    title        VARCHAR(150) NOT NULL,
    caption      TEXT NULL,
    file_url     VARCHAR(255) NULL,
    content_text TEXT NULL,
    created_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY works_user_idx (user_id),
    KEY works_type_created_idx (type, created_at),
    CONSTRAINT works_user_fk FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
    CONSTRAINT works_content_chk CHECK (
        (type = 'gambar' AND file_url IS NOT NULL AND content_text IS NULL)
        OR (type <> 'gambar' AND content_text IS NOT NULL AND file_url IS NULL)
    )
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS work_themes (
    work_id  INT UNSIGNED NOT NULL,
    theme_id INT UNSIGNED NOT NULL,
    PRIMARY KEY (work_id, theme_id),
    KEY work_themes_theme_idx (theme_id),
    CONSTRAINT work_themes_work_fk  FOREIGN KEY (work_id)  REFERENCES works (id)  ON DELETE CASCADE,
    CONSTRAINT work_themes_theme_fk FOREIGN KEY (theme_id) REFERENCES themes (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS reactions (
    id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id    INT UNSIGNED NOT NULL,
    work_id    INT UNSIGNED NOT NULL,
    type       ENUM('like', 'dislike') NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY reactions_user_work_uq (user_id, work_id),
    KEY reactions_work_idx (work_id),
    CONSTRAINT reactions_user_fk FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
    CONSTRAINT reactions_work_fk FOREIGN KEY (work_id) REFERENCES works (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS comments (
    id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id    INT UNSIGNED NOT NULL,
    work_id    INT UNSIGNED NOT NULL,
    body       TEXT NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY comments_work_created_idx (work_id, created_at),
    KEY comments_user_idx (user_id),
    CONSTRAINT comments_user_fk FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
    CONSTRAINT comments_work_fk FOREIGN KEY (work_id) REFERENCES works (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;