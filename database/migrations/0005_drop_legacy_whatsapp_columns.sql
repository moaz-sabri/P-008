-- The button lives in action_data only: copy the old WhatsApp values over, then drop the old columns.
UPDATE targets SET action_data = JSON_OBJECT('phone', phone, 'text', order_text) WHERE action_type = 'whatsapp' AND action_data IS NULL;
UPDATE targets SET action_data = '{}' WHERE action_data IS NULL;
ALTER TABLE targets DROP COLUMN phone;
ALTER TABLE targets DROP COLUMN order_text;
ALTER TABLE targets DROP COLUMN order_enabled;
