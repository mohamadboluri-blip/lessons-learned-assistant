<img src="logo.svg" width="72" alt="Lessons-learned assistant logo">

# Lessons-learned assistant

A bilingual (Persian / English) web tool that helps logistics and manufacturing teams **record lessons learned, find them again when a similar problem comes up, and have relevant new knowledge pushed to the right people.**

**Live demo:** https://mohamadboluri-blip.github.io/lessons-learned-assistant/llt/ (soon also https://mohamadboluri.ir/llt/)
(Replace with your own address after you turn on GitHub Pages.)

![Home: describe a problem and get similar past lessons](docs/home_en.png)

## The problem it addresses

In plants, the same problems come back: a wrongly oriented part at the line stand, an empty bin that never triggers a refill, a supplier shipping an old revision. The solution usually exists in someone's head or in a closed report, so teams solve the same problem twice. When experienced people leave, that know-how leaves with them.

This tool turns each solved problem into a short, structured lesson and puts it in front of the next person who faces something similar.

## What it does

| Part | What the user can do |
|---|---|
| **Search by problem** | Describe the problem in their own words and get the most similar past lessons, with a similarity score and the cause, action and lesson of each. Rate each suggestion useful or not useful. |
| **Record a lesson** | Title, problem, root cause, action taken and the lesson for next time, placed in a knowledge-domain tree and organizational unit. |
| **Keyword tags** | Add synonyms, abbreviations and everyday names that colleagues might search with. |
| **Classes with members** | Link a lesson to projects, products, equipment and tools, each with nested members (for example *Tool › Pistol-grip nutrunner*). New classes and members can be added. |
| **Suggestions while recording** | Classes and tags are suggested from the title and problem text and from similar lessons. |
| **Knowledge navigation** | Browse a domain tree and class trees with counts, filter, and see a rotating cloud of the most referenced lessons. |
| **Follow and notifications** | Follow domains or class members. People are notified about new lessons in what they follow or have worked with, from their own unit, and about new comments on lessons they recorded, liked or commented on. |
| **Admin dashboard** | Behind an admin passphrase: load participants' pilot reports and see usage, useful rate by position, daily activity, per-person results, most rated lessons and searches with no answer; export each table to CSV. Edit the organizational structure and share settings with colleagues without changing code. |
| **Bilingual** | Full Persian (right-to-left) and English interface. |

![Knowledge navigation with domain and class trees](docs/navigation_en.png)

![Recording a lesson with tags and class suggestions](docs/record_en.png)

![A lesson page with tags, linked classes, like and follow](docs/lesson_en.png)

## How the search works

- Text is normalized for Persian and English (Arabic and Persian letter forms, diacritics, the zero-width non-joiner) so that, for example, «زمان‌سنجی» and «زمانسنجی» match.
- Lessons and the query are compared with **TF-IDF cosine similarity**. The title and problem count twice; keyword tags also count twice, because they are the words people actually search with; linked class names are included too.
- Up to four lessons above a minimum similarity are shown, each with its score, so users can judge how much to trust a suggestion.

Known limit: matching is by words, not meaning. A Persian query does not find an English lesson, and a synonym only works if someone has added it as a tag.

## Open lesson library

The tool ships with **135 generalized automotive-logistics lessons** in both languages, across line feeding, warehousing, in-plant transport, packaging, quality, automation, supply chain and human-resources topics. They contain **no company data**: no company, line, part number, supplier, date, person or cost figure. Each describes the mechanism of a problem, the type of cause, the pattern of the action and the lesson. The full list is in [`evaluation/library_fa_en.csv`](evaluation/library_fa_en.csv).

## Data and privacy

- Everything is stored in the user's own browser (localStorage). Nothing is sent to a server.
- Colleagues share knowledge by exporting and importing a JSON file; comments, likes, tags and classes are merged.
- Export to CSV is available for reporting.

## Evaluation

[`evaluation/eval_search.py`](evaluation/eval_search.py) runs the real page in a headless browser, types each test problem into the search box, and records where the correct lesson appears (first place, top 3, mean reciprocal rank).

```bash
pip install playwright && playwright install chromium
python3 evaluation/eval_search.py index.html evaluation/test_queries.json
```

The test problems included here were written by the same author as the library, so they only check that the pipeline works. An independent evaluation with test problems written by people who have not seen the library is in progress.

## Project status

Working prototype. A pilot with logistics professionals is planned to measure how often suggestions are rated useful and how easy recording is.

## Running it

It is a single HTML file. Open `index.html` in a browser, or publish the folder with GitHub Pages (Settings › Pages › branch `main`, folder `/`).

## Credits

Product concept, knowledge structure, user-experience design and testing: Mohamadboluri, drawing on ten years of work in knowledge management and automotive logistics.
Implementation: AI-assisted (Claude, Anthropic), reviewed and tested by the author.
Fonts built into the page: Vazirmatn (Saber Rastikerdar) and Inter (Rasmus Andersson), both under the SIL Open Font License 1.1; that licence, not the one below, applies to the fonts.

## License
© 2026 Mohamadboluri. All rights reserved. The code and content may not be copied, modified or reused without written permission.
