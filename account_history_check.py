import json
import sys
import uuid

import app as umitai


if hasattr(sys.stdout, "reconfigure"):
    sys.stdout.reconfigure(encoding="utf-8")


def main():
    username = f"history_{uuid.uuid4().hex[:8]}"
    password = "testpass123"
    first_message = "номер регистратуры"

    with umitai.app.test_client() as client:
        register_response = client.post(
            "/api/auth/register",
            json={"username": username, "password": password},
        )
        register_payload = register_response.get_json() or {}
        if register_response.status_code != 200 or not register_payload.get("success"):
            print(json.dumps({"ok": False, "step": "register", "payload": register_payload}, ensure_ascii=False))
            return 1

        send_response = client.post("/api/send", json={"text": first_message})
        send_payload = send_response.get_json() or {}
        if send_response.status_code != 200 or not send_payload.get("success"):
            print(json.dumps({"ok": False, "step": "send", "payload": send_payload}, ensure_ascii=False))
            return 1

        client.post("/api/auth/logout")

        login_response = client.post(
            "/api/auth/login",
            json={"username": username, "password": password},
        )
        login_payload = login_response.get_json() or {}
        if login_response.status_code != 200 or not login_payload.get("success"):
            print(json.dumps({"ok": False, "step": "login", "payload": login_payload}, ensure_ascii=False))
            return 1

        messages_response = client.get("/api/messages")
        messages_payload = messages_response.get_json() or {}
        messages = messages_payload.get("messages") or []
        user_messages = [item for item in messages if item.get("sender") == "user"]
        ai_messages = [item for item in messages if item.get("sender") == "ai"]

        ok = (
            messages_response.status_code == 200
            and messages_payload.get("success") is True
            and any(item.get("text") == first_message for item in user_messages)
            and bool(ai_messages)
        )

        print(json.dumps({
            "ok": ok,
            "username": username,
            "messages": len(messages),
            "user_messages": len(user_messages),
            "ai_messages": len(ai_messages),
        }, ensure_ascii=False))
        return 0 if ok else 1


if __name__ == "__main__":
    sys.exit(main())
