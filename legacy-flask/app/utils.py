import hashlib
import imghdr
import json
import os
import secrets
import subprocess
import uuid
from typing import Any

from PIL import Image


def slugify(value: str) -> str:
    cleaned = "".join(ch.lower() if ch.isalnum() else "-" for ch in value.strip())
    while "--" in cleaned:
        cleaned = cleaned.replace("--", "-")
    return cleaned.strip("-") or secrets.token_hex(4)


def allowed_file(filename: str, allowed_extensions: set[str]) -> bool:
    if "." not in filename:
        return False
    ext = filename.rsplit(".", 1)[1].lower()
    return ext in allowed_extensions


def sha256_file(path: str) -> str:
    digest = hashlib.sha256()
    with open(path, "rb") as fh:
        for chunk in iter(lambda: fh.read(8192), b""):
            digest.update(chunk)
    return digest.hexdigest()


def _serialize_metadata_value(value: Any) -> Any:
    if isinstance(value, (str, int, float, bool)) or value is None:
        return value
    if isinstance(value, bytes):
        return value.decode("utf-8", errors="ignore")
    return str(value)


def extract_all_metadata(image_path: str) -> dict[str, Any]:
    # Best effort: exiftool returns broad EXIF/IPTC/XMP metadata when available.
    use_exiftool = os.getenv("ENABLE_EXIFTOOL", "0").lower() in {"1", "true", "yes", "on"}
    if use_exiftool:
        try:
            result = subprocess.run(
                ["exiftool", "-j", image_path],
                capture_output=True,
                text=True,
                check=True,
            )
            payload = json.loads(result.stdout)
            if payload and isinstance(payload, list):
                data = payload[0]
                data.pop("SourceFile", None)
                return {k: _serialize_metadata_value(v) for k, v in data.items()}
        except Exception:
            pass

    # Fallback metadata path from Pillow EXIF tags.
    metadata: dict[str, Any] = {}
    try:
        with Image.open(image_path) as img:
            exif = img.getexif()
            for tag_id, value in exif.items():
                metadata[str(tag_id)] = _serialize_metadata_value(value)
            metadata["ImageWidth"] = img.width
            metadata["ImageHeight"] = img.height
    except Exception:
        pass
    return metadata


def save_image_and_variants(file_storage, upload_root: str):
    ext = os.path.splitext(file_storage.filename)[1].lower() or ".jpg"
    uid = uuid.uuid4().hex

    original_filename = f"{uid}{ext}"
    original_path = os.path.join(upload_root, "original", original_filename)
    file_storage.save(original_path)

    kind = imghdr.what(original_path)
    if kind is None:
        os.remove(original_path)
        raise ValueError("Uploaded file is not a recognized image")

    filesize = os.path.getsize(original_path)
    checksum = sha256_file(original_path)
    metadata = extract_all_metadata(original_path)

    with Image.open(original_path) as img:
        width, height = img.size

        thumb_img = img.copy()
        thumb_img.thumbnail((420, 420))
        thumb_width, thumb_height = thumb_img.size
        thumb_filename = f"{uid}_thumb.jpg"
        thumb_path = os.path.join(upload_root, "thumb", thumb_filename)
        thumb_img.convert("RGB").save(thumb_path, format="JPEG", quality=82)

        display_img = img.copy()
        display_img.thumbnail((2200, 2200))
        display_width, display_height = display_img.size
        display_filename = f"{uid}_display.jpg"
        display_path = os.path.join(upload_root, "display", display_filename)
        display_img.convert("RGB").save(display_path, format="JPEG", quality=90)

    variants = {
        "thumb": {
            "stored_filename": thumb_filename,
            "width": thumb_width,
            "height": thumb_height,
            "filesize_bytes": os.path.getsize(thumb_path),
        },
        "display": {
            "stored_filename": display_filename,
            "width": display_width,
            "height": display_height,
            "filesize_bytes": os.path.getsize(display_path),
        },
    }

    return {
        "stored_filename": original_filename,
        "filesize_bytes": filesize,
        "checksum": checksum,
        "width": width,
        "height": height,
        "metadata_json": metadata,
        "mime_type": file_storage.mimetype or "image/jpeg",
        "variants": variants,
    }


def get_or_create_anon_voter_id(existing_cookie: str | None) -> str:
    return existing_cookie or uuid.uuid4().hex


def hash_identity(value: str) -> str:
    return hashlib.sha256(value.encode("utf-8")).hexdigest()
