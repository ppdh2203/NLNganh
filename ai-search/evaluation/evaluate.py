"""Evaluate ranked scholarship IDs against a reviewed CSV relevance set.
Usage: python evaluate.py queries_test.csv predictions.json
Predictions format: {"Q31": [22, 10], ...} (all query IDs required).
"""
import argparse
import csv
import json
from pathlib import Path
from statistics import mean


def evaluate(labels, predictions, valid_ids):
    details = []
    if set(predictions) != {row['query_id'] for row in labels}:
        raise ValueError('Prediction query IDs must exactly match the selected label CSV.')
    for row in labels:
        qid = row['query_id']
        relevant = {int(x) for x in row['relevant_ids'].split(';') if x.strip()}
        ranked = predictions[qid]
        if not isinstance(ranked, list) or any(type(x) is not int for x in ranked):
            raise ValueError(f'{qid}: expected a list of integer scholarship IDs')
        if len(ranked) != len(set(ranked)) or not (set(ranked) | relevant) <= valid_ids:
            raise ValueError(f'{qid}: duplicate or unknown scholarship ID')
        retrieved = set(ranked)
        tp = len(retrieved & relevant)
        fp, fn = len(retrieved - relevant), len(relevant - retrieved)
        p = tp / len(retrieved) if retrieved else 0.0
        r = tp / len(relevant) if relevant else 0.0
        f1 = 2*p*r/(p+r) if p+r else 0.0
        details.append({'query_id':qid, 'query':row['query'], 'expected_ids':sorted(relevant), 'returned_ids':ranked,
                        'tp':tp, 'fp':fp, 'fn':fn, 'precision':p if relevant else None,
                        'recall':r if relevant else None, 'f1':f1 if relevant else None,
                        'precision_at_5':len(set(ranked[:5]) & relevant)/5 if relevant else None,
                        'no_match_correct':not ranked if not relevant else None})
    positive = [d for d in details if d['expected_ids']]
    negative = [d for d in details if not d['expected_ids']]
    result = {'queries':len(details), 'positive_queries':len(positive), 'no_match_queries':len(negative),
              'macro_positive':{k:mean(d[k] for d in positive) if positive else None for k in ['precision','recall','f1','precision_at_5']},
              'no_match_accuracy':mean(d['no_match_correct'] for d in negative) if negative else None,
              'details':details}
    return result

if __name__ == '__main__':
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('labels', type=Path)
    parser.add_argument('predictions', type=Path)
    parser.add_argument('--corpus',type=Path,default=Path(__file__).with_name('corpus.json'))
    parser.add_argument('--output',type=Path,default=Path('metrics.json'))
    parser.add_argument('--allow-draft',action='store_true',help='For dry runs only, not official evaluation')
    args = parser.parse_args()
    with args.labels.open(encoding='utf-8-sig',newline='') as f:
        rows=list(csv.DictReader(f))
    if not args.allow_draft and any(r['label_status'] != 'reviewed' for r in rows):
        parser.error('Labels are still draft; review them and change label_status to reviewed before official evaluation.')
    ids={x['scholarship_id'] for x in json.loads(args.corpus.read_text(encoding='utf-8'))['scholarships']}
    report=evaluate(rows,json.loads(args.predictions.read_text(encoding='utf-8-sig')),ids)
    report['draft_labels']=any(r['label_status']!='reviewed' for r in rows)
    args.output.write_text(json.dumps(report,ensure_ascii=False,indent=2),encoding='utf-8')
    print(json.dumps({k:v for k,v in report.items() if k!='details'},ensure_ascii=False,indent=2))
