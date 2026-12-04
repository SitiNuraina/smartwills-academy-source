-- New assessment submissions require 70%. Existing recorded results are preserved.
ALTER TABLE courses ALTER COLUMN pass_rate SET DEFAULT 70;
UPDATE courses SET pass_rate = 70;
UPDATE courses
SET certificate_description = REPLACE(certificate_description, '80%', '70%')
WHERE certificate_description LIKE '%80%';
