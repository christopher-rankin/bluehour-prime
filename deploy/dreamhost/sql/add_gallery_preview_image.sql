-- Adds gallery preview image storage directly on the galleries table.
-- This stores a selected/uploaded preview image with each gallery record.

ALTER TABLE galleries
    ADD COLUMN preview_image_source_image_id BIGINT UNSIGNED NULL AFTER owner_user_id,
    ADD COLUMN preview_image_filename VARCHAR(255) NULL AFTER preview_image_source_image_id,
    ADD COLUMN preview_image_mime_type VARCHAR(120) NULL AFTER preview_image_filename,
    ADD COLUMN preview_image_size_bytes INT UNSIGNED NULL AFTER preview_image_mime_type,
    ADD COLUMN preview_image_blob LONGBLOB NULL AFTER preview_image_size_bytes,
    ADD COLUMN preview_image_updated_at TIMESTAMP NULL AFTER preview_image_blob,
    ADD INDEX idx_galleries_preview_source_image (preview_image_source_image_id),
    ADD CONSTRAINT fk_galleries_preview_source_image
        FOREIGN KEY (preview_image_source_image_id) REFERENCES images(id)
        ON DELETE SET NULL;

DROP FUNCTION IF EXISTS fn_gallery_preview_mime_is_valid;
DELIMITER $$
CREATE FUNCTION fn_gallery_preview_mime_is_valid(p_mime VARCHAR(120))
RETURNS TINYINT(1)
DETERMINISTIC
BEGIN
    RETURN p_mime IS NOT NULL AND p_mime LIKE 'image/%';
END$$
DELIMITER ;

DROP TRIGGER IF EXISTS trg_galleries_preview_before_insert;
DELIMITER $$
CREATE TRIGGER trg_galleries_preview_before_insert
BEFORE INSERT ON galleries
FOR EACH ROW
BEGIN
    IF NEW.preview_image_blob IS NULL THEN
        SET NEW.preview_image_source_image_id = NULL;
        SET NEW.preview_image_filename = NULL;
        SET NEW.preview_image_mime_type = NULL;
        SET NEW.preview_image_size_bytes = NULL;
        SET NEW.preview_image_updated_at = NULL;
    ELSE
        IF fn_gallery_preview_mime_is_valid(NEW.preview_image_mime_type) = 0 THEN
            SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT = 'Gallery preview image must use an image/* MIME type.';
        END IF;

        IF NEW.preview_image_filename IS NULL OR NEW.preview_image_filename = '' THEN
            SET NEW.preview_image_filename = 'gallery-preview';
        END IF;

        SET NEW.preview_image_size_bytes = OCTET_LENGTH(NEW.preview_image_blob);
        SET NEW.preview_image_updated_at = CURRENT_TIMESTAMP;
    END IF;
END$$
DELIMITER ;

DROP TRIGGER IF EXISTS trg_galleries_preview_before_update;
DELIMITER $$
CREATE TRIGGER trg_galleries_preview_before_update
BEFORE UPDATE ON galleries
FOR EACH ROW
BEGIN
    IF NEW.preview_image_blob IS NULL THEN
        SET NEW.preview_image_source_image_id = NULL;
        SET NEW.preview_image_filename = NULL;
        SET NEW.preview_image_mime_type = NULL;
        SET NEW.preview_image_size_bytes = NULL;
        SET NEW.preview_image_updated_at = NULL;
    ELSE
        IF fn_gallery_preview_mime_is_valid(NEW.preview_image_mime_type) = 0 THEN
            SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT = 'Gallery preview image must use an image/* MIME type.';
        END IF;

        IF NEW.preview_image_filename IS NULL OR NEW.preview_image_filename = '' THEN
            SET NEW.preview_image_filename = 'gallery-preview';
        END IF;

        SET NEW.preview_image_size_bytes = OCTET_LENGTH(NEW.preview_image_blob);

        IF (
            NOT (OLD.preview_image_blob <=> NEW.preview_image_blob)
            OR NOT (OLD.preview_image_mime_type <=> NEW.preview_image_mime_type)
            OR NOT (OLD.preview_image_filename <=> NEW.preview_image_filename)
            OR NOT (OLD.preview_image_source_image_id <=> NEW.preview_image_source_image_id)
        ) THEN
            SET NEW.preview_image_updated_at = CURRENT_TIMESTAMP;
        END IF;
    END IF;
END$$
DELIMITER ;
