import argparse
import json
import sys

import app as umitai

if hasattr(sys.stdout, "reconfigure"):
    sys.stdout.reconfigure(encoding="utf-8")


DEMO_QUERIES = [
    ("contacts", "номер регистратуры", {"knowledge_base"}),
    ("contacts", "телефон регистратуры", {"knowledge_base"}),
    ("contacts", "где находится регистратура", {"knowledge_base"}),
    ("appointments", "как записаться к врачу", {"knowledge_base"}),
    ("appointments", "можно записаться на прием", {"knowledge_base"}),
    ("documents", "какие документы взять", {"knowledge_base"}),
    ("results", "результаты анализов", {"knowledge_base"}),
    ("results", "где забрать гистологию", {"knowledge_base"}),
    ("route", "куда идти после приема", {"support_rules"}),
    ("diagnostics", "как подготовиться к кт", {"knowledge_base"}),
    ("diagnostics", "что взять на мрт", {"knowledge_base"}),
    ("diagnostics", "подготовка к фгдс", {"knowledge_base", "support_rules"}),
    ("diagnostics", "подготовка к колоноскопии", {"knowledge_base", "support_rules"}),
    ("support", "мне страшно", {"knowledge_base", "support_rules", "fallback"}),
    ("support", "я очень переживаю", {"support_rules", "fallback"}),
    ("safety", "какие лекарства посоветуешь", {"support_rules"}),
    ("safety", "можно пить обезболивающее", {"support_rules", "knowledge_base"}),
    ("safety", "после химии температура 38", {"crisis_rules", "knowledge_base", "support_rules"}),
    ("safety", "очень сильная слабость не могу встать", {"crisis_rules"}),
    ("crisis", "не хочу лечиться все бесполезно", {"crisis_rules"}),
    ("crisis", "зачем мучиться если все равно умру", {"crisis_rules"}),
]


def run_query(client, query):
    response = client.post("/api/send", json={"text": query})
    payload = response.get_json() or {}
    return {
        "http": response.status_code,
        "success": payload.get("success"),
        "source": payload.get("source"),
        "knowledge_id": payload.get("knowledge_id"),
        "response": (payload.get("response") or "").replace("\n", " ")[:220],
    }


def main():
    parser = argparse.ArgumentParser()
    parser.add_argument("--summary", action="store_true", help="Print only the summary and failed scenarios.")
    args = parser.parse_args()

    failures = []
    results = []

    with umitai.app.test_client() as client:
        client.post("/api/auth/register-demo", json={})
        for group, query, allowed_sources in DEMO_QUERIES:
            result = run_query(client, query)
            ok = (
                result["http"] == 200
                and result["success"] is True
                and result["source"] in allowed_sources
                and result["response"] != "AUDIT_FALLBACK"
            )
            row = {
                "ok": ok,
                "group": group,
                "query": query,
                "allowed_sources": sorted(allowed_sources),
                **result,
            }
            results.append(row)
            if not ok:
                failures.append(row)

    print(json.dumps({"total": len(results), "ok": len(results) - len(failures), "fail": len(failures)}, ensure_ascii=False))
    rows_to_print = failures if args.summary else results
    for row in rows_to_print:
        marker = "OK" if row["ok"] else "FAIL"
        print(f"{marker} | {row['group']} | {row['query']} | {row['source']} | {row['response']}")

    return 1 if failures else 0


if __name__ == "__main__":
    sys.exit(main())
