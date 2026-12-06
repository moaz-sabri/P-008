-- First migration. {ID} {TEXT} {INT} {NOW} {ENGINE} are portable placeholders (MySQL / SQLite).
CREATE TABLE IF NOT EXISTS settings (
  k VARCHAR(100) NOT NULL PRIMARY KEY,
  v {TEXT}
){ENGINE};
