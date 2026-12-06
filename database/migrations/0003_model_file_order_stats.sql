-- A target may bring its own 3D model (.glb), may hide the order button, and counts its visits per day.
ALTER TABLE targets ADD COLUMN model_path VARCHAR(100) NULL;
ALTER TABLE targets ADD COLUMN order_enabled {INT} NOT NULL DEFAULT 1;

CREATE TABLE IF NOT EXISTS target_stats (
  id {ID},
  target_id {INT} NOT NULL,
  day VARCHAR(10) NOT NULL,
  scans {INT} NOT NULL DEFAULT 0,
  orders {INT} NOT NULL DEFAULT 0,
  UNIQUE (target_id, day)
){ENGINE};
