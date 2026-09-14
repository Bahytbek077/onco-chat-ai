import argparse
import datetime as dt
import os
import subprocess
import sys
import time
import urllib.error
import urllib.request

from dotenv import load_dotenv


HEALTH_URL = "http://127.0.0.1:{port}/api/health"
LOG_PATH = os.path.join("logs", "umitai_watchdog.log")


def log(message):
    os.makedirs("logs", exist_ok=True)
    timestamp = dt.datetime.now().strftime("%Y-%m-%d %H:%M:%S")
    line = f"[{timestamp}] {message}"
    print(line, flush=True)
    with open(LOG_PATH, "a", encoding="utf-8") as file:
        file.write(line + "\n")


def is_healthy(port, timeout):
    try:
        with urllib.request.urlopen(HEALTH_URL.format(port=port), timeout=timeout) as response:
            return 200 <= response.status < 300
    except (urllib.error.URLError, TimeoutError, OSError):
        return False


def start_server():
    subprocess.Popen(
        ["cmd", "/c", "start_service.bat"],
        cwd=os.path.dirname(os.path.abspath(__file__)),
        creationflags=subprocess.CREATE_NO_WINDOW,
    )


def run_once(port, timeout):
    if is_healthy(port, timeout):
        log(f"Health check OK on port {port}")
        return 0

    log(f"Health check failed on port {port}; starting Umitai")
    start_server()
    time.sleep(6)

    if is_healthy(port, timeout):
        log("Umitai restarted successfully")
        return 0

    log("Umitai restart was attempted, but health check is still failing")
    return 1


def main():
    load_dotenv()
    parser = argparse.ArgumentParser(description="Umitai local health watchdog.")
    parser.add_argument("--loop", action="store_true", help="Keep checking until stopped.")
    parser.add_argument("--interval", type=int, default=60, help="Seconds between loop checks.")
    parser.add_argument("--timeout", type=int, default=5, help="Health request timeout in seconds.")
    args = parser.parse_args()

    port = int(os.environ.get("PORT", "5000"))
    if not args.loop:
        return run_once(port, args.timeout)

    log(f"Watchdog loop started: port={port}, interval={args.interval}s")
    while True:
        run_once(port, args.timeout)
        time.sleep(args.interval)


if __name__ == "__main__":
    sys.exit(main())
