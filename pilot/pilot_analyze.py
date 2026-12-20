"""Pilot analysis for the Lessons-learned assistant.

Put every participant's "pilot_*.json" report (from My profile > Export my pilot report)
into one folder, then run:

    python3 pilot_analyze.py FOLDER

Writes into FOLDER: pilot_summary.md, pilot_searches.csv, pilot_votes.csv, pilot_lessons.csv.
Only the standard library is needed.
"""
import csv, json, sys, pathlib, datetime
from collections import defaultdict

folder = pathlib.Path(sys.argv[1] if len(sys.argv) > 1 else ".")
reports = {}
for f in sorted(folder.glob("*.json")):
    try:
        d = json.load(open(f, encoding="utf-8"))
    except Exception:
        continue
    if d.get("kind") != "lessons-pilot-report":
        continue
    name = d["participant"]["name"]
    if name not in reports or d["exported"] > reports[name]["exported"]:   # keep each person's latest file
        reports[name] = d
if not reports:
    sys.exit("No pilot reports found in " + str(folder))

def day(ts): return datetime.datetime.fromtimestamp(ts / 1000).date()
pct = lambda a, b: f"{100*a/b:.0f}%" if b else "–"

people, searches, votes, lessons = [], [], [], []
by_rank = defaultdict(lambda: [0, 0])          # rank -> [useful, rated]
for name, d in reports.items():
    ev, titles = d["events"], d.get("titles", {})
    title = lambda i: titles.get(i, {}).get("title", "?")
    s = [e for e in ev if e["type"] == "search"]
    v = [e for e in ev if e["type"] == "vote"]
    rated = {(e.get("q"), e["item"]) for e in v}
    for e in s:
        res = e.get("res", [])
        searches.append({"participant": name, "date": str(day(e["ts"])), "query": e["q"], "suggestions": len(res),
                         "top1": title(res[0][0]) if res else "", "top1_match_%": res[0][1] if res else "",
                         "rated": sum((e["q"], i) in rated for i, _ in res)})
    for e in v:
        votes.append({"participant": name, "query": e.get("q", ""), "lesson": title(e["item"]),
                      "library": titles.get(e["item"], {}).get("library", ""), "rank": e.get("rank", 0),
                      "useful": 1 if e["val"] == "u" else 0})
        if e.get("rank"):
            by_rank[e["rank"]][1] += 1; by_rank[e["rank"]][0] += e["val"] == "u"
    for it in d.get("lessons", []):
        lessons.append({"participant": name, "title": it["title"], "domain": it.get("area_path", ""),
                        "tags": "; ".join(it.get("tags", [])), "classes": "; ".join(it.get("classes", [])),
                        "date": it.get("date", "")})
    days = sorted({day(e["ts"]) for e in ev})
    useful = sum(e["val"] == "u" for e in v)
    people.append({"name": name, "unit": d["participant"].get("unit", ""), "active_days": len(days),
                   "first": str(days[0]) if days else "", "last": str(days[-1]) if days else "",
                   "searches": len(s), "with_suggestion": sum(1 for e in s if e.get("res")),
                   "votes": len(v), "useful": useful,
                   "recorded": sum(e["type"] == "record" for e in ev), "views": sum(e["type"] == "view" for e in ev),
                   "follows": sum(e["type"] == "follow" and e.get("on") for e in ev),
                   "likes": sum(e["type"] == "like" and e.get("on") for e in ev),
                   "comments": sum(e["type"] == "comment" for e in ev)})

def write(name, rows):
    if not rows: return
    with open(folder / name, "w", newline="", encoding="utf-8-sig") as f:
        w = csv.DictWriter(f, fieldnames=list(rows[0])); w.writeheader(); w.writerows(rows)
write("pilot_searches.csv", searches); write("pilot_votes.csv", votes); write("pilot_lessons.csv", lessons)

T = lambda k: sum(p[k] for p in people)
n_s, n_ws, n_v, n_u = T("searches"), T("with_suggestion"), T("votes"), T("useful")
md = ["# Pilot summary", "",
      f"{len(people)} participants · {T('recorded')} lessons recorded · {n_s} searches · {n_v} suggestions rated", "",
      "| Measure | Result |", "|---|---|",
      f"| Suggestions rated useful | {n_u} of {n_v} ({pct(n_u, n_v)}) |",
      f"| Searches that returned at least one suggestion | {n_ws} of {n_s} ({pct(n_ws, n_s)}) |",
      f"| Lessons recorded per participant | {T('recorded')/len(people):.1f} |",
      f"| Searches per participant | {n_s/len(people):.1f} |",
      f"| Active days per participant | {T('active_days')/len(people):.1f} |",
      f"| Follows / likes / comments | {T('follows')} / {T('likes')} / {T('comments')} |", "",
      "## Useful rate by position of the suggestion", "", "| Position | Rated | Useful |", "|---|---|---|"]
md += [f"| {k} | {by_rank[k][1]} | {pct(by_rank[k][0], by_rank[k][1])} |" for k in sorted(by_rank)]
md += ["", "## Participants", "", "| Name | Unit | Active days | Searches | Rated | Useful | Recorded |", "|---|---|---|---|---|---|---|"]
md += [f"| {p['name']} | {p['unit']} | {p['active_days']} | {p['searches']} | {p['votes']} | {pct(p['useful'], p['votes'])} | {p['recorded']} |" for p in people]
none = [x for x in searches if not x["suggestions"]]
if none:
    md += ["", "## Searches with no suggestion", ""] + [f"- {x['query']} ({x['participant']})" for x in none]
md += ["", "Details: pilot_searches.csv, pilot_votes.csv, pilot_lessons.csv.",
       "Participants' searches can also be used as unseen test problems for eval_search.py."]
(folder / "pilot_summary.md").write_text("\n".join(md) + "\n", encoding="utf-8")
print("\n".join(md))
