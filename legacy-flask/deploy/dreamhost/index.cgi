#!/usr/bin/env python3
import os
import sys
from pathlib import Path
from wsgiref.handlers import CGIHandler

PUBLIC_ROOT = Path(__file__).resolve().parent
PROJECT_ROOT = PUBLIC_ROOT.parent
VENV_PYTHON = PROJECT_ROOT / "venv" / "bin" / "python3"

# Re-exec under project virtualenv when available.
if VENV_PYTHON.exists() and Path(sys.executable).resolve() != VENV_PYTHON.resolve():
    os.execv(str(VENV_PYTHON), [str(VENV_PYTHON), str(__file__)])

os.environ.setdefault("PYTHON_EGG_CACHE", str(PROJECT_ROOT / ".python-eggs"))
os.environ.setdefault("UPLOAD_ROOT", str(PROJECT_ROOT / "app" / "uploads"))
os.environ.setdefault("FLASK_ENV", "production")

Path(os.environ["PYTHON_EGG_CACHE"]).mkdir(parents=True, exist_ok=True)
Path(os.environ["UPLOAD_ROOT"]).mkdir(parents=True, exist_ok=True)
for sub in ("original", "thumb", "display"):
    (Path(os.environ["UPLOAD_ROOT"]) / sub).mkdir(parents=True, exist_ok=True)

sys.path.insert(0, str(PROJECT_ROOT))

from wsgi import app  # noqa: E402

CGIHandler().run(app)
