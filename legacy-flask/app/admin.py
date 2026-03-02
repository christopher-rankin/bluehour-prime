from functools import wraps

from flask import Blueprint, abort, flash, redirect, render_template, request, url_for
from flask_login import current_user, login_required

from .extensions import db
from .models import Gallery, GalleryImage, GalleryMetadataConfig, Image, User

admin_bp = Blueprint("admin", __name__, url_prefix="/admin")


DEFAULT_METADATA_FIELDS = [
    ("DateTimeOriginal", "Captured"),
    ("CreateDate", "Created"),
    ("Model", "Camera"),
    ("LensModel", "Lens"),
    ("FNumber", "Aperture"),
    ("ExposureTime", "Shutter"),
    ("ISO", "ISO"),
    ("FocalLength", "Focal Length"),
    ("ImageWidth", "Width"),
    ("ImageHeight", "Height"),
]


def admin_required(view):
    @wraps(view)
    @login_required
    def wrapped(*args, **kwargs):
        if not current_user.is_admin:
            abort(403)
        return view(*args, **kwargs)

    return wrapped


def metadata_field_choices(gallery: Gallery) -> list[tuple[str, str]]:
    labels = {key: label for key, label in DEFAULT_METADATA_FIELDS}

    image_rows = (
        db.session.query(Image.metadata_json)
        .join(GalleryImage, GalleryImage.image_id == Image.id)
        .filter(GalleryImage.gallery_id == gallery.id)
        .all()
    )

    for (payload,) in image_rows:
        if isinstance(payload, dict):
            for key in payload.keys():
                labels.setdefault(key, key)

    existing = GalleryMetadataConfig.query.filter_by(gallery_id=gallery.id).all()
    for row in existing:
        labels.setdefault(row.field_key, row.display_label or row.field_key)

    return sorted(labels.items(), key=lambda item: item[0].lower())


@admin_bp.route("/")
@admin_required
def dashboard():
    return render_template("admin/dashboard.html")


@admin_bp.route("/users")
@admin_required
def users():
    all_users = User.query.order_by(User.created_at.desc()).all()
    return render_template("admin/users.html", users=all_users)


@admin_bp.route("/users/new", methods=["GET", "POST"])
@admin_required
def user_new():
    if request.method == "POST":
        email = request.form.get("email", "").strip().lower()
        display_name = request.form.get("display_name", "").strip()
        password = request.form.get("password", "")
        role = request.form.get("role", "user")

        if not email or not display_name or not password:
            flash("Email, display name, and password are required.", "error")
            return render_template("admin/user_form.html", user=None)

        if User.query.filter_by(email=email).first():
            flash("Email already exists.", "error")
            return render_template("admin/user_form.html", user=None)

        user = User(email=email, display_name=display_name, role=role)
        user.set_password(password)
        db.session.add(user)
        db.session.commit()

        flash("User created.", "success")
        return redirect(url_for("admin.users"))

    return render_template("admin/user_form.html", user=None)


@admin_bp.route("/users/<int:user_id>/edit", methods=["GET", "POST"])
@admin_required
def user_edit(user_id):
    user = User.query.get_or_404(user_id)

    if request.method == "POST":
        email = request.form.get("email", "").strip().lower()
        display_name = request.form.get("display_name", "").strip()
        role = request.form.get("role", "user")
        password = request.form.get("password", "")
        is_active = request.form.get("is_active") == "on"

        if not email or not display_name:
            flash("Email and display name are required.", "error")
            return render_template("admin/user_form.html", user=user)

        existing = User.query.filter(User.email == email, User.id != user.id).first()
        if existing:
            flash("Email already exists.", "error")
            return render_template("admin/user_form.html", user=user)

        user.email = email
        user.display_name = display_name
        user.role = role
        user.is_active = is_active
        if password:
            user.set_password(password)

        db.session.commit()
        flash("User updated.", "success")
        return redirect(url_for("admin.users"))

    return render_template("admin/user_form.html", user=user)


@admin_bp.route("/users/<int:user_id>/remove", methods=["POST"])
@admin_required
def user_remove(user_id):
    user = User.query.get_or_404(user_id)
    if user.id == current_user.id:
        flash("You cannot remove your own account.", "error")
        return redirect(url_for("admin.users"))

    user.is_active = False
    db.session.commit()
    flash("User deactivated.", "success")
    return redirect(url_for("admin.users"))


@admin_bp.route("/galleries")
@admin_required
def galleries():
    all_galleries = Gallery.query.order_by(Gallery.title.asc()).all()
    return render_template("admin/galleries.html", galleries=all_galleries)


@admin_bp.route("/galleries/<int:gallery_id>/metadata", methods=["GET", "POST"])
@admin_required
def gallery_metadata(gallery_id):
    gallery = Gallery.query.get_or_404(gallery_id)
    field_choices = metadata_field_choices(gallery)
    existing_rows = GalleryMetadataConfig.query.filter_by(gallery_id=gallery.id).all()
    existing_by_key = {row.field_key: row for row in existing_rows}

    if request.method == "POST":
        field_keys = request.form.getlist("field_keys")

        for field_key in field_keys:
            enabled = request.form.get(f"enabled__{field_key}") == "on"
            label = request.form.get(f"label__{field_key}", field_key).strip() or field_key
            try:
                sort_order = int(request.form.get(f"sort__{field_key}", "0"))
            except ValueError:
                sort_order = 0

            row = existing_by_key.get(field_key)
            if row is None:
                row = GalleryMetadataConfig(
                    gallery_id=gallery.id,
                    field_key=field_key,
                    display_label=label,
                    sort_order=sort_order,
                    is_enabled=enabled,
                )
                db.session.add(row)
            else:
                row.display_label = label
                row.sort_order = sort_order
                row.is_enabled = enabled

        new_field_key = request.form.get("new_field_key", "").strip()
        new_field_label = request.form.get("new_field_label", "").strip() or new_field_key
        if new_field_key:
            row = existing_by_key.get(new_field_key)
            if row is None:
                db.session.add(
                    GalleryMetadataConfig(
                        gallery_id=gallery.id,
                        field_key=new_field_key,
                        display_label=new_field_label,
                        sort_order=999,
                        is_enabled=True,
                    )
                )

        db.session.commit()
        flash("Metadata display settings saved.", "success")
        return redirect(url_for("admin.gallery_metadata", gallery_id=gallery.id))

    return render_template(
        "admin/gallery_metadata.html",
        gallery=gallery,
        field_choices=field_choices,
        existing_by_key=existing_by_key,
    )
