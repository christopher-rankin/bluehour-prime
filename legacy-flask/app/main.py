import os

from flask import (
    Blueprint,
    abort,
    current_app,
    flash,
    make_response,
    redirect,
    render_template,
    request,
    send_from_directory,
    url_for,
)
from flask_login import current_user, login_required
from sqlalchemy import func

from .extensions import db
from .models import (
    AnonVote,
    Comment,
    Gallery,
    GalleryImage,
    GalleryPermission,
    Image,
    ImageVariant,
    StarRating,
    User,
)
from .utils import (
    allowed_file,
    get_or_create_anon_voter_id,
    hash_identity,
    save_image_and_variants,
    slugify,
)

main_bp = Blueprint("main", __name__)


def can_view_gallery(gallery: Gallery) -> bool:
    if gallery.visibility == "public":
        return True
    if not current_user.is_authenticated:
        return False
    if current_user.is_admin:
        return True
    if gallery.owner_user_id == current_user.id:
        return True
    return any(permission.user_id == current_user.id for permission in gallery.permissions)


def can_manage_gallery(gallery: Gallery) -> bool:
    if not current_user.is_authenticated:
        return False
    if current_user.is_admin:
        return True
    return gallery.owner_user_id == current_user.id


def can_manage_image(image: Image) -> bool:
    if not current_user.is_authenticated:
        return False
    if current_user.is_admin:
        return True
    return image.owner_user_id == current_user.id


def ensure_viewable_or_abort(gallery: Gallery):
    if can_view_gallery(gallery):
        return
    if not current_user.is_authenticated:
        return redirect(url_for("auth.login", next=request.path))
    abort(403)


def find_unique_slug(base: str, gallery_id: int | None = None) -> str:
    raw = slugify(base)
    candidate = raw
    count = 2
    while True:
        existing = Gallery.query.filter_by(slug=candidate).first()
        if existing is None or (gallery_id and existing.id == gallery_id):
            return candidate
        candidate = f"{raw}-{count}"
        count += 1


def manageable_galleries_for_current_user() -> list[Gallery]:
    if not current_user.is_authenticated:
        return []
    if current_user.is_admin:
        return Gallery.query.order_by(Gallery.title.asc()).all()
    return Gallery.query.filter_by(owner_user_id=current_user.id).order_by(Gallery.title.asc()).all()


def metadata_items_for_gallery(image: Image, gallery: Gallery) -> list[tuple[str, str]]:
    payload = image.metadata_json or {}
    if not isinstance(payload, dict):
        return []

    configs = sorted(
        [cfg for cfg in gallery.metadata_configs if cfg.is_enabled], key=lambda cfg: cfg.sort_order
    )
    if not configs:
        return []

    items = []
    for cfg in configs:
        value = payload.get(cfg.field_key)
        if value in (None, ""):
            continue
        items.append((cfg.display_label, str(value)))
    return items


def image_star_summary(image_id: int):
    avg_rating, count = (
        db.session.query(func.avg(StarRating.rating), func.count(StarRating.id))
        .filter(StarRating.image_id == image_id)
        .one()
    )
    if count == 0:
        return None, 0
    return round(float(avg_rating), 2), int(count)


def image_vote_summary(image_id: int):
    up_count = AnonVote.query.filter_by(image_id=image_id, vote="up").count()
    down_count = AnonVote.query.filter_by(image_id=image_id, vote="down").count()
    return up_count, down_count


@main_bp.route("/")
def index():
    galleries = Gallery.query.order_by(Gallery.created_at.desc()).all()
    visible = [gallery for gallery in galleries if can_view_gallery(gallery)]
    return render_template("index.html", galleries=visible)


@main_bp.route("/galleries/new", methods=["GET", "POST"])
@login_required
def new_gallery():
    all_users = User.query.order_by(User.display_name.asc()).all()

    if request.method == "POST":
        title = request.form.get("title", "").strip()
        description = request.form.get("description", "").strip()
        visibility = request.form.get("visibility", "public")
        slug_input = request.form.get("slug", "").strip()
        permitted_user_ids = [int(value) for value in request.form.getlist("permitted_user_ids") if value]

        if not title:
            flash("Gallery title is required.", "error")
            return render_template("gallery_form.html", users=all_users, gallery=None)

        slug = find_unique_slug(slug_input or title)
        gallery = Gallery(
            title=title,
            slug=slug,
            description=description,
            visibility=visibility,
            owner_user_id=current_user.id,
        )
        db.session.add(gallery)
        db.session.flush()

        if visibility == "restricted":
            for user_id in permitted_user_ids:
                if user_id == current_user.id:
                    continue
                db.session.add(
                    GalleryPermission(gallery_id=gallery.id, user_id=user_id, permission="view")
                )

        db.session.commit()
        flash("Gallery created.", "success")
        return redirect(url_for("main.gallery_view", slug=gallery.slug))

    return render_template("gallery_form.html", users=all_users, gallery=None)


