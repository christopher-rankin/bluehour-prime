from datetime import datetime

from flask_login import UserMixin
from werkzeug.security import check_password_hash, generate_password_hash

from .extensions import db


class GalleryPermission(db.Model):
    __tablename__ = "gallery_permissions"

    id = db.Column(db.Integer, primary_key=True)
    gallery_id = db.Column(db.Integer, db.ForeignKey("galleries.id"), nullable=False)
    user_id = db.Column(db.Integer, db.ForeignKey("users.id"), nullable=False)
    permission = db.Column(db.String(20), nullable=False, default="view")

    __table_args__ = (db.UniqueConstraint("gallery_id", "user_id", name="uq_gallery_user"),)


class GalleryImage(db.Model):
    __tablename__ = "gallery_images"

    id = db.Column(db.Integer, primary_key=True)
    gallery_id = db.Column(db.Integer, db.ForeignKey("galleries.id"), nullable=False)
    image_id = db.Column(db.Integer, db.ForeignKey("images.id"), nullable=False)
    sort_order = db.Column(db.Integer, nullable=False, default=0)
    caption = db.Column(db.Text, nullable=True)

    __table_args__ = (db.UniqueConstraint("gallery_id", "image_id", name="uq_gallery_image"),)


class User(UserMixin, db.Model):
    __tablename__ = "users"

    id = db.Column(db.Integer, primary_key=True)
    email = db.Column(db.String(255), unique=True, nullable=False, index=True)
    password_hash = db.Column(db.String(255), nullable=False)
    display_name = db.Column(db.String(255), nullable=False)
    role = db.Column(db.String(20), nullable=False, default="user")
    is_active = db.Column(db.Boolean, default=True, nullable=False)
    created_at = db.Column(db.DateTime, default=datetime.utcnow, nullable=False)
    last_login_at = db.Column(db.DateTime, nullable=True)

    owned_galleries = db.relationship("Gallery", back_populates="owner", lazy=True)
    uploaded_images = db.relationship("Image", back_populates="owner", lazy=True)
    comments = db.relationship("Comment", back_populates="user", lazy=True)
    star_ratings = db.relationship("StarRating", back_populates="user", lazy=True)

    def set_password(self, password: str) -> None:
        self.password_hash = generate_password_hash(password)

    def check_password(self, password: str) -> bool:
        return check_password_hash(self.password_hash, password)

    @property
    def is_admin(self) -> bool:
        return self.role == "admin"


class Gallery(db.Model):
    __tablename__ = "galleries"

    id = db.Column(db.Integer, primary_key=True)
    title = db.Column(db.String(255), nullable=False)
    slug = db.Column(db.String(255), unique=True, nullable=False, index=True)
    description = db.Column(db.Text, nullable=True)
    visibility = db.Column(db.String(20), nullable=False, default="public")
    owner_user_id = db.Column(db.Integer, db.ForeignKey("users.id"), nullable=True)
    created_at = db.Column(db.DateTime, default=datetime.utcnow, nullable=False)
    updated_at = db.Column(
        db.DateTime, default=datetime.utcnow, onupdate=datetime.utcnow, nullable=False
    )

    owner = db.relationship("User", back_populates="owned_galleries")
    permissions = db.relationship(
        "GalleryPermission", backref="gallery", cascade="all, delete-orphan", lazy=True
    )
    gallery_images = db.relationship(
        "GalleryImage", backref="gallery", cascade="all, delete-orphan", lazy=True
    )
    metadata_configs = db.relationship(
        "GalleryMetadataConfig",
        backref="gallery",
        cascade="all, delete-orphan",
        lazy=True,
        order_by="GalleryMetadataConfig.sort_order",
    )


