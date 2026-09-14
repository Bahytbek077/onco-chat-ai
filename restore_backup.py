import argparse
import json
import os
import shutil
import sys


RESTORABLE_FILES = (
    "database.db",
    "knowledge_base.json",
    "clinic_knowledge_base_v2.json",
    "DEMO.md",
)


if hasattr(sys.stdout, "reconfigure"):
    sys.stdout.reconfigure(encoding="utf-8")


def backup_dirs():
    root = "backups"
    if not os.path.isdir(root):
        return []
    dirs = []
    for name in os.listdir(root):
        path = os.path.join(root, name)
        if os.path.isdir(path):
            files = [file for file in RESTORABLE_FILES if os.path.exists(os.path.join(path, file))]
            if files:
                dirs.append({
                    "name": name,
                    "path": path,
                    "files": files,
                    "mtime": os.path.getmtime(path),
                })
    return sorted(dirs, key=lambda item: item["mtime"], reverse=True)


def create_safety_backup():
    import datetime as dt

    stamp = dt.datetime.now().strftime("%Y%m%d_%H%M%S")
    path = os.path.join("backups", f"pre_restore_{stamp}")
    os.makedirs(path, exist_ok=True)
    copied = []
    for file in RESTORABLE_FILES:
        if os.path.exists(file):
            shutil.copy2(file, os.path.join(path, file))
            copied.append(file)
    return {"path": path, "files": copied}


def restore(name, files):
    source_dir = os.path.join("backups", name)
    if not os.path.isdir(source_dir):
        raise FileNotFoundError(f"Backup was not found: {name}")

    available = [file for file in RESTORABLE_FILES if os.path.exists(os.path.join(source_dir, file))]
    if not available:
        raise FileNotFoundError(f"Backup has no restorable files: {name}")

    selected = available if not files else [file for file in files if file in available]
    missing = [] if not files else [file for file in files if file not in available]
    if missing:
        raise FileNotFoundError(f"Requested files are missing in backup {name}: {', '.join(missing)}")

    safety_backup = create_safety_backup()
    for file in selected:
        shutil.copy2(os.path.join(source_dir, file), file)
    return {"backup": name, "restored": selected, "safety_backup": safety_backup}


def main():
    parser = argparse.ArgumentParser(description="List or restore Umitai backups.")
    parser.add_argument("--list", action="store_true", help="List available backups.")
    parser.add_argument("--backup", help="Backup directory name to restore.")
    parser.add_argument("--file", action="append", choices=RESTORABLE_FILES, help="Restore only this file. Can be repeated.")
    args = parser.parse_args()

    if args.list or not args.backup:
        dirs = backup_dirs()
        print(json.dumps({"backups": [{k: v for k, v in item.items() if k != "mtime"} for item in dirs]}, ensure_ascii=False))
        return 0

    result = restore(args.backup, args.file or [])
    print(json.dumps(result, ensure_ascii=False))
    return 0


if __name__ == "__main__":
    try:
        sys.exit(main())
    except Exception as exc:
        print(json.dumps({"ok": False, "error": str(exc)}, ensure_ascii=False))
        sys.exit(1)
