-- MariaDB / XAMPP: add optional course content fields without changing data.
ALTER TABLE courses ADD COLUMN IF NOT EXISTS benefits JSON NULL;
ALTER TABLE courses ADD COLUMN IF NOT EXISTS content_cards JSON NULL;
