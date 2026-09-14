import json
import os
import sys

from dotenv import load_dotenv

import app as umitai


if hasattr(sys.stdout, "reconfigure"):
    sys.stdout.reconfigure(encoding="utf-8")


def main():
    load_dotenv()
    username = os.environ.get("ADMIN_USERNAME")
    password = os.environ.get("ADMIN_PASSWORD")
    if not username or not password:
        print(json.dumps({"ok": False, "error": "ADMIN_USERNAME or ADMIN_PASSWORD is missing"}, ensure_ascii=False))
        return 1

    with umitai.app.test_client() as client:
        unauthorized = client.get("/api/admin/knowledge")
        unauthorized_payload = unauthorized.get_json() or {}
        if unauthorized.status_code != 401 or unauthorized_payload.get("success") is not False:
            print(json.dumps({"ok": False, "step": "unauthorized", "payload": unauthorized_payload}, ensure_ascii=False))
            return 1

        wrong_headers = {"X-Forwarded-For": "203.0.113.10"}
        wrong = client.post(
            "/api/admin/login",
            json={"username": username, "password": "wrong-password"},
            headers=wrong_headers,
        )
        wrong_payload = wrong.get_json() or {}
        if wrong.status_code != 401 or wrong_payload.get("success") is not False:
            print(json.dumps({"ok": False, "step": "wrong_password", "payload": wrong_payload}, ensure_ascii=False))
            return 1

        for _ in range(4):
            client.post(
                "/api/admin/login",
                json={"username": username, "password": "wrong-password"},
                headers=wrong_headers,
            )
        locked = client.post(
            "/api/admin/login",
            json={"username": username, "password": password},
            headers=wrong_headers,
        )
        locked_payload = locked.get_json() or {}
        if locked.status_code != 429 or locked_payload.get("success") is not False:
            print(json.dumps({"ok": False, "step": "rate_limit", "payload": locked_payload}, ensure_ascii=False))
            return 1

        login = client.post("/api/admin/login", json={"username": username, "password": password})
        if login.status_code != 200 or not (login.get_json() or {}).get("success"):
            print(json.dumps({"ok": False, "step": "login", "payload": login.get_json()}, ensure_ascii=False))
            return 1

        listing = client.get("/api/admin/knowledge")
        listing_payload = listing.get_json() or {}
        if listing.status_code != 200 or not listing_payload.get("success"):
            print(json.dumps({"ok": False, "step": "list", "payload": listing_payload}, ensure_ascii=False))
            return 1

        create = client.post(
            "/api/admin/knowledge",
            json={
                "source_key": "clinic",
                "block": "ADMIN_CHECK_TEMP",
                "question": "Временный вопрос проверки",
                "answer": "Временный ответ проверки",
                "variations": ["проверочная формулировка"],
                "key_points": ["проверочный тезис"],
                "priority": 1,
            },
        )
        create_payload = create.get_json() or {}
        entry_id = create_payload.get("entry_id")
        if create.status_code != 200 or not create_payload.get("success") or not entry_id:
            print(json.dumps({"ok": False, "step": "create", "payload": create_payload}, ensure_ascii=False))
            return 1

        update = client.put(
            f"/api/admin/knowledge/clinic/{entry_id}",
            json={
                "block": "ADMIN_CHECK_TEMP",
                "question": "Временный вопрос проверки 2",
                "answer": "Временный ответ проверки 2",
                "variations": ["проверочная формулировка 2"],
                "key_points": ["проверочный тезис 2"],
                "priority": 2,
                "source": "admin_check",
            },
        )
        update_payload = update.get_json() or {}
        if update.status_code != 200 or not update_payload.get("success"):
            print(json.dumps({"ok": False, "step": "update", "payload": update_payload}, ensure_ascii=False))
            return 1

        delete = client.delete(f"/api/admin/knowledge/clinic/{entry_id}")
        delete_payload = delete.get_json() or {}
        if delete.status_code != 200 or not delete_payload.get("success"):
            print(json.dumps({"ok": False, "step": "delete", "payload": delete_payload}, ensure_ascii=False))
            return 1

        print(json.dumps({
            "ok": True,
            "groups": len(listing_payload.get("groups") or []),
            "entries": len(listing_payload.get("entries") or []),
        }, ensure_ascii=False))
        return 0


if __name__ == "__main__":
    sys.exit(main())
