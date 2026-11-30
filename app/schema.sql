-- Compatible con SQLite 3.7.17

CREATE TABLE IF NOT EXISTS usuarios (
  usuario_id    INTEGER PRIMARY KEY AUTOINCREMENT,
  nombre        TEXT NOT NULL,
  correo        TEXT NOT NULL COLLATE NOCASE UNIQUE,
  password_hash TEXT NOT NULL,
  foto          TEXT,
  creado_en     TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS articulos (
  articulo_id      INTEGER PRIMARY KEY AUTOINCREMENT,
  usuario_id       INTEGER REFERENCES usuarios (usuario_id) ON DELETE SET NULL,
  titulo           TEXT NOT NULL,
  slug             TEXT NOT NULL UNIQUE,
  resumen          TEXT NOT NULL DEFAULT '',
  minutos_lectura  INTEGER NOT NULL DEFAULT 0,
  contenido_md     TEXT NOT NULL DEFAULT '',
  contenido_html   TEXT NOT NULL DEFAULT '',
  imagen           TEXT,
  publicado_en     TEXT,
  publicado        INTEGER NOT NULL DEFAULT 0 CHECK (publicado IN (0, 1)),
  creado_en        TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
  actualizado_en   TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE INDEX IF NOT EXISTS idx_articulos_publicado ON articulos (publicado, creado_en);
CREATE INDEX IF NOT EXISTS idx_articulos_usuario   ON articulos (usuario_id);

CREATE TRIGGER IF NOT EXISTS trg_articulos_actualizado
AFTER UPDATE ON articulos
FOR EACH ROW
WHEN NEW.actualizado_en = OLD.actualizado_en
BEGIN
  UPDATE articulos
     SET actualizado_en = CURRENT_TIMESTAMP
   WHERE articulo_id = NEW.articulo_id;
END;

CREATE TABLE IF NOT EXISTS login_intentos (
  id      INTEGER PRIMARY KEY AUTOINCREMENT,
  ip      TEXT NOT NULL,
  hora    INTEGER NOT NULL
);

CREATE INDEX IF NOT EXISTS idx_login_intentos_ip ON login_intentos (ip, hora);

CREATE TABLE IF NOT EXISTS contacto_intentos (
  id      INTEGER PRIMARY KEY AUTOINCREMENT,
  ip      TEXT NOT NULL,
  hora    INTEGER NOT NULL
);

CREATE INDEX IF NOT EXISTS idx_contacto_intentos_ip ON contacto_intentos (ip, hora);

CREATE TABLE IF NOT EXISTS sitio_config (
  clave          TEXT PRIMARY KEY,
  valor          TEXT NOT NULL,
  actualizado_en TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);