@main_bp.route("/galleries/<int:gallery_id>/edit", methods=["GET", "POST"])
@login_required
def edit_gallery(gallery_id):
    gallery = Gallery.query.get_or_404(gallery_id)
    if not can_manage_gallery(gallery):
        abort(403)

    all_users = User.query.order_by(User.display_name.asc()).all()

    if request.method == "POST":
        title = request.form.get("title", "").strip()
        description = request.form.get("description", "").strip()
        visibility = request.form.get("visibility", "public")
        slug_input = request.form.get("slug", "").strip()
        permitted_user_ids = [int(value) for value in request.form.getlist("permitted_user_ids") if value]

        if not title:
            flash("Gallery title is required.", "error")
            return render_template("gallery_form.html", users=all_users, gallery=gallery)

        gallery.title = title
        gallery.description = description
        gallery.visibility = visibility
        gallery.slug = find_unique_slug(slug_input or title, gallery.id)

        GalleryPermission.query.filter_by(gallery_id=gallery.id).delete()
        if visibility == "restricted":
            for user_id in permitted_user_ids:
                if user_id == gallery.owner_user_id:
                    continue
                db.session.add(
                    GalleryPermission(gallery_id=gallery.id, user_id=user_id, permission="view")
                )

        db.session.commit()
        flash("Gallery updated.", "success")
        return redirect(url_for("main.gallery_view", slug=gallery.slug))

    return render_template("gallery_form.html", users=all_users, gallery=gallery)


@main_bp.route("/upload", methods=["GET", "POST"])
@login_required
def upload_images():
    galleries = manageable_galleries_for_current_user()

    if request.method == "POST":
        files = request.files.getlist("images")
        selected_gallery_ids = {int(value) for value in request.form.getlist("gallery_ids") if value}
        manageable_ids = {gallery.id for gallery in galleries}

        if not files:
            flash("Select one or more images.", "error")
            return render_template("upload.html", galleries=galleries)

        created_count = 0
        for file_obj in files:
            if not file_obj or not file_obj.filename:
                continue
            if not allowed_file(file_obj.filename, current_app.config["ALLOWED_EXTENSIONS"]):
                flash(f"Skipped unsupported file: {file_obj.filename}", "warning")
                continue

            try:
                image_data = save_image_and_variants(file_obj, current_app.config["UPLOAD_ROOT"])
            except ValueError as exc:
                flash(f"Skipped {file_obj.filename}: {exc}", "warning")
                continue

            image = Image(
                owner_user_id=current_user.id,
                original_filename=file_obj.filename,
                stored_filename=image_data["stored_filename"],
                mime_type=image_data["mime_type"],
                width=image_data["width"],
                height=image_data["height"],
                filesize_bytes=image_data["filesize_bytes"],
                checksum=image_data["checksum"],
                metadata_json=image_data["metadata_json"],
            )
            db.session.add(image)
            db.session.flush()

            for variant_type, variant_data in image_data["variants"].items():
                db.session.add(
                    ImageVariant(
                        image_id=image.id,
                        variant_type=variant_type,
                        stored_filename=variant_data["stored_filename"],
                        width=variant_data["width"],
                        height=variant_data["height"],
                        filesize_bytes=variant_data["filesize_bytes"],
                    )
                )

            for gallery_id in selected_gallery_ids.intersection(manageable_ids):
                max_order = (
                    db.session.query(func.max(GalleryImage.sort_order))
                    .filter(GalleryImage.gallery_id == gallery_id)
                    .scalar()
                    or 0
                )
                db.session.add(
                    GalleryImage(
                        gallery_id=gallery_id,
                        image_id=image.id,
                        sort_order=max_order + 1,
                    )
                )

            created_count += 1

        db.session.commit()
        flash(f"Uploaded {created_count} image(s).", "success")
        return redirect(url_for("main.library"))

    return render_template("upload.html", galleries=galleries)


@main_bp.route("/library")
@login_required
def library():
    if current_user.is_admin:
        images = Image.query.order_by(Image.created_at.desc()).limit(500).all()
    else:
        images = (
            Image.query.filter_by(owner_user_id=current_user.id)
            .order_by(Image.created_at.desc())
            .limit(500)
            .all()
        )
    return render_template("library.html", images=images)