class Image(db.Model):
    __tablename__ = "images"

    id = db.Column(db.Integer, primary_key=True)
    owner_user_id = db.Column(db.Integer, db.ForeignKey("users.id"), nullable=False)
    original_filename = db.Column(db.String(255), nullable=False)
    stored_filename = db.Column(db.String(255), nullable=False, unique=True)
    mime_type = db.Column(db.String(120), nullable=False)
    width = db.Column(db.Integer, nullable=True)
    height = db.Column(db.Integer, nullable=True)
    filesize_bytes = db.Column(db.BigInteger, nullable=False)
    checksum = db.Column(db.String(64), nullable=False, index=True)
    metadata_json = db.Column(db.JSON, nullable=True)
    created_at = db.Column(db.DateTime, default=datetime.utcnow, nullable=False)

    owner = db.relationship("User", back_populates="uploaded_images")
    variants = db.relationship(
        "ImageVariant", backref="image", cascade="all, delete-orphan", lazy=True
    )
    gallery_images = db.relationship(
        "GalleryImage", backref="image", cascade="all, delete-orphan", lazy=True
    )
    comments = db.relationship(
        "Comment", backref="image", cascade="all, delete-orphan", lazy=True
    )
    star_ratings = db.relationship(
        "StarRating", backref="image", cascade="all, delete-orphan", lazy=True
    )
    anon_votes = db.relationship(
        "AnonVote", backref="image", cascade="all, delete-orphan", lazy=True
    )


class ImageVariant(db.Model):
    __tablename__ = "image_variants"

    id = db.Column(db.Integer, primary_key=True)
    image_id = db.Column(db.Integer, db.ForeignKey("images.id"), nullable=False)
    variant_type = db.Column(db.String(20), nullable=False)
    stored_filename = db.Column(db.String(255), nullable=False)
    width = db.Column(db.Integer, nullable=False)
    height = db.Column(db.Integer, nullable=False)
    filesize_bytes = db.Column(db.BigInteger, nullable=False)

    __table_args__ = (
        db.UniqueConstraint("image_id", "variant_type", name="uq_image_variant"),
    )


class Comment(db.Model):
    __tablename__ = "comments"

    id = db.Column(db.Integer, primary_key=True)
    image_id = db.Column(db.Integer, db.ForeignKey("images.id"), nullable=False)
    user_id = db.Column(db.Integer, db.ForeignKey("users.id"), nullable=False)
    body = db.Column(db.Text, nullable=False)
    created_at = db.Column(db.DateTime, default=datetime.utcnow, nullable=False)
    updated_at = db.Column(
        db.DateTime, default=datetime.utcnow, onupdate=datetime.utcnow, nullable=False
    )
    is_deleted = db.Column(db.Boolean, default=False, nullable=False)

    user = db.relationship("User", back_populates="comments")


class StarRating(db.Model):
    __tablename__ = "star_ratings"

    id = db.Column(db.Integer, primary_key=True)
    image_id = db.Column(db.Integer, db.ForeignKey("images.id"), nullable=False)
    user_id = db.Column(db.Integer, db.ForeignKey("users.id"), nullable=False)
    rating = db.Column(db.Integer, nullable=False)
    created_at = db.Column(db.DateTime, default=datetime.utcnow, nullable=False)
    updated_at = db.Column(
        db.DateTime, default=datetime.utcnow, onupdate=datetime.utcnow, nullable=False
    )

    user = db.relationship("User", back_populates="star_ratings")

    __table_args__ = (db.UniqueConstraint("image_id", "user_id", name="uq_star_rating"),)


class AnonVote(db.Model):
    __tablename__ = "anon_votes"

    id = db.Column(db.Integer, primary_key=True)
    image_id = db.Column(db.Integer, db.ForeignKey("images.id"), nullable=False)
    vote = db.Column(db.String(10), nullable=False)  # up / down
    fingerprint_hash = db.Column(db.String(64), nullable=False)
    ip_hash = db.Column(db.String(64), nullable=True)
    created_at = db.Column(db.DateTime, default=datetime.utcnow, nullable=False)
    updated_at = db.Column(
        db.DateTime, default=datetime.utcnow, onupdate=datetime.utcnow, nullable=False
    )

    __table_args__ = (
        db.UniqueConstraint(
            "image_id", "fingerprint_hash", name="uq_anon_vote_image_fingerprint"
        ),
    )


class GalleryMetadataConfig(db.Model):
    __tablename__ = "gallery_metadata_config"

    id = db.Column(db.Integer, primary_key=True)
    gallery_id = db.Column(db.Integer, db.ForeignKey("galleries.id"), nullable=False)
    field_key = db.Column(db.String(255), nullable=False)
    display_label = db.Column(db.String(255), nullable=False)
    sort_order = db.Column(db.Integer, nullable=False, default=0)
    is_enabled = db.Column(db.Boolean, nullable=False, default=True)

    __table_args__ = (
        db.UniqueConstraint("gallery_id", "field_key", name="uq_gallery_metadata_field"),
    )
