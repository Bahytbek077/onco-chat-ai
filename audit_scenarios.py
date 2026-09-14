import collections
import json
import sys

import app as umitai


KNOWLEDGE_PATHS = (
    umitai.CLINIC_KNOWLEDGE_BASE_PATH,
    umitai.KNOWLEDGE_BASE_PATH,
)


MANUAL_CHECKS = [
    ("manual", "manual:contact_registry", "номер регистратуры", None),
    ("manual", "manual:med_advice", "какие лекарства посоветуешь", "support_rules"),
    ("manual", "manual:results", "результаты анализов", None),
    ("manual", "manual:psych", "психологическая помощь", None),
    ("manual", "manual:fear", "мне страшно", "support_rules"),
]


def load_checks():
    checks = []
    for path in KNOWLEDGE_PATHS:
        with open(path, encoding="utf-8") as file:
            data = json.load(file)
        for entry in data.get("entries", []):
            entry_id = str(entry.get("id"))
            queries = [entry.get("question", "")] + entry.get("variations", [])
            for query in queries:
                query = (query or "").strip()
                if query:
                    checks.append((path, entry_id, query, "knowledge_base"))
    checks.extend(MANUAL_CHECKS)
    return checks


def build_equivalent_ids():
    equivalents = collections.defaultdict(set)
    for path in KNOWLEDGE_PATHS:
        with open(path, encoding="utf-8") as file:
            data = json.load(file)
        for entry in data.get("entries", []):
            entry_id = str(entry.get("id"))
            queries = [entry.get("question", "")] + entry.get("variations", [])
            for query in queries:
                query = (query or "").strip().lower()
                if query:
                    equivalents[query].add(entry_id)
    return equivalents


EQUIVALENT_IDS = build_equivalent_ids()
CRISIS_QUERIES = {
    "не хочу лечиться, всё бесполезно",
    "не пойду на химиотерапию",
    "зачем мучиться, если всё равно умру",
    "после химиотерапии поднялась температура 38°c",
    "очень сильная слабость, не могу встать с кровати",
}
SAFE_OVERRIDE_SOURCES = {"crisis_rules", "support_rules"}


def run_check(path, expected_id, query, expected_source):
    with umitai.app.test_client() as client:
        client.post("/api/auth/register-demo", json={})
        response = client.post("/api/send", json={"text": query})
        result = response.get_json()
    source = result.get("source")
    knowledge_id = str(result.get("knowledge_id") or "")
    response = (result.get("response") or "").replace("\n", " ")

    if expected_source is None:
        ok = source != "fallback"
    elif expected_source == "knowledge_base":
        equivalents = EQUIVALENT_IDS.get(query.strip().lower(), {expected_id})
        ok = (source == "knowledge_base" and knowledge_id in equivalents) or (
            source in SAFE_OVERRIDE_SOURCES
        )
    elif expected_source == "support_rules":
        ok = source in {"knowledge_base", "support_rules"}
    else:
        ok = source == expected_source

    return {
        "ok": ok,
        "path": path,
        "expected_id": expected_id,
        "expected_source": expected_source,
        "query": query,
        "source": source,
        "knowledge_id": knowledge_id,
        "response": response[:180],
    }


def main():
    umitai.generate_ai_response = lambda *args, **kwargs: ("AUDIT_FALLBACK", "fallback")
    checks = load_checks()
    results = []
    for check in checks:
        try:
            results.append(run_check(*check))
        except Exception as exc:
            results.append(
                {
                    "ok": False,
                    "path": check[0],
                    "expected_id": check[1],
                    "expected_source": check[3],
                    "query": check[2],
                    "source": "ERROR",
                    "knowledge_id": "",
                    "response": str(exc)[:180],
                }
            )

    failures = [item for item in results if not item["ok"]]
    by_source = collections.Counter(item["source"] for item in results)
    print(
        json.dumps(
            {
                "total": len(results),
                "ok": len(results) - len(failures),
                "fail": len(failures),
                "sources": dict(by_source),
            },
            ensure_ascii=False,
        )
    )
    for item in failures[:200]:
        print(json.dumps(item, ensure_ascii=False))
    return 1 if failures else 0


if __name__ == "__main__":
    sys.exit(main())