@main_bp.route("/images/<int:image_id>/thumb")
@login_required
def library_thumb(image_id):
    image = Image.query.get_or_404(image_id)
    if not can_manage_image(image):
        abort(403)

    variant = ImageVariant.query.filter_by(image_id=image.id, variant_type="thumb").first()
    if variant is None:
        abort(404)

    folder = os.path.join(current_app.config["UPLOAD_ROOT"], "thumb")
    return send_from_directory(folder, variant.stored_filename)


@main_bp.route("/images/<int:image_id>/galleries", methods=["GET", "POST"])
@login_required
def manage_image_galleries(image_id):
    image = Image.query.get_or_404(image_id)
    if not can_manage_image(image):
        abort(403)

    galleries = manageable_galleries_for_current_user()
    manageable_ids = {gallery.id for gallery in galleries}

    if request.method == "POST":
        selected_ids = {int(value) for value in request.form.getlist("gallery_ids") if value}
        selected_ids = selected_ids.intersection(manageable_ids)

        existing_links = GalleryImage.query.filter(
            GalleryImage.image_id == image.id,
            GalleryImage.gallery_id.in_(list(manageable_ids) or [0]),
        ).all()
        existing_by_gallery = {link.gallery_id: link for link in existing_links}

        for gallery_id, link in existing_by_gallery.items():
            if gallery_id not in selected_ids:
                db.session.delete(link)

        for gallery_id in selected_ids:
            if gallery_id in existing_by_gallery:
                continue
            max_order = (
                db.session.query(func.max(GalleryImage.sort_order))
                .filter(GalleryImage.gallery_id == gallery_id)
                .scalar()
                or 0
            )
            db.session.add(
                GalleryImage(gallery_id=gallery_id, image_id=image.id, sort_order=max_order + 1)
            )

        db.session.commit()
        flash("Gallery assignments updated.", "success")
        return redirect(url_for("main.library"))

    selected_gallery_ids = {
        link.gallery_id
        for link in GalleryImage.query.filter_by(image_id=image.id).all()
        if link.gallery_id in manageable_ids
    }
    return render_template(
        "image_galleries.html",
        image=image,
        galleries=galleries,
        selected_gallery_ids=selected_gallery_ids,
    )


@main_bp.route("/g/<slug>")
def gallery_view(slug):
    gallery = Gallery.query.filter_by(slug=slug).first_or_404()
    access_failure = ensure_viewable_or_abort(gallery)
    if access_failure is not None:
        return access_failure

    gallery_images = (
        GalleryImage.query.filter_by(gallery_id=gallery.id)
        .order_by(GalleryImage.sort_order.asc(), GalleryImage.id.asc())
        .all()
    )

    metadata_map = {
        item.image_id: metadata_items_for_gallery(item.image, gallery) for item in gallery_images
    }

    return render_template(
        "gallery_view.html",
        gallery=gallery,
        gallery_images=gallery_images,
        metadata_map=metadata_map,
        can_manage_gallery=can_manage_gallery(gallery),
    )


@main_bp.route("/g/<slug>/image/<int:image_id>/<variant_type>")
def image_variant(slug, image_id, variant_type):
    if variant_type not in {"thumb", "display"}:
        abort(404)

    gallery = Gallery.query.filter_by(slug=slug).first_or_404()
    access_failure = ensure_viewable_or_abort(gallery)
    if access_failure is not None:
        return access_failure

    link = GalleryImage.query.filter_by(gallery_id=gallery.id, image_id=image_id).first()
    if link is None:
        abort(404)

    variant = ImageVariant.query.filter_by(image_id=image_id, variant_type=variant_type).first()
    if variant is None:
        abort(404)

    folder = os.path.join(current_app.config["UPLOAD_ROOT"], variant_type)
    return send_from_directory(folder, variant.stored_filename)


@main_bp.route("/g/<slug>/image/<int:image_id>/download")
def download_original(slug, image_id):
    gallery = Gallery.query.filter_by(slug=slug).first_or_404()
    access_failure = ensure_viewable_or_abort(gallery)
    if access_failure is not None:
        return access_failure

    link = GalleryImage.query.filter_by(gallery_id=gallery.id, image_id=image_id).first()
    if link is None:
        abort(404)

    image = link.image
    folder = os.path.join(current_app.config["UPLOAD_ROOT"], "original")
    return send_from_directory(
        folder,
        image.stored_filename,
        as_attachment=True,
        download_name=image.original_filename,
    )


