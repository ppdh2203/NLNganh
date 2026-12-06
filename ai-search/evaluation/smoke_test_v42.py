"""Deterministic regression tests with synthetic embeddings, NOT model accuracy."""
from smoke_test_v41 import model, fixtures
from semantic_worker import constraints, Engine
from smoke_test_v4 import FakeModel, cfg
assert constraints('Tân sinh viên, điểm tích lũy của tôi là 3,7, xin ở đâu?') == (1,3.7,'')
assert constraints('Tôi học năm 3, GPA 3.3 thì xin ở đâu?') == (3,3.3,'')
assert constraints('Điểm trung bình của mình là 2,8') == (None,2.8,'')
assert constraints('GPA 4.5')[:2] == (None,4.5)
e=Engine(FakeModel(),cfg)
items=[{'scholarship_id':701,'name':'Quỹ X','major':'Hóa học','required_year':'1,2','required_gpa':3.1,'documents':[{'document_name':'Giấy chứng nhận giải thưởng','is_required':True},{'document_name':'Bài luận cá nhân (English Statement of Purpose)','is_required':True}]}, {'scholarship_id':702,'name':'Quỹ Y','major':'Tất cả các ngành (Ưu tiên khối ngành Toán học)','required_year':'2,3','required_gpa':3.2,'documents':[{'document_name':'Giấy chứng nhận thành tích','is_required':False},{'document_name':'Bài luận định hướng nghề nghiệp','is_required':True}]}]
def ids(q): return {r['scholarship_id'] for r in e.search(q,items)}
assert ids('Tân sinh viên, GPA 3.5, xin ở đâu?')=={701}
assert ids('Tôi học năm 2, GPA 3.1 thì xin ở đâu?')=={701}
assert ids('GPA 4.5')==set()
assert ids('Hồ sơ cần nộp giấy khen')=={701}
assert ids('Giấy khen không bắt buộc')=={702}
assert ids('Hồ sơ phải viết bài luận bằng tiếng Anh')=={701}
assert ids('Hồ sơ yêu cầu bài luận định hướng nghề nghiệp')=={702}
assert ids('Ưu tiên ngành toán học')=={702}
assert ids('Ưu tiên ngành hóa học')==set()
print('PASS: new numeric grammar, invalid GPA, award flags, essay language/career and priority field.')
