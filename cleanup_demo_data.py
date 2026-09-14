import argparse
import json
import sqlite3
import sys


DEMO_PREFIXES = ("DEMO_%", "history_%", "ui_%")


if hasattr(sys.stdout, "reconfigure"):
    sys.stdout.reconfigure(encoding="utf-8")


def count_rows(conn, table):
    total = 0
    for prefix in DEMO_PREFIXES:
        total += conn.execute(
            f"SELECT COUNT(*) FROM {table} WHERE user_id LIKE ?",
            (prefix,),
        ).fetchone()[0]
    return total


def delete_rows(conn, table):
    total = 0
    for prefix in DEMO_PREFIXES:
        cursor = conn.execute(
            f"DELETE FROM {table} WHERE user_id LIKE ?",
            (prefix,),
        )
        total += cursor.rowcount
    return total


def main():
    parser = argparse.ArgumentParser(description="Clean Umitai demo/test data from local SQLite database.")
    parser.add_argument("--apply", action="store_true", help="Actually delete demo/test data. Default is dry-run.")
    args = parser.parse_args()

    conn = sqlite3.connect("database.db")
    try:
        before = {
            "users": count_rows(conn, "users"),
            "conversations": count_rows(conn, "conversations"),
            "appointments": count_rows(conn, "appointments"),
        }

        result = {
            "mode": "apply" if args.apply else "dry-run",
            "prefixes": DEMO_PREFIXES,
            "before": before,
        }

        if args.apply:
            deleted = {
                "appointments": delete_rows(conn, "appointments"),
                "conversations": delete_rows(conn, "conversations"),
                "users": delete_rows(conn, "users"),
            }
            conn.commit()
            result["deleted"] = deleted
            result["after"] = {
                "users": count_rows(conn, "users"),
                "conversations": count_rows(conn, "conversations"),
                "appointments": count_rows(conn, "appointments"),
            }
        else:
            result["hint"] = "Run cleanup_demo_data.bat --apply after backup to delete these rows."

        print(json.dumps(result, ensure_ascii=False))
        return 0
    finally:
        conn.close()


if __name__ == "__main__":
    sys.exit(main())
