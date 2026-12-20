# Search evaluation

Page: `LessonsAssistant_offline.html` · 40 test problems per language · library only

| Language | Correct lesson first | Correct lesson in top 3 | Not shown at all | MRR | No suggestion |
|---|---|---|---|---|---|
| fa | 32/40 (80%) | 36/40 (90%) | 3/40 (8%) | 0.85 | 0/40 (0%) |
| en | 33/40 (82%) | 40/40 (100%) | 0/40 (0%) | 0.90 | 0/40 (0%) |

MRR: mean of 1/rank of the correct lesson (0 when it is not shown); 1.00 means always first.
Per-problem details: results_fa.csv, results_en.csv.

## Note on the larger library (v6.3, 151 lessons)

The library grew from 48 to 151 lessons, so the same 40 problems now compete with three times as many lessons, and the strict scores fell (fa first place 88% → 80%, en 98% → 82%).
Several "misses" are new lessons that answer the problem as well as the original gold lesson (for example a reversing forklift near miss, a quality problem that came back after an 8D, boxes too heavy to lift).
Counting those as correct, first place is about 35/40 in Persian and 36/40 in English. The gold set lists one lesson per problem; an independent test with several acceptable lessons per problem is planned in the pilot.
The lessons, problems and gold answers were all written by the same author, so these numbers are optimistic.
