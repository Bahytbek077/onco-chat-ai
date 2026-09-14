import json
import os
import sys

from dotenv import load_dotenv


REQUIRED_FILES = ("knowledge_base.json", "clinic_knowledge_base_v2.json")


if hasattr(sys.stdout, "reconfigure"):
    sys.stdout.reconfigure(encoding="utf-8")


def main():
    load_dotenv()
    errors = []

    secret_key = os.environ.get("SECRET_KEY", "")
    if not secret_key:
        errors.append("SECRET_KEY is missing")
    elif secret_key == "change-this-to-a-long-random-value" or len(secret_key) < 32:
        errors.append("SECRET_KEY is too weak")

    admin_password = os.environ.get("ADMIN_PASSWORD", "")
    admin_username = os.environ.get("ADMIN_USERNAME", "")
    if not admin_username:
        errors.append("ADMIN_USERNAME is missing")
    if not admin_password:
        errors.append("ADMIN_PASSWORD is missing")
    elif admin_password == "change-this-admin-password" or len(admin_password) < 8:
        errors.append("ADMIN_PASSWORD is too weak")

    port = os.environ.get("PORT", "5000")
    try:
        port_number = int(port)
        if not 1 <= port_number <= 65535:
            errors.append("PORT is outside 1..65535")
    except ValueError:
        errors.append("PORT is not an integer")

    database_url = os.environ.get("DATABASE_URL", "sqlite:///database.db")
    if database_url.startswith("sqlite:///"):
        database_path = database_url.replace("sqlite:///", "", 1)
        if not os.path.exists(database_path):
            errors.append(f"SQLite database does not exist: {database_path}")

    for default_path, env_name in (
        ("knowledge_base.json", "KNOWLEDGE_BASE_PATH"),
        ("clinic_knowledge_base_v2.json", "CLINIC_KNOWLEDGE_BASE_PATH"),
    ):
        path = os.environ.get(env_name, default_path)
        if not os.path.exists(path):
            errors.append(f"{env_name} does not exist: {path}")
            continue
        try:
            with open(path, encoding="utf-8") as file:
                json.load(file)
        except Exception as exc:
            errors.append(f"{env_name} is not valid JSON: {exc}")

    result = {
        "ok": not errors,
        "port": port,
        "database_url": database_url,
        "admin_username_configured": bool(admin_username),
        "admin_password_configured": bool(admin_password),
        "knowledge_base_path": os.environ.get("KNOWLEDGE_BASE_PATH", "knowledge_base.json"),
        "clinic_knowledge_base_path": os.environ.get("CLINIC_KNOWLEDGE_BASE_PATH", "clinic_knowledge_base_v2.json"),
        "errors": errors,
    }
    print(json.dumps(result, ensure_ascii=False))
    return 0 if not errors else 1


if __name__ == "__main__":
    sys.exit(main())
