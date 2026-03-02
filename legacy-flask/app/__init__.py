import os
from pathlib import Path

from dotenv import load_dotenv
from flask import Flask

from config import Config

from .extensions import db, login_manager


def create_app():
    project_root = Path(__file__).resolve().parent.parent
    load_dotenv(project_root / ".env")

    app = Flask(__name__)
    app.config.from_object(Config)

    db.init_app(app)
    login_manager.init_app(app)

    upload_root = app.config["UPLOAD_ROOT"]
    for sub in ("original", "thumb", "display"):
        os.makedirs(os.path.join(upload_root, sub), exist_ok=True)

    from . import models

    @login_manager.user_loader
    def load_user(user_id):
        return models.User.query.get(int(user_id))

    @app.cli.command("init-db")
    def init_db_command():
        db.create_all()
        print("Database tables created.")

    from .auth import auth_bp
    from .main import main_bp
    from .admin import admin_bp

    app.register_blueprint(auth_bp)
    app.register_blueprint(main_bp)
    app.register_blueprint(admin_bp)

    return app
