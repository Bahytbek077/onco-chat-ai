import os
import socket
import sys


def add_user_site_to_path():
    try:
        import site

        user_site = site.getusersitepackages()
    except Exception:
        return

    if user_site and os.path.isdir(user_site) and user_site not in sys.path:
        sys.path.insert(0, user_site)


def get_local_ip():
    try:
        with socket.socket(socket.AF_INET, socket.SOCK_DGRAM) as sock:
            sock.connect(("8.8.8.8", 80))
            return sock.getsockname()[0]
    except OSError:
        return "localhost"


def main():
    add_user_site_to_path()

    from app import app

    port = int(os.environ.get("PORT", "5000"))
    ip = get_local_ip()

    print("=" * 50)
    print("Umitai server is running")
    print("=" * 50)
    print(f"Local:   http://127.0.0.1:{port}")
    if ip != "localhost":
        print(f"Network: http://{ip}:{port}")
    print("Press Ctrl+C to stop.")
    print("=" * 50)

    try:
        from waitress import serve
    except ImportError:
        print("waitress is not installed; falling back to Flask development server.")
        app.run(host="0.0.0.0", port=port, debug=False, use_reloader=False)
        return

    serve(app, host="0.0.0.0", port=port, threads=8)


if __name__ == "__main__":
    main()
