"""Regression logic only, not a MiniLM quality measurement."""
from smoke_test_v4 import Engine, FakeModel, cfg, constraints, ids, items
from semantic_worker import phrase, query_topics
assert constraints('Em năm 4, GPA 3.2, có cơ hội nào không?') == (4,3.2,'')
assert constraints('Tôi đang học năm hai, điểm tích lũy 3,5, đủ điều kiện không?') == (2,3.5,'')
assert constraints('Học bổng năm 2027')[:2] == (None,None)
assert 'điện tử' in constraints('GPA 3.2 ngành điện tử')[2]
assert not phrase('hoc may','Khoa học máy tính')
assert phrase('hoc may','Nghiên cứu học máy')
assert not phrase('ai','Ai muốn đăng ký?')
assert 'ai_data' not in query_topics('Khoa học máy tính')
assert 'ai_data' in query_topics('Machine learning')
assert ids('Em năm 4, GPA 3.2, có cơ hội nào không?') == {901,903}
# New document corpus not based on actual scholarship IDs.
model=Engine(FakeModel(),cfg)
fixtures=[{'scholarship_id':801,'name':'Quỹ A','documents':[{'document_name':'Thư giới thiệu','is_required':True}]}, {'scholarship_id':802,'name':'Quỹ B','documents':[{'document_name':'Bài luận','description':'Có thể tham khảo thư giới thiệu','is_required':True}]},{'scholarship_id':803,'name':'Quỹ C','documents':[{'document_name':'Thư giới thiệu','is_required':False}]}]
assert {r['scholarship_id'] for r in model.search('Hồ sơ phải có thư tiến cử',fixtures)} == {801}
assert {r['scholarship_id'] for r in model.search('Thư giới thiệu tùy chọn',fixtures)} == {803}
print('PASS: combined eligibility, year parsing, acronym collision, document name and mandatory/optional routing.')
