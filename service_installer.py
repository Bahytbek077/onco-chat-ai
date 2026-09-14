import os


def write_batch(path, content):
    normalized = content.strip().replace("\r\n", "\n").replace("\n", "\r\n") + "\r\n"
    with open(path, "w", encoding="ascii", newline="") as file:
        file.write(normalized)


def service_batch_content(project_dir=None, detached=False):
    cd_target = project_dir if project_dir else "%~dp0"
    if detached:
        return f"""
@echo off
setlocal
cd /d "{cd_target}"
start "" cmd /c start_service.bat
"""

    return f"""
@echo off
setlocal
cd /d "{cd_target}"

for /f "delims=" %%a in ('python -m site --user-site 2^>nul') do set "PYTHON_USER_SITE=%%a"
if defined PYTHON_USER_SITE if exist "%PYTHON_USER_SITE%" set "PYTHONPATH=%PYTHON_USER_SITE%;%PYTHONPATH%"

if not exist "logs" mkdir "logs"
if exist "logs\\umitai_service.log" move /y "logs\\umitai_service.log" "logs\\umitai_service.previous.log" >nul

echo [%date% %time%] Starting Umitai service > "logs\\umitai_service.log"
python run_server.py >> "logs\\umitai_service.log" 2>&1
echo [%date% %time%] Umitai service stopped with code %errorlevel% >> "logs\\umitai_service.log"
"""


def create_batch_script():
    write_batch("start_service.bat", service_batch_content())
    print("Created start_service.bat")


def install_as_startup():
    try:
        current_dir = os.path.dirname(os.path.abspath(__file__))
        startup_folder = os.path.join(
            os.environ["APPDATA"],
            "Microsoft",
            "Windows",
            "Start Menu",
            "Programs",
            "Startup",
        )
        startup_script = os.path.join(startup_folder, "umitai_startup.bat")

        write_batch(startup_script, service_batch_content(current_dir, detached=True))
        print("Added Umitai to Windows startup")
        return True
    except Exception as exc:
        print(f"Failed to add startup script: {exc}")
        return False


def create_desktop_shortcut():
    try:
        import winshell
        from win32com.client import Dispatch

        current_dir = os.path.dirname(os.path.abspath(__file__))
        desktop = winshell.desktop()
        shortcut_path = os.path.join(desktop, "Umitai.lnk")
        target = os.path.join(current_dir, "open_umitai.bat")

        shell = Dispatch("WScript.Shell")
        shortcut = shell.CreateShortCut(shortcut_path)
        shortcut.Targetpath = target
        shortcut.WorkingDirectory = current_dir
        shortcut.IconLocation = "shell32.dll,140"
        shortcut.save()

        print("Created desktop shortcut")
        return True
    except Exception as exc:
        print(f"Failed to create desktop shortcut: {exc}")
        return False


def main():
    print("Installing optional Umitai startup helpers...")
    create_batch_script()
    install_as_startup()
    create_desktop_shortcut()
    print("Startup setup finished")


if __name__ == "__main__":
    main()
