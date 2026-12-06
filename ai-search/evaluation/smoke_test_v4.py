"""Logic regression only: no real MiniLM, no evaluation labels."""
import sys,json
from pathlib import Path
import numpy as np
sys.path.insert(0,str(Path(__file__).resolve().parents[1]))
from semantic_worker import Engine,normalize,query_content,constraints,year_allowed
class Tokenizer:
    def encode(self,text,**kwargs):return text.split()
    def num_special_tokens_to_add(self,**kwargs):return 2
    def decode(self,tokens,**kwargs):return ' '.join(tokens)
class FakeModel:
    tokenizer=Tokenizer();max_seq_length=128
    def encode(self,texts,**kwargs):
        # Deliberately synthetic semantic relation not tied to evaluation data.
        def v(t):
            text=normalize(t)
            if any(x in text for x in ('thien van','bau troi','vi sao')):return [1.,0.,0.,0.]
            if any(x in text for x in ('hoa hoc','phan ung')):return [0.,1.,0.,0.]
            if 'bien lai' in text:return [0.,0.,1.,0.]
            if 'robot lan bien' in text:return [-.5,-.5,-.5,-.5]
            return [0.,0.,0.,1.]
        return np.array(v(texts) if isinstance(texts,str) else [v(t) for t in texts])
cfg=json.loads((Path(__file__).resolve().parents[1]/'search_config.json').read_text())
e=Engine(FakeModel(),cfg)
items=[{'scholarship_id':901,'name':'Quỹ thiên văn','major':'Thiên văn học','description':'Nghiên cứu các vì sao','provider':'Quỹ A','required_year':'4','required_gpa':3.2,'documents':[{'document_name':'Biên lai học phí','is_required':True}]}, {'scholarship_id':902,'name':'Quỹ hóa học','major':'Hóa học','description':'Nghiên cứu phản ứng','provider':'Quỹ B','required_year':'1,2','required_gpa':3.5,'documents':[{'document_name':'Biên lai học phí','is_required':False}]}, {'scholarship_id':903,'name':'Quỹ nghệ thuật','major':'Mỹ thuật','description':'Vẽ tranh','provider':'Quỹ C','required_year':'>=2','required_gpa':3.0,'documents':[]}]
def ids(q):return {r['scholarship_id'] for r in e.search(q,items)}
assert normalize('ĐIỆN TỬ')=='dien tu'
assert normalize(query_content('Học bổng dành cho người học thiên văn'))=='thien van'
assert constraints('Sinh viên năm tư có thể ứng tuyển')==(4,None,'')
assert constraints('GPA 3.2')==(None,3.2,'')
assert year_allowed('1,2',2) and not year_allowed('1,2',4)
assert ids('Sinh viên năm tư có thể ứng tuyển')=={901,903}
assert ids('GPA 3.2')=={901,903}
assert ids('Quỹ B')=={902}
assert ids('Thiên văn')=={901}
assert ids('Em muốn ngắm bầu trời')=={901}
assert ids('Giấy biên lai học phí bắt buộc')=={901}
assert ids('Giấy biên lai học phí không bắt buộc')=={902}
assert len(e.chunks(' '.join(['word']*300)))>1
assert ids('robot lặn biển')==set()
assert e.cache
print('PASS: synthetic field routing, GPA/year, provider, semantic fallback, document flags, chunking/cache. No real-model metrics.')
