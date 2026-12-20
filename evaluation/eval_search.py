"""Search evaluation for the Lessons-learned assistant.

Runs the real page in a headless browser, types each test problem into
"What problem are you facing?", and checks where the correct lesson lands
among the (at most 4) suggestions the tool shows.

Usage:  python3 eval_search.py PATH/TO/index.html [test_queries.json]
Needs:  pip install playwright && playwright install chromium
Writes: results_<lang>.csv and summary.md next to this script.
Starts from a clean browser, so only the built-in library is searched.
"""
import csv, json, sys, pathlib
from playwright.sync_api import sync_playwright

HERE = pathlib.Path(__file__).parent
page_file = pathlib.Path(sys.argv[1]).resolve()
tests = json.load(open(sys.argv[2] if len(sys.argv) > 2 else HERE / "test_queries.json", encoding="utf-8"))

def run(lang):
    rows = []
    with sync_playwright() as p:
        b = p.chromium.launch()
        ctx = b.new_context()
        ctx.add_init_script(f"try{{localStorage.setItem('llt_v3_l','{lang}')}}catch(e){{}}")
        g = ctx.new_page()
        g.route("**/*", lambda r: r.continue_() if r.request.url.startswith("file") else r.abort())
        g.goto(page_file.as_uri() + "#home")
        g.wait_for_timeout(300)
        id2title = {x["id"]: x["title"] for x in g.evaluate("JSON.parse(localStorage.getItem('llt_v3')).items")}
        for t in tests:
            g.fill("#q", t[lang]); g.evaluate("document.getElementById('qd').value=''")
            g.click("#t_find"); g.wait_for_timeout(30)
            hits = g.eval_on_selector_all("#res .hit", "hs=>hs.map(h=>[h.querySelector('h3 a').getAttribute('href').slice(3),h.querySelector('.meta').textContent])")
            titles = [id2title.get(i, "?") for i, _ in hits]
            gold = t["gold_title"][lang]
            rank = titles.index(gold) + 1 if gold in titles else 0
            rows.append({"id": t["id"], "query": t[lang], "gold": gold, "rank": rank,
                         "top1": titles[0] if titles else "", "shown": len(titles),
                         "suggestions": " | ".join(titles)})
        b.close()
    return rows

def stats(rows):
    n = len(rows)
    h1 = sum(r["rank"] == 1 for r in rows); h3 = sum(1 <= r["rank"] <= 3 for r in rows)
    mrr = sum(1 / r["rank"] for r in rows if r["rank"]) / n
    none = sum(r["shown"] == 0 for r in rows)
    return {"n": n, "hit1": h1, "hit3": h3, "miss": n - sum(r["rank"] > 0 for r in rows), "mrr": mrr, "none": none}

md = ["# Search evaluation", "", f"Page: `{page_file.name}` · {len(tests)} test problems per language · library only", "",
      "| Language | Correct lesson first | Correct lesson in top 3 | Not shown at all | MRR | No suggestion |", "|---|---|---|---|---|---|"]
for lang in ("fa", "en"):
    rows = run(lang)
    with open(HERE / f"results_{lang}.csv", "w", newline="", encoding="utf-8-sig") as f:
        w = csv.DictWriter(f, fieldnames=list(rows[0])); w.writeheader(); w.writerows(rows)
    s = stats(rows); pc = lambda k: f"{s[k]}/{s['n']} ({100*s[k]/s['n']:.0f}%)"
    md.append(f"| {lang} | {pc('hit1')} | {pc('hit3')} | {pc('miss')} | {s['mrr']:.2f} | {pc('none')} |")
    print(lang, s)
md += ["", "MRR: mean of 1/rank of the correct lesson (0 when it is not shown); 1.00 means always first.",
       "Per-problem details: results_fa.csv, results_en.csv."]
(HERE / "summary.md").write_text("\n".join(md) + "\n", encoding="utf-8")
print("\n".join(md))
