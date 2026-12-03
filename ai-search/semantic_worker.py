
import json
import socket
import sys

from sentence_transformers import SentenceTransformer
from sentence_transformers.util import cos_sim


HOST = "127.0.0.1"
PORT = 18765


def main():
    print("Loading MiniLM...", flush=True)

    model = SentenceTransformer(
        "sentence-transformers/paraphrase-multilingual-MiniLM-L12-v2",
        local_files_only=True
    )

    print("MiniLM loaded successfully!", flush=True)
    print("Model max sequence length:", model.max_seq_length, flush=True)

    with socket.socket(socket.AF_INET, socket.SOCK_STREAM) as server:
        server.bind((HOST, PORT))
        server.listen(5)

        print(f"Worker ready at {HOST}:{PORT}", flush=True)

        while True:
            conn, address = server.accept()

            with conn:
                try:
                    # Read one newline-terminated JSON request
                    with conn.makefile("r", encoding="utf-8") as reader:
                        line = reader.readline(1024 * 1024)

                    request = json.loads(line)
                    query = str(request.get("query", "")).strip()
                    scholarships = request.get("scholarships", [])

                    results = []

                    if query and scholarships:
                        texts = [
                            str(item.get("text", ""))
                            for item in scholarships
                        ]

                        # Kiểm tra độ dài văn bản trước khi MiniLM mã hóa
                        token_lengths = [
                            len(model.tokenizer.encode(
                                text,
                                add_special_tokens=True,
                                truncation=False
                            ))
                            for text in texts
                        ]

                        print(
                            "Document token lengths:",
                            [
                                {
                                    "id": item["scholarship_id"],
                                    "tokens": length
                                }
                                for item, length in zip(scholarships, token_lengths)
                            ],
                            flush=True
                        )

                        query_vector = model.encode(
                            query,
                            convert_to_tensor=True,
                            show_progress_bar=False
                        )

                        document_vectors = model.encode(
                            texts,
                            convert_to_tensor=True,
                            show_progress_bar=False
                        )

                        scores = cos_sim(
                            query_vector,
                            document_vectors
                        )[0].tolist()

                        
                        # Thử nghiệm: tính similarity riêng cho từng trường
                        field_scores = {}

                        for field in ("name", "major", "description"):
                            values = [
                                str(item.get(field, "") or "").strip()
                                for item in scholarships
                            ]

                            # Chỉ mã hóa các trường có nội dung
                            valid_indices = [
                                i for i, value in enumerate(values) if value
                            ]

                            field_scores[field] = [None] * len(scholarships)

                            if valid_indices:
                                vectors = model.encode(
                                    [values[i] for i in valid_indices],
                                    convert_to_tensor=True,
                                    show_progress_bar=False
                                )

                                similarities = cos_sim(
                                    query_vector,
                                    vectors
                                )[0].tolist()

                                for i, score in zip(valid_indices, similarities):
                                    field_scores[field][i] = round(float(score), 4)

                        for i, (item, score) in enumerate(zip(scholarships, scores)):
                            results.append({
                                "scholarship_id": item["scholarship_id"],
                                "similarity": round(float(score), 4),
                                "name_similarity": field_scores["name"][i],
                                "major_similarity": field_scores["major"][i],
                                "description_similarity": field_scores["description"][i]
                            })

                        results.sort(
                            key=lambda item: item["similarity"],
                            reverse=True
                        )

                    response = {"results": results}

                except Exception as exc:
                    print(f"Worker error: {exc}", file=sys.stderr)
                    response = {"error": "Search failed"}

                conn.sendall(
                    (json.dumps(response, ensure_ascii=False) + "\n")
                    .encode("utf-8")
                )


if __name__ == "__main__":
    main()
