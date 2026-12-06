-- The button becomes a template (WhatsApp, call, link, review, map, e-mail, contact, Instagram) and a target may be listed in Explore.
-- Rows made before this keep their WhatsApp values in phone / order_text (read as the action's data until the target is next saved).
ALTER TABLE targets ADD COLUMN action_type VARCHAR(20) NOT NULL DEFAULT 'whatsapp';
ALTER TABLE targets ADD COLUMN action_label VARCHAR(40) NOT NULL DEFAULT '';
ALTER TABLE targets ADD COLUMN action_data {TEXT} NULL;
ALTER TABLE targets ADD COLUMN is_public {INT} NOT NULL DEFAULT 0;
ALTER TABLE targets ADD COLUMN public_title VARCHAR(60) NOT NULL DEFAULT '';
ALTER TABLE targets ADD COLUMN public_text VARCHAR(160) NOT NULL DEFAULT '';
UPDATE targets SET action_type = 'none' WHERE order_enabled = 0;
CREATE INDEX idx_targets_public ON targets (is_public, id);
