"""Deterministic parser/field routing checks; synthetic vectors, not model accuracy."""
from smoke_test_v4 import Engine, FakeModel, cfg
from semantic_worker import constraints, query_topics
assert constraints('Vừa kết thúc năm thứ hai, điểm tích lũy của tôi là 3,4 trên 4. Có thể nộp ở đâu?') == (2,3.4,'')
assert constraints('Mình là tân sinh viên, GPA hiện giờ 3.1. Có quỹ nào nhận không?') == (1,3.1,'')
assert constraints('Tôi học năm thứ tư, GPA hiện tại 3.0, ngành hóa học')[:2] == (4,3.0)
assert 'hóa học' in constraints('Tôi học năm thứ tư, GPA hiện tại 3.0, ngành hóa học')[2]
assert constraints('Học bổng năm 2027')[:2] == (None,None)
assert 'leadership' not in query_topics('Nghiên cứu hệ điều hành máy tính')
assert 'ai_data' not in query_topics('Khoa học máy tính')
engine=Engine(FakeModel(),cfg)
items=[
 {'scholarship_id':601,'name':'Quỹ A','major':'Hóa học','description':'Cơ hội thực tập tại doanh nghiệp','required_year':'1,2','required_gpa':3.1,'documents':[{'document_name':'Giấy chứng nhận hoạt động xã hội','is_required':False}]},
 {'scholarship_id':602,'name':'Quỹ B','major':'Thiên văn','description':'Bồi dưỡng tư duy lãnh đạo','required_year':'2,3','required_gpa':3.3,'documents':[{'document_name':'Giấy chứng nhận tình nguyện','is_required':True}]},
 {'scholarship_id':603,'name':'Quỹ C','major':'Công nghệ thông tin','description':'Phát triển phần mềm','required_year':'4','required_gpa':None,'documents':[{'document_name':'Bài luận','description':'Nói về hoạt động xã hội','is_required':True}]},
 {'scholarship_id':604,'name':'Quỹ D','major':'Khoa học dữ liệu','description':'Nghiên cứu học máy','required_year':'2','required_gpa':3.8,'documents':[]}]
def ids(q):return {r['scholarship_id'] for r in engine.search(q,items)}
assert ids('Vừa kết thúc năm thứ hai, điểm tích lũy của tôi là 3,4 trên 4. Có thể nộp ở đâu?')=={601,602}
assert ids('Mình là tân sinh viên, GPA hiện giờ 3.1. Có quỹ nào nhận không?')=={601}
assert ids('Hồ sơ yêu cầu giấy tham gia cộng đồng không bắt buộc')=={601}
assert ids('Giấy chứng nhận hoạt động tình nguyện bắt buộc')=={602}
assert ids('Cơ hội kiến tập doanh nghiệp')=={601}
assert ids('Rèn cách quản trị đội ngũ')=={602}
assert ids('Máy tính tự học')=={604}
print('PASS: ordinal years, GPA modifiers, numeric-only routing, document flags and generic topic evidence. Synthetic model only.')
