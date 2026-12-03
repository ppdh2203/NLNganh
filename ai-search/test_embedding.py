
from sentence_transformers import SentenceTransformer
from sentence_transformers.util import cos_sim

# Tải mô hình embedding đa ngôn ngữ
model = SentenceTransformer(
    "sentence-transformers/paraphrase-multilingual-MiniLM-L12-v2",
    local_files_only=True
)

# Câu tìm kiếm của Student
query = "Học bổng dành cho sinh viên ngành trí tuệ nhân tạo"

# Dữ liệu học bổng mẫu
scholarships = [
    "Học bổng hỗ trợ sinh viên ngành AI và khoa học dữ liệu",
    "Học bổng dành cho sinh viên ngành sư phạm",
    "Học bổng hỗ trợ sinh viên có hoàn cảnh khó khăn",
    "Học bổng nghiên cứu công nghệ thông tin"
]

# Chuyển văn bản thành vector
query_vector = model.encode(query, convert_to_tensor=True)
scholarship_vectors = model.encode(
    scholarships,
    convert_to_tensor=True
)

# Tính độ tương đồng Cosine
scores = cos_sim(query_vector, scholarship_vectors)[0]

# Sắp xếp theo điểm tương đồng giảm dần
results = sorted(
    zip(scholarships, scores.tolist()),
    key=lambda item: item[1],
    reverse=True
)

print("\nKET QUA TIM KIEM NGU NGHIA:\n")

for scholarship, score in results:
    print(f"{score:.4f} | {scholarship}")
