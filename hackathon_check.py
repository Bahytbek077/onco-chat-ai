"""Run demo checks using disposable data, without changing the local database."""
import os
from pathlib import Path
import shutil
import subprocess
import sys
import tempfile


def main():
    root = Path(__file__).resolve().parent
    with tempfile.TemporaryDirectory(prefix="umitai-check-") as temporary:
        workspace = Path(temporary)
        env = os.environ.copy()
        env.update(
            SECRET_KEY="isolated-check-secret-key-at-least-32-characters",
            ADMIN_USERNAME="check_admin",
            ADMIN_PASSWORD="isolated-check-password",
            DATABASE_URL="sqlite:///" + (workspace / "check.db").as_posix(),
            PYTHONIOENCODING="utf-8",
            PYTHONPATH=str(root),
        )
        for name, variable in (
            ("knowledge_base.json", "KNOWLEDGE_BASE_PATH"),
            ("clinic_knowledge_base_v2.json", "CLINIC_KNOWLEDGE_BASE_PATH"),
        ):
            shutil.copy2(root / name, workspace / name)
            env[variable] = str(workspace / name)
        smoke = """
import app
with app.app.test_client() as client:
    for path in ('/', '/chat', '/admin', '/api/health'):
        assert client.get(path).status_code == 200, path
    conn = app.get_db_connection()
    conn.execute("INSERT INTO users (user_id, username, session_id) VALUES (?, ?, ?)", ('legacy', 'legacy', 'legacy-session'))
    conn.commit()
    conn.close()
    assert client.post('/api/auth/login', json={'username': 'legacy', 'password': 'anything'}).status_code == 401
print('Page rendering, health and legacy login: OK')
"""
        commands = [[sys.executable, "-c", smoke]]
        commands += [[sys.executable, str(root / name)] for name in (
            "config_check.py", "audit_scenarios.py", "account_history_check.py", "admin_check.py",
        )]
        for command in commands:
            result = subprocess.run(command, cwd=workspace, env=env)
            if result.returncode:
                return result.returncode
    print("All hackathon checks passed; temporary data removed.")
    return 0


if __name__ == "__main__":
    sys.exit(main())
