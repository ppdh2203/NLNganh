
import json
import sys
import time

from sentence_transformers import SentenceTransformer
from sentence_transformers.util import cos_sim


def main():
    if len(sys.argv) != 2:
        raise ValueError("Missing JSON input file")

    input_path = sys.argv[1]

    with open(input_path, "r", encoding="utf-8-sig") as f:
        request = json.load(f)
        
    query = str(request.get("query", "")).strip()
    scholarships = request.get("scholarships", [])

    if not query or not scholarships:
        print(json.dumps({"results": []}))
        return

    start = time.perf_counter()

    model = SentenceTransformer(
        "sentence-transformers/paraphrase-multilingual-MiniLM-L12-v2",
        local_files_only=True
    )

    print(
        f"MODEL LOAD: {time.perf_counter() - start:.2f} seconds",
        file=sys.stderr
    )

    texts = [
        str(item.get("text", ""))
        for item in scholarships
    ]

    start = time.perf_counter()

    query_vector = model.encode(
        query,
        convert_to_tensor=True,
        show_progress_bar=False
    )

    print(
        f"QUERY ENCODE: {time.perf_counter() - start:.2f} seconds",
        file=sys.stderr
    )

    start = time.perf_counter()
    document_vectors = model.encode(
        texts,
        convert_to_tensor=True,
        show_progress_bar=False
    )
    print(
        f"DOCUMENT ENCODE: {time.perf_counter() - start:.2f} seconds",
        file=sys.stderr
    )

    scores = cos_sim(
        query_vector,
        document_vectors
    )[0].tolist()

    results = []

    for item, score in zip(scholarships, scores):
        results.append({
            "scholarship_id": item["scholarship_id"],
            "similarity": round(float(score), 4)
        })

    results.sort(
        key=lambda item: item["similarity"],
        reverse=True
    )

    # Chỉ xuất JSON để PHP đọc
    print(json.dumps(
        {"results": results},
        ensure_ascii=False
    ))


if __name__ == "__main__":
    try:
        main()
    except Exception as exc:
        print(f"Semantic search error: {exc}", file=sys.stderr)
        sys.exit(1)
