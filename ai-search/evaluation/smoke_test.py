"""Kiểm tra logic trên dữ liệu giả, không đo độ chính xác của MiniLM."""
import json,sys
from pathlib import Path
import numpy as np
sys.path.insert(0,str(Path(__file__).resolve().parents[1]))
from semantic_worker import Engine, focus, constraints, year_allowed, normalize
class Tokenizer:
    def encode(self,text,**kwargs): return text.split()
    def num_special_tokens_to_add(self,**kwargs): return 2
    def decode(self,tokens,**kwargs): return ' '.join(tokens)
class FakeModel:
    tokenizer=Tokenizer(); max_seq_length=128
    def encode(self,texts,**kwargs):
        return np.array([1.,0.]) if isinstance(texts,str) else np.array([[1.,0.] for t in texts])
class WeakModel(FakeModel):
    def encode(self,texts,**kwargs):
        return np.array([1.,0.]) if isinstance(texts,str) else np.array([[0.,1.] for t in texts])
config=json.loads((Path(__file__).resolve().parents[1]/'search_config.json').read_text())
engine=Engine(FakeModel(),config)
items=[{'scholarship_id':101,'name':'Học bổng công nghệ','major':'Công nghệ thông tin','description':'Công nghệ','required_year':'3','required_gpa':3.6,'provider':'Quỹ A','documents':[{'document_name':'Xác nhận hộ nghèo','description':'','is_required':True}]},
       {'scholarship_id':102,'name':'Học bổng công nghệ','major':'Chính trị học','description':'Công nghệ','required_year':'1','required_gpa':3.0,'provider':'Quỹ B','documents':[{'document_name':'Xác nhận hộ nghèo','description':'','is_required':False},{'document_name':'Hoạt động tình nguyện','description':'','is_required':False}]},
       {'scholarship_id':103,'name':'Học bổng nữ sinh','major':'','description':'Nữ sinh','required_year':'2','required_gpa':3.1,'provider':'Quỹ B','documents':[{'document_name':'Hoạt động tình nguyện','description':'','is_required':True}]}]
def ids(q,e=engine):return {i['scholarship_id'] for i in e.search(q,items)}
assert focus('Học bổng liên quan đến CNTT')=='cong nghe thong tin'
assert normalize('ĐIỆN TỬ')=='dien tu'
assert ids('Học bổng liên quan đến CNTT')=={101}
assert ids('Thiếu tiền đóng học phí')=={101}
assert ids('Học bổng cho nữ sinh')=={103}
assert ids('Minh chứng tình nguyện không bắt buộc')=={102}
assert ids('Minh chứng tình nguyện bắt buộc')=={103}
assert ids('GPA 3.0 có học bổng nào')=={102}
assert ids('Học bổng sinh viên năm nhất')=={102}
assert ids('Học bổng của Quỹ B')=={102,103}
assert ids('CNTT năm 1')==set()
assert ids('Ngành địa chất',Engine(WeakModel(),config))==set()
assert engine.cache
assert len(engine.chunks(' '.join(['word']*300)))>1
print('Smoke tests passed (synthetic records and fake embeddings only).')
