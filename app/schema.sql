-- Compatible con SQLite 3.7.17

CREATE TABLE IF NOT EXISTS usuarios (
  usuario_id    INTEGER PRIMARY KEY AUTOINCREMENT,
  nombre        TEXT NOT NULL,
  correo        TEXT NOT NULL UNIQUE,
  password_hash TEXT NOT NULL,
  foto          TEXT,
  creado_en     TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS articulos (
  articulo_id      INTEGER PRIMARY KEY AUTOINCREMENT,
  titulo           TEXT NOT NULL,
  slug             TEXT NOT NULL UNIQUE,
  resumen          TEXT NOT NULL DEFAULT '',
  minutos_lectura  INTEGER NOT NULL DEFAULT 0,
  contenido_md     TEXT NOT NULL DEFAULT '',
  contenido_html   TEXT NOT NULL DEFAULT '',
  imagen           TEXT,
  publicado        INTEGER NOT NULL DEFAULT 0,
  creado_en        TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
  actualizado_en   TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE INDEX IF NOT EXISTS idx_articulos_publicado ON articulos (publicado, creado_en);

CREATE TABLE IF NOT EXISTS login_intentos (
  id      INTEGER PRIMARY KEY AUTOINCREMENT,
  ip      TEXT NOT NULL,
  hora INTEGER NOT NULL
);

CREATE INDEX IF NOT EXISTS idx_login_intentos_ip ON login_intentos (ip, hora);
