# Umitai Demo Runbook

For the short presentation script, use `DEMO_PACKAGE.md`.

## Before The Demo

1. Make sure this PC and the second PC are connected to the same Wi-Fi network.
2. Make sure `.env` exists. If it is missing, copy `.env.example` to `.env` and set `SECRET_KEY`.
3. Run `setup_firewall.bat` once as administrator.
4. Start Umitai with `start.bat`.
5. Check the local page:

   `http://127.0.0.1:5000/`

6. Open the network address from the second PC:

   `http://<THIS_PC_IP>:5000/`

The current PC IP can change after reconnecting Wi-Fi. Use `demo_check.bat` to print the current address.

The first screen at `http://<THIS_PC_IP>:5000/` is the chat itself:

- `Авторизоваться` opens login for a patient account with saved history;
- `Зарегистрироваться` creates a patient account.

## Quick Health Check

Run:

```bat
demo_check.bat
```

For a non-interactive check:

```bat
demo_check.bat --no-pause
```

Expected result:

- config check returns `"ok": true`;
- scenario audit shows `ok` equals `total`;
- health check returns `HTTP 200`;
- firewall rule `Umitai Flask 5000` is enabled.

## Backup And Cleanup

Create a local backup before data changes:

```bat
backup_data.bat
```

Check how much demo/test data can be cleaned:

```bat
cleanup_demo_data.bat
```

Apply cleanup after reviewing the dry-run:

```bat
cleanup_demo_data.bat --apply
```

Cleanup removes only local demo/test users whose `user_id` starts with `DEMO_`, `history_`, or `ui_`, plus their conversations and route appointments.

List available backups:

```bat
restore_backup.bat
```

Restore a full backup:

```bat
restore_backup.bat 20260904_084930
```

Restore only one file:

```bat
restore_backup.bat 20260904_084930 database.db
restore_backup.bat admin_20260904_095248 clinic_knowledge_base_v2.json
```

Restore creates a `backups\pre_restore_<timestamp>` safety copy before replacing any file.

## Main Demo Path

Use these examples to show that database scenarios answer predictably:

- `номер регистратуры`
- `где находится регистратура`
- `какие лекарства посоветуешь`
- `болит после химиотерапии`
- `как записаться к врачу`

For medicine advice, Umitai should not recommend a specific drug. It should explain that medicines must be selected by a doctor and direct the patient to safe next steps.

## If The Second PC Does Not Open

1. Confirm both devices are on the same Wi-Fi.
2. Confirm the address uses this PC IP, not `127.0.0.1`.
3. Run `demo_check.bat`.
4. If the firewall rule is missing, run `setup_firewall.bat` as administrator.
5. If the Wi-Fi network is marked Public in Windows, switch it to Private or allow the rule for Public networks separately.

## Normal Stop

Close the server window or press `Ctrl+C` in it.

## Optional Windows Startup

Run once:

```bat
install_service.bat
```

This creates:

- `start_service.bat` for background-style startup;
- a Windows Startup entry;
- a desktop shortcut when optional shortcut dependencies are available.

Service logs are written to:

```text
logs\umitai_service.log
```

To inspect the latest service log:

```bat
view_logs.bat
```

## Watchdog Restart

Run once as administrator:

```bat
install_watchdog_task.bat
```

This installs or replaces a Windows scheduled task named `Umitai Watchdog`. After Windows logon it runs `watchdog_loop.bat`, checks `/api/health` every 60 seconds, and starts Umitai again if the health check fails.

The installer uses `install_watchdog_task.ps1` internally so the task has the correct project folder, highest available privileges, no execution time limit, and a restart policy.

Manual one-time check:

```bat
watchdog_check.bat
```

Check the Windows scheduled task configuration:

```bat
watchdog_task_check.bat
```

Watchdog logs are written to:

```text
logs\umitai_watchdog.log
```

## Knowledge Admin

Open from the chat header with `Админ`, or use:

```text
http://127.0.0.1:5000/admin
```

Use `ADMIN_USERNAME` and `ADMIN_PASSWORD` from `.env`.

The editor is organized as a funnel:

- left column: knowledge blocks/stages;
- middle column: questions inside the selected block;
- right column: answer editor, variations, key points, priority.

Every save/delete creates a backup copy of the changed JSON file in `backups\admin_<timestamp>`.
