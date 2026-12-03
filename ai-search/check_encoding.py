
import json

with open("test_input.json", "r", encoding="utf-8") as f:
    data = json.load(f)

print("QUERY:", data["query"])

for item in data["scholarships"]:
    print(item["scholarship_id"], ":", item["text"])