@main_bp.route("/g/<slug>/image/<int:image_id>")
def image_detail(slug, image_id):
    gallery = Gallery.query.filter_by(slug=slug).first_or_404()
    access_failure = ensure_viewable_or_abort(gallery)
    if access_failure is not None:
        return access_failure

    link = GalleryImage.query.filter_by(gallery_id=gallery.id, image_id=image_id).first_or_404()
    image = link.image

    comments = (
        Comment.query.filter_by(image_id=image.id, is_deleted=False)
        .order_by(Comment.created_at.desc())
        .all()
    )
    avg_rating, star_count = image_star_summary(image.id)
    up_count, down_count = image_vote_summary(image.id)

    user_rating = None
    if current_user.is_authenticated:
        existing_rating = StarRating.query.filter_by(
            image_id=image.id, user_id=current_user.id
        ).first()
        if existing_rating:
            user_rating = existing_rating.rating

    metadata_items = metadata_items_for_gallery(image, gallery)

    return render_template(
        "image_detail.html",
        gallery=gallery,
        image=image,
        comments=comments,
        avg_rating=avg_rating,
        star_count=star_count,
        up_count=up_count,
        down_count=down_count,
        user_rating=user_rating,
        metadata_items=metadata_items,
    )


@main_bp.route("/g/<slug>/image/<int:image_id>/comments", methods=["POST"])
@login_required
def add_comment(slug, image_id):
    gallery = Gallery.query.filter_by(slug=slug).first_or_404()
    if not can_view_gallery(gallery):
        abort(403)

    link = GalleryImage.query.filter_by(gallery_id=gallery.id, image_id=image_id).first_or_404()
    body = request.form.get("body", "").strip()
    if not body:
        flash("Comment cannot be empty.", "error")
        return redirect(url_for("main.image_detail", slug=slug, image_id=image_id))

    comment = Comment(image_id=link.image_id, user_id=current_user.id, body=body)
    db.session.add(comment)
    db.session.commit()

    flash("Comment added.", "success")
    return redirect(url_for("main.image_detail", slug=slug, image_id=image_id))


@main_bp.route("/g/<slug>/image/<int:image_id>/star", methods=["POST"])
@login_required
def set_star_rating(slug, image_id):
    gallery = Gallery.query.filter_by(slug=slug).first_or_404()
    if not can_view_gallery(gallery):
        abort(403)

    GalleryImage.query.filter_by(gallery_id=gallery.id, image_id=image_id).first_or_404()

    try:
        rating = int(request.form.get("rating", "0"))
    except ValueError:
        rating = 0

    if rating < 1 or rating > 5:
        flash("Rating must be between 1 and 5.", "error")
        return redirect(url_for("main.image_detail", slug=slug, image_id=image_id))

    row = StarRating.query.filter_by(image_id=image_id, user_id=current_user.id).first()
    if row is None:
        row = StarRating(image_id=image_id, user_id=current_user.id, rating=rating)
        db.session.add(row)
    else:
        row.rating = rating

    db.session.commit()
    flash("Star rating saved.", "success")
    return redirect(url_for("main.image_detail", slug=slug, image_id=image_id))


@main_bp.route("/g/<slug>/image/<int:image_id>/vote", methods=["POST"])
def set_anon_vote(slug, image_id):
    gallery = Gallery.query.filter_by(slug=slug).first_or_404()
    access_failure = ensure_viewable_or_abort(gallery)
    if access_failure is not None:
        return access_failure

    if current_user.is_authenticated:
        flash("Use star ratings while logged in.", "info")
        return redirect(url_for("main.image_detail", slug=slug, image_id=image_id))

    GalleryImage.query.filter_by(gallery_id=gallery.id, image_id=image_id).first_or_404()

    vote = request.form.get("vote", "").strip().lower()
    if vote not in {"up", "down"}:
        flash("Invalid vote.", "error")
        return redirect(url_for("main.image_detail", slug=slug, image_id=image_id))

    anon_cookie = request.cookies.get("anon_voter_id")
    anon_voter_id = get_or_create_anon_voter_id(anon_cookie)
    fingerprint_hash = hash_identity(anon_voter_id)
    ip_hash = hash_identity(request.remote_addr or "") if request.remote_addr else None

    row = AnonVote.query.filter_by(image_id=image_id, fingerprint_hash=fingerprint_hash).first()
    if row is None:
        row = AnonVote(
            image_id=image_id,
            vote=vote,
            fingerprint_hash=fingerprint_hash,
            ip_hash=ip_hash,
        )
        db.session.add(row)
    else:
        row.vote = vote
        row.ip_hash = ip_hash

    db.session.commit()

    response = make_response(redirect(url_for("main.image_detail", slug=slug, image_id=image_id)))
    if anon_cookie is None:
        response.set_cookie(
            "anon_voter_id",
            anon_voter_id,
            max_age=60 * 60 * 24 * 365,
            httponly=True,
            samesite="Lax",
        )
    return response
